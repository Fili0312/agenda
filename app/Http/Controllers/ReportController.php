<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Patient;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pagine di consultazione (sola lettura):
 *  - ricerca di tutti gli appuntamenti di un paziente (passati e futuri);
 *  - statistiche per intervallo di date.
 */
class ReportController extends Controller
{
    /**
     * Ricerca appuntamenti per nome/cognome/codice fiscale del paziente.
     * Restituisce due elenchi: prossimi (da oggi) e passati.
     */
    public function appointments(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $upcoming = collect();
        $past = collect();
        $searched = $q !== '';

        if (mb_strlen($q) >= 2) {
            $patientIds = Patient::query()
                ->where(function (Builder $w) use ($q) {
                    $w->where('first_name', 'like', "%{$q}%")
                        ->orWhere('last_name', 'like', "%{$q}%")
                        ->orWhere('fiscal_code', 'like', "%{$q}%");
                })
                ->pluck('id');

            if ($patientIds->isNotEmpty()) {
                $appointments = Appointment::with(['patient', 'medicalService', 'location'])
                    ->whereIn('patient_id', $patientIds)
                    ->where('status', '!=', 'cancelled')
                    ->orderBy('appointment_date')
                    ->orderBy('start_time')
                    ->get();

                $today = Carbon::today();
                [$upcoming, $past] = $appointments->partition(
                    fn (Appointment $a) => $a->appointment_date->gte($today)
                );
                // I passati: più recenti in alto.
                $past = $past->sortByDesc('appointment_date')->values();
            }
        }

        return view('reports.appointments', compact('q', 'searched', 'upcoming', 'past'));
    }

    /**
     * Statistiche sugli appuntamenti in un intervallo di date:
     * totale, conteggio per paziente e per prestazione.
     */
    public function statistics(Request $request): View
    {
        $from = $this->parseDate($request->query('from'), Carbon::now()->startOfMonth());
        $to   = $this->parseDate($request->query('to'), Carbon::now()->endOfMonth());

        // Se l'utente inverte le date, le riordino.
        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        $fromStr = $from->toDateString();
        $toStr   = $to->toDateString();

        $total = $this->baseQuery($fromStr, $toStr)->count();

        $perPatient = $this->baseQuery($fromStr, $toStr)
            ->selectRaw('patient_id, COUNT(*) as cnt')
            ->groupBy('patient_id')
            ->orderByDesc('cnt')
            ->with('patient')
            ->get();

        $perService = $this->baseQuery($fromStr, $toStr)
            ->selectRaw('medical_service_id, COUNT(*) as cnt')
            ->groupBy('medical_service_id')
            ->orderByDesc('cnt')
            ->with('medicalService')
            ->get();

        return view('reports.statistics', [
            'from'       => $fromStr,
            'to'         => $toStr,
            'total'      => $total,
            'perPatient' => $perPatient,
            'perService' => $perService,
        ]);
    }

    /** Query di base sugli appuntamenti "validi" entro l'intervallo. */
    private function baseQuery(string $from, string $to): Builder
    {
        return Appointment::query()
            ->where('status', '!=', 'cancelled')
            ->whereBetween('appointment_date', [$from, $to]);
    }

    /** Interpreta una data Y-m-d dalla querystring, con fallback. */
    private function parseDate(?string $raw, Carbon $fallback): Carbon
    {
        try {
            return $raw ? Carbon::createFromFormat('Y-m-d', $raw)->startOfDay() : $fallback;
        } catch (\Throwable) {
            return $fallback;
        }
    }
}
