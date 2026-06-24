<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Services\InvitationService;
use App\Services\PatientImporter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Anagrafica pazienti: ricerca (per il pannello di prenotazione) + CRUD.
 */
class PatientController extends Controller
{
    /** Elenco pazienti (pagina di gestione anagrafica). */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $patients = Patient::query()
            ->with('invitations')
            ->when($search, function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('fiscal_code', 'like', "%{$search}%");
            })
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(20)
            ->withQueryString();

        return view('patients.index', compact('patients', 'search'));
    }

    /** Invia (o reinvia) al paziente l'invito ad attivare l'app. */
    public function invite(Patient $patient, InvitationService $invitations): RedirectResponse
    {
        if (! $patient->email) {
            return back()->with('error', 'Aggiungi un\'email al paziente prima di invitarlo all\'app.');
        }

        if ($patient->hasAppAccount()) {
            return back()->with('error', 'Questo paziente ha già un account app attivo.');
        }

        $invitations->invitePatient($patient, Auth::user());

        return back()->with('success', "Invito all'app inviato a {$patient->email}.");
    }

    public function store(Request $request): RedirectResponse
    {
        Patient::create($this->validateData($request));

        return redirect()->route('patients.index')->with('success', 'Paziente creato.');
    }

    public function update(Request $request, Patient $patient): RedirectResponse
    {
        $patient->update($this->validateData($request));

        return redirect()->route('patients.index')->with('success', 'Paziente aggiornato.');
    }

    public function destroy(Patient $patient): RedirectResponse
    {
        $patient->delete();

        return redirect()->route('patients.index')->with('success', 'Paziente eliminato.');
    }

    /**
     * Import/sincronizzazione anagrafica da file Excel/CSV.
     *  - senza "confirm": restituisce l'ANTEPRIMA (nessuna scrittura);
     *  - con "confirm=1": ESEGUE l'import e restituisce il riepilogo.
     */
    public function import(Request $request, PatientImporter $importer): JsonResponse
    {
        $request->validate([
            'import' => ['required', 'file', 'max:10240'], // max 10 MB
        ], [
            'import.required' => 'Seleziona un file da importare.',
            'import.max'      => 'Il file è troppo grande (max 10 MB).',
        ]);

        $confirm = $request->boolean('confirm');

        try {
            $result = $this->withTempFile(
                $request->file('import'),
                fn (string $path) => $confirm ? $importer->apply($path) : $importer->analyze($path),
            );
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Impossibile leggere il file: ' . $e->getMessage(),
            ], 422);
        }

        return response()->json($confirm
            ? ['message' => 'Import completato.', 'result' => $result]
            : ['preview' => $result]);
    }

    /**
     * Copia l'upload in un file temporaneo con la giusta estensione (serve a
     * PhpSpreadsheet per riconoscere il formato) ed esegue $fn sul percorso.
     */
    private function withTempFile(UploadedFile $file, callable $fn): mixed
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: 'xls');
        $dest = tempnam(sys_get_temp_dir(), 'pimp_') . '.' . $ext;
        copy($file->getRealPath(), $dest);

        try {
            return $fn($dest);
        } finally {
            @unlink($dest);
        }
    }

    /** Regole di validazione condivise tra creazione e modifica. */
    private function validateData(Request $request): array
    {
        return $request->validate([
            'first_name'         => ['required', 'string', 'max:100'],
            'last_name'          => ['required', 'string', 'max:100'],
            'sex'                => ['nullable', 'in:M,F'],
            'fiscal_code'        => ['nullable', 'string', 'max:32'],
            'phone'              => ['nullable', 'string', 'max:40'],
            'email'              => ['nullable', 'email', 'max:255'],
            'address'            => ['nullable', 'string', 'max:255'],
            'birth_date'         => ['nullable', 'date_format:Y-m-d'],
            'health_card_expiry' => ['nullable', 'date_format:Y-m-d'],
        ]);
    }

    /** Ricerca usata dal pannello di prenotazione (JSON). */
    public function search(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));

        if (mb_strlen($query) < 2) {
            return response()->json(['patients' => []]);
        }

        $patients = Patient::query()
            ->where(function ($q) use ($query) {
                $q->where('first_name', 'like', "%{$query}%")
                    ->orWhere('last_name', 'like', "%{$query}%")
                    ->orWhere('fiscal_code', 'like', "%{$query}%");
            })
            ->orderBy('last_name')
            ->limit(20)
            ->get()
            ->map(fn (Patient $p) => [
                'id'          => $p->id,
                'full_name'   => $p->full_name,
                'fiscal_code' => $p->fiscal_code,
                'phone'       => $p->phone,
                'email'       => $p->email,
                'birth_date'  => $p->birth_date?->toDateString(),
            ]);

        return response()->json(['patients' => $patients]);
    }
}
