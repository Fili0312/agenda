<?php

namespace App\Http\Controllers;

use App\Models\AgendaException;
use App\Models\Appointment;
use App\Models\Location;
use App\Models\MedicalService;
use App\Services\SlotAvailabilityService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Gestisce la visualizzazione dell'agenda giornaliera.
 */
class AgendaController extends Controller
{
    public function __construct(private SlotAvailabilityService $slots)
    {
    }

    /**
     * Pagina principale dell'agenda.
     * Inietta nella view i dati iniziali (prestazioni, luoghi, turni e
     * appuntamenti del giorno selezionato) già pronti per il bootstrap JS.
     */
    public function index(Request $request): View
    {
        $date = $this->resolveDate($request->query('date'));

        $bootstrap = [
            'selectedDate' => $date->toDateString(),
            'services'     => MedicalService::orderBy('id')->get(),
            'locations'    => Location::orderBy('id')->get(),
            'shifts'       => $this->shiftsForDate($date),
            'appointments' => $this->appointmentsForDate($date->toDateString()),
            'dayNotice'    => $this->dayNotice($date),
        ];

        return view('agenda.index', [
            'bootstrap' => $bootstrap,
        ]);
    }

    /**
     * Endpoint JSON usato dal frontend quando si cambia giorno:
     * restituisce turni del giorno + appuntamenti, senza ricaricare la pagina.
     */
    public function day(Request $request): JsonResponse
    {
        $date = $this->resolveDate($request->query('date'));

        return response()->json($this->dayData($date));
    }

    /**
     * Endpoint JSON per la vista settimanale: dato un giorno qualsiasi,
     * restituisce i 7 giorni della settimana (lun-dom) ciascuno con turni,
     * appuntamenti ed eventuale avviso.
     */
    public function week(Request $request): JsonResponse
    {
        $anchor    = $this->resolveDate($request->query('date'));
        $weekStart = $anchor->copy()->startOfWeek(Carbon::MONDAY);
        $weekEnd   = $weekStart->copy()->addDays(6);

        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $days[] = $this->dayData($weekStart->copy()->addDays($i));
        }

        return response()->json([
            'weekStart' => $weekStart->toDateString(),
            'weekEnd'   => $weekEnd->toDateString(),
            'days'      => $days,
        ]);
    }

    /** Dati completi di un singolo giorno (riusati da day() e week()). */
    private function dayData(Carbon $date): array
    {
        return [
            'selectedDate' => $date->toDateString(),
            'date'         => $date->toDateString(),
            'shifts'       => $this->shiftsForDate($date),
            'appointments' => $this->appointmentsForDate($date->toDateString()),
            'dayNotice'    => $this->dayNotice($date),
        ];
    }

    /** Interpreta la data richiesta, con fallback ad oggi. */
    private function resolveDate(?string $raw): Carbon
    {
        try {
            return $raw ? Carbon::createFromFormat('Y-m-d', $raw)->startOfDay() : Carbon::today();
        } catch (\Throwable) {
            return Carbon::today();
        }
    }

    /**
     * Turni effettivi del giorno. Le eccezioni per data hanno priorità:
     *  - giorno chiuso  -> nessuno slot;
     *  - orari speciali -> usa quelli al posto dei turni settimanali.
     */
    private function shiftsForDate(Carbon $date): array
    {
        // Fonte di verità centralizzata (condivisa con l'API del paziente).
        return $this->slots->shiftsForDate(Auth::user(), $date);
    }

    /** Eccezione configurata per la data, se presente. */
    private function exceptionFor(Carbon $date): ?AgendaException
    {
        return AgendaException::whereDate('date', $date->toDateString())->first();
    }

    /**
     * Messaggio informativo per il giorno: chiusura, orari speciali o nulla.
     */
    private function dayNotice(Carbon $date): ?array
    {
        $exception = $this->exceptionFor($date);
        if (! $exception) {
            return null;
        }

        if ($exception->is_closed) {
            return ['type' => 'closed', 'text' => 'Chiuso' . ($exception->note ? " — {$exception->note}" : '')];
        }
        if (! empty($exception->custom_ranges)) {
            return ['type' => 'custom', 'text' => 'Orari speciali' . ($exception->note ? " — {$exception->note}" : '')];
        }

        return null;
    }

    /** Appuntamenti del giorno, serializzati per il frontend. */
    private function appointmentsForDate(string $date): array
    {
        return Appointment::with(['patient', 'medicalService', 'location'])
            ->forDate($date)
            ->orderBy('start_time')
            ->get()
            ->map(fn (Appointment $a) => self::serialize($a))
            ->all();
    }

    /**
     * Forma JSON di un appuntamento, condivisa con AppointmentController.
     */
    public static function serialize(Appointment $a): array
    {
        return [
            'id'               => $a->id,
            'patient_name'     => $a->patient?->full_name ?? '—',
            'service_name'     => $a->medicalService?->name ?? '',
            'service_color'    => $a->medicalService?->color ?? '#64748b',
            'location_name'    => $a->location?->name ?? '',
            'start_time'       => substr($a->start_time, 0, 5),
            'end_time'         => substr($a->end_time, 0, 5),
            'duration_minutes' => $a->duration_minutes,
            'notes'            => $a->notes,
            'status'           => $a->status,
        ];
    }
}
