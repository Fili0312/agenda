<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\MedicalService;
use App\Models\Shift;
use App\Models\User;
use Carbon\Carbon;

/**
 * Calcolo della disponibilità — UNICA fonte di verità per turni e slot liberi.
 *
 * Usato sia dall'agenda web (tramite AgendaController, per i turni del giorno)
 * sia dall'API del paziente (per gli slot prenotabili). Le query sono sempre
 * vincolate esplicitamente al medico (tenant) passato come parametro, così il
 * servizio funziona identico con o senza utente autenticato sul guard web.
 *
 * Differenza chiave rispetto al booking del medico: per il self-booking del
 * paziente le sovrapposizioni NON sono ammesse, quindi gli slot occupati sono
 * esclusi (mentre nell'agenda del medico l'overbooking è consentito).
 */
class SlotAvailabilityService
{
    /** Passo predefinito tra gli orari di inizio proposti (minuti). */
    public const DEFAULT_STEP_MINUTES = 10;

    /**
     * Turni effettivi del giorno per un medico, applicando le eccezioni:
     *  - giorno chiuso  -> nessun turno;
     *  - orari speciali -> usati al posto di quelli settimanali.
     *
     * @return list<array{start_time: string, end_time: string}>  HH:MM
     */
    public function shiftsForDate(User $doctor, Carbon $date): array
    {
        $exception = $doctor->agendaExceptions()
            ->whereDate('date', $date->toDateString())
            ->first();

        if ($exception) {
            if ($exception->is_closed) {
                return [];
            }
            if (! empty($exception->custom_ranges)) {
                return array_map(fn ($r) => [
                    'start_time' => substr($r[0], 0, 5),
                    'end_time'   => substr($r[1], 0, 5),
                ], $exception->custom_ranges);
            }
        }

        return $doctor->shifts()
            ->where('day_of_week', $date->dayOfWeekIso)
            ->orderBy('start_time')
            ->get()
            ->map(fn (Shift $shift) => [
                'start_time' => substr($shift->start_time, 0, 5),
                'end_time'   => substr($shift->end_time, 0, 5),
            ])
            ->all();
    }

    /**
     * Slot prenotabili dal paziente per (medico, prestazione, data): orari di
     * inizio in cui l'intera durata della prestazione entra in un turno e non
     * si sovrappone ad alcun appuntamento esistente. Per la giornata odierna
     * vengono esclusi gli orari già passati.
     *
     * @return list<array{start: string, end: string}>  HH:MM
     */
    public function availableSlots(User $doctor, MedicalService $service, Carbon $date, ?int $stepMinutes = null): array
    {
        $step     = $stepMinutes ?: self::DEFAULT_STEP_MINUTES;
        $duration = $service->duration_minutes;

        $shifts = $this->shiftsForDate($doctor, $date);
        if (empty($shifts)) {
            return [];
        }

        // Intervalli [inizio, fine] in minuti degli appuntamenti non annullati.
        $busy = $doctor->appointments()
            ->forDate($date->toDateString())
            ->get(['start_time', 'end_time'])
            ->map(fn (Appointment $a) => [
                $this->toMinutes(substr($a->start_time, 0, 5)),
                $this->toMinutes(substr($a->end_time, 0, 5)),
            ])
            ->all();

        // Per oggi: niente slot nel passato.
        $minStart = $date->isToday()
            ? Carbon::now()->hour * 60 + Carbon::now()->minute
            : null;

        $slots = [];
        foreach ($shifts as $range) {
            $shiftStart = $this->toMinutes($range['start_time']);
            $shiftEnd   = $this->toMinutes($range['end_time']);

            // L'inizio è valido finché l'intera durata resta dentro il turno.
            for ($m = $shiftStart; $m + $duration <= $shiftEnd; $m += $step) {
                if ($minStart !== null && $m < $minStart) {
                    continue;
                }

                $end = $m + $duration;
                $overlaps = false;
                foreach ($busy as [$bStart, $bEnd]) {
                    if ($m < $bEnd && $end > $bStart) {
                        $overlaps = true;
                        break;
                    }
                }

                if (! $overlaps) {
                    $slots[] = [
                        'start' => $this->toTime($m),
                        'end'   => $this->toTime($end),
                    ];
                }
            }
        }

        return $slots;
    }

    /**
     * Verifica puntuale: lo slot (start, durata) è prenotabile dal paziente?
     * Usata in fase di creazione prenotazione per non fidarsi del client.
     */
    public function isSlotBookable(User $doctor, MedicalService $service, Carbon $date, string $startTime): bool
    {
        foreach ($this->availableSlots($doctor, $service, $date) as $slot) {
            if ($slot['start'] === substr($startTime, 0, 5)) {
                return true;
            }
        }

        return false;
    }

    private function toMinutes(string $hhmm): int
    {
        [$h, $m] = array_map('intval', explode(':', $hhmm));

        return $h * 60 + $m;
    }

    private function toTime(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }
}
