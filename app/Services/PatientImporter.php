<?php

namespace App\Services;

use App\Models\Patient;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Importazione/sincronizzazione anagrafica pazienti da file Excel (.xls/.xlsx)
 * o CSV. La chiave di abbinamento è il CODICE FISCALE.
 *
 * Regole (decise con l'utente):
 *  - pazienti presenti nel file e non in DB        -> creati;
 *  - pazienti con stesso CF ma dati diversi        -> aggiornati (solo i campi
 *    presenti nel file; telefono/email NON vengono toccati);
 *  - pazienti in DB ma non nel file:
 *      · senza appuntamenti -> eliminati;
 *      · con appuntamenti   -> mantenuti e segnalati;
 *  - righe senza CF: importate come nuove (abbinate per nome+data nascita),
 *    mai eliminate e senza mai cancellare un CF già presente.
 *
 * Il flusso è in due fasi: analyze() (anteprima, nessuna scrittura) e
 * apply() (esecuzione in transazione). Entrambe ripartono dal file caricato.
 */
class PatientImporter
{
    /** Campi gestiti dal file (telefono/email restano fuori, mai sovrascritti). */
    private const FIELDS = [
        'last_name'          => 'Cognome',
        'first_name'         => 'Nome',
        'sex'                => 'Sesso',
        'birth_date'         => 'Nascita',
        'fiscal_code'        => 'Codice fiscale',
        'health_card_expiry' => 'Scad. tessera',
        'address'            => 'Indirizzo',
    ];

    /** Intestazioni accettate (normalizzate) -> campo canonico. */
    private const HEADER_ALIASES = [
        'cognome'             => 'last_name',
        'nome'                => 'first_name',
        'sesso'               => 'sex',
        'sex'                 => 'sex',
        'nascita'             => 'birth_date',
        'data nascita'        => 'birth_date',
        'data di nascita'     => 'birth_date',
        'codice fiscale'      => 'fiscal_code',
        'cod fiscale'         => 'fiscal_code',
        'cf'                  => 'fiscal_code',
        'scad tessera'        => 'health_card_expiry',
        'scadenza tessera'    => 'health_card_expiry',
        'scad tessera sanitaria' => 'health_card_expiry',
        'indirizzo'           => 'address',
        'residenza'           => 'address',
    ];

    /** Anteprima JSON-safe del piano di import (nessuna scrittura). */
    public function analyze(string $path): array
    {
        return $this->present($this->plan($path));
    }

    /** Esegue il piano calcolato sul file: ritorna il riepilogo applicato. */
    public function apply(string $path): array
    {
        $plan = $this->plan($path);

        DB::transaction(function () use ($plan) {
            foreach ($plan['create'] as $rec) {
                Patient::create($this->fieldsForCreate($rec));
            }
            foreach ($plan['update'] as $u) {
                $u['patient']->update($this->fieldsForUpdate($u['record']));
            }
            foreach ($plan['delete'] as $p) {
                $p->delete();
            }
        });

        return [
            'created' => count($plan['create']),
            'updated' => count($plan['update']),
            'deleted' => count($plan['delete']),
            'kept'    => count($plan['kept']),
        ];
    }

    /* ------------------------------------------------------------------ */
    /* Calcolo del piano                                                   */
    /* ------------------------------------------------------------------ */

    private function plan(string $path): array
    {
        [$records, $skipped] = $this->parse($path);

        // Dedup per CF dentro al file (prima occorrenza vince).
        $seen = [];
        $clean = [];
        $duplicates = [];
        foreach ($records as $rec) {
            if ($rec['fiscal_code'] !== null) {
                if (isset($seen[$rec['fiscal_code']])) {
                    $duplicates[] = $rec;
                    continue;
                }
                $seen[$rec['fiscal_code']] = true;
            }
            $clean[] = $rec;
        }

        $existing = Patient::all();
        $byCf = $existing
            ->filter(fn (Patient $p) => filled($p->fiscal_code))
            ->keyBy(fn (Patient $p) => mb_strtoupper(trim($p->fiscal_code)));

        $create = [];
        $update = [];
        $unchanged = 0;
        $fileCfs = [];

        foreach ($clean as $rec) {
            if ($rec['fiscal_code'] !== null) {
                $fileCfs[$rec['fiscal_code']] = true;
                $match = $byCf->get($rec['fiscal_code']);
            } else {
                // Senza CF: abbino per nome + data di nascita.
                $match = $existing->first(fn (Patient $p) => $this->sameIdentity($p, $rec));
            }

            if (! $match) {
                $create[] = $rec;
                continue;
            }

            $changes = $this->changes($match, $rec);
            if ($changes) {
                $update[] = ['patient' => $match, 'record' => $rec, 'changes' => $changes];
            } else {
                $unchanged++;
            }
        }

        // Eliminazioni: pazienti con CF non presenti nel file.
        $delete = [];
        $kept = [];
        foreach ($byCf as $cf => $patient) {
            if (isset($fileCfs[$cf])) {
                continue;
            }
            $apptCount = $patient->appointments()->count();
            if ($apptCount > 0) {
                $kept[] = ['patient' => $patient, 'appointments' => $apptCount];
            } else {
                $delete[] = $patient;
            }
        }

        return compact('create', 'update', 'unchanged', 'delete', 'kept', 'duplicates', 'skipped')
            + ['totalRows' => count($records)];
    }

    /* ------------------------------------------------------------------ */
    /* Lettura del file                                                    */
    /* ------------------------------------------------------------------ */

    /** @return array{0: array<int,array>, 1: array<int,array>} [records, skipped] */
    private function parse(string $path): array
    {
        $spreadsheet = IOFactory::load($path);
        $sheet = $spreadsheet->getActiveSheet();
        // Valori già formattati: le date arrivano come stringhe "gg/mm/aaaa".
        $rows = $sheet->toArray(null, true, true, true);

        $colMap = null;     // lettera colonna -> campo
        $records = [];
        $skipped = [];

        foreach ($rows as $rowNum => $cells) {
            if ($colMap === null) {
                $map = $this->mapHeader($cells);
                if ($map !== null) {
                    $colMap = $map;
                }
                continue; // salta finché non trovo l'intestazione
            }

            $rec = $this->buildRecord($cells, $colMap);

            // Riga priva di dati utili.
            if ($rec['last_name'] === null && $rec['first_name'] === null && $rec['fiscal_code'] === null) {
                continue;
            }

            $records[] = $rec + ['_row' => $rowNum];
        }

        if ($colMap === null) {
            throw new \RuntimeException('Intestazioni non riconosciute: servono almeno le colonne "Cognome"/"Nome" e "Codice fiscale".');
        }

        return [$records, $skipped];
    }

    /**
     * Riconosce la riga d'intestazione e mappa le colonne ai campi.
     * Ritorna null se la riga non sembra un'intestazione valida.
     */
    private function mapHeader(array $cells): ?array
    {
        $map = [];
        foreach ($cells as $letter => $value) {
            $key = $this->normalize((string) $value);
            if ($key !== '' && isset(self::HEADER_ALIASES[$key])) {
                $map[$letter] = self::HEADER_ALIASES[$key];
            }
        }

        // Valida solo se trovo abbastanza colonne note (nome/cognome o CF).
        $fields = array_values($map);
        $hasName = in_array('last_name', $fields, true) || in_array('first_name', $fields, true);
        $hasCf = in_array('fiscal_code', $fields, true);

        return ($hasName || $hasCf) ? $map : null;
    }

    private function buildRecord(array $cells, array $colMap): array
    {
        $rec = array_fill_keys(array_keys(self::FIELDS), null);

        foreach ($colMap as $letter => $field) {
            $raw = $cells[$letter] ?? null;
            $rec[$field] = match ($field) {
                'birth_date', 'health_card_expiry' => $this->parseDate($raw),
                'fiscal_code' => $this->parseFiscalCode($raw),
                'sex'         => $this->parseSex($raw),
                default       => $this->cleanString($raw),
            };
        }

        return $rec;
    }

    /* ------------------------------------------------------------------ */
    /* Confronto / normalizzazione                                          */
    /* ------------------------------------------------------------------ */

    /** Differenze tra paziente esistente e record del file (campi gestiti). */
    private function changes(Patient $patient, array $rec): array
    {
        $changes = [];
        foreach (self::FIELDS as $field => $label) {
            // Per le righe senza CF non si tocca un CF già presente.
            if ($field === 'fiscal_code' && $rec['fiscal_code'] === null) {
                continue;
            }

            $old = $this->normalizedValue($patient->{$field}, $field);
            $new = $this->normalizedValue($rec[$field], $field);

            if ($old !== $new) {
                $changes[] = [
                    'field' => $field,
                    'label' => $label,
                    'old'   => $old,
                    'new'   => $new,
                ];
            }
        }

        return $changes;
    }

    /** Valore normalizzato per confronto e visualizzazione (stringa o ''). */
    private function normalizedValue(mixed $value, string $field): string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }
        if ($value === null) {
            return '';
        }
        $value = trim((string) $value);

        return $field === 'fiscal_code' ? mb_strtoupper($value) : $value;
    }

    private function sameIdentity(Patient $p, array $rec): bool
    {
        $norm = fn ($v) => mb_strtolower(trim((string) $v));

        return $rec['last_name'] !== null
            && $norm($p->last_name) === $norm($rec['last_name'])
            && $norm($p->first_name) === $norm($rec['first_name'])
            && $this->normalizedValue($p->birth_date, 'birth_date') === ($rec['birth_date'] ?? '');
    }

    /* ------------------------------------------------------------------ */
    /* Conversione record -> attributi del modello                          */
    /* ------------------------------------------------------------------ */

    private function fieldsForCreate(array $rec): array
    {
        return [
            'last_name'          => $rec['last_name'],
            'first_name'         => $rec['first_name'] ?? '',
            'sex'                => $rec['sex'],
            'fiscal_code'        => $rec['fiscal_code'],
            'address'            => $rec['address'],
            'birth_date'         => $rec['birth_date'],
            'health_card_expiry' => $rec['health_card_expiry'],
        ];
    }

    private function fieldsForUpdate(array $rec): array
    {
        $data = $this->fieldsForCreate($rec);
        // Una riga senza CF non deve azzerare un CF già presente.
        if ($rec['fiscal_code'] === null) {
            unset($data['fiscal_code']);
        }

        return $data;
    }

    /* ------------------------------------------------------------------ */
    /* Parsing dei singoli valori                                           */
    /* ------------------------------------------------------------------ */

    private function cleanString(mixed $raw): ?string
    {
        if ($raw === null) {
            return null;
        }
        $v = trim((string) $raw);

        return $v === '' ? null : $v;
    }

    private function parseFiscalCode(mixed $raw): ?string
    {
        $v = $this->cleanString($raw);
        if ($v === null) {
            return null;
        }

        return mb_strtoupper(preg_replace('/\s+/', '', $v));
    }

    private function parseSex(mixed $raw): ?string
    {
        $v = $this->cleanString($raw);
        if ($v === null) {
            return null;
        }
        $c = mb_strtoupper(mb_substr($v, 0, 1));

        return in_array($c, ['M', 'F'], true) ? $c : null;
    }

    /** Accetta seriali Excel, stringhe "gg/mm/aaaa", "gg-mm-aaaa", "aaaa-mm-gg". */
    private function parseDate(mixed $raw): ?string
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        // Seriale numerico Excel.
        if (is_numeric($raw)) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $raw)->format('Y-m-d');
            } catch (\Throwable) {
                return null;
            }
        }

        $v = trim((string) $raw);
        foreach (['d/m/Y', 'd-m-Y', 'Y-m-d', 'd/m/y'] as $fmt) {
            try {
                // Carbon lancia un'eccezione se il formato non combacia.
                $d = Carbon::createFromFormat($fmt, $v);
            } catch (\Throwable) {
                continue;
            }
            if ($d !== false && $d->format($fmt) === $v) {
                return $d->format('Y-m-d');
            }
        }

        return null;
    }

    private function normalize(string $h): string
    {
        $h = mb_strtolower(trim($h));
        $h = strtr($h, ['à' => 'a', 'è' => 'e', 'é' => 'e', 'ì' => 'i', 'ò' => 'o', 'ù' => 'u']);
        $h = preg_replace('/[^a-z0-9]+/', ' ', $h);

        return trim($h);
    }

    /* ------------------------------------------------------------------ */
    /* Presentazione (anteprima JSON)                                       */
    /* ------------------------------------------------------------------ */

    private function present(array $plan): array
    {
        return [
            'summary' => [
                'totalRows'  => $plan['totalRows'],
                'create'     => count($plan['create']),
                'update'     => count($plan['update']),
                'unchanged'  => $plan['unchanged'],
                'delete'     => count($plan['delete']),
                'kept'       => count($plan['kept']),
                'duplicates' => count($plan['duplicates']),
                'skipped'    => count($plan['skipped']),
            ],
            'create' => array_map(fn ($r) => $this->recordLabel($r), $plan['create']),
            'update' => array_map(fn ($u) => [
                'name'        => $this->recordLabel($u['record'])['name'],
                'fiscal_code' => $u['record']['fiscal_code'],
                'changes'     => $u['changes'],
            ], $plan['update']),
            'delete' => array_map(fn (Patient $p) => [
                'name'        => $p->full_name,
                'fiscal_code' => $p->fiscal_code,
            ], $plan['delete']),
            'kept' => array_map(fn ($k) => [
                'name'         => $k['patient']->full_name,
                'fiscal_code'  => $k['patient']->fiscal_code,
                'appointments' => $k['appointments'],
            ], $plan['kept']),
            'duplicates' => array_map(fn ($r) => $this->recordLabel($r), $plan['duplicates']),
        ];
    }

    private function recordLabel(array $rec): array
    {
        $name = trim(($rec['last_name'] ?? '') . ' ' . ($rec['first_name'] ?? ''));

        return [
            'name'        => $name !== '' ? $name : '(senza nome)',
            'fiscal_code' => $rec['fiscal_code'],
        ];
    }
}
