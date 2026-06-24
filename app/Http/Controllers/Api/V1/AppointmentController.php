<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Appointment;
use App\Services\SlotAvailabilityService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Appuntamenti del paziente: elenco, prenotazione (self-booking) e disdetta.
 *
 * Tutto è vincolato al paziente autenticato e al suo medico (tenant). Le
 * prenotazioni create dall'app nascono 'pending' e 'source = patient': sarà
 * lo studio a confermarle (Fase 5).
 */
class AppointmentController extends ApiController
{
    public function __construct(private SlotAvailabilityService $slots)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $patient = $request->user();
        $today   = Carbon::today();

        $appointments = $patient->appointments()
            ->with(['medicalService', 'location'])
            ->where('status', '!=', 'cancelled')
            ->orderBy('appointment_date')
            ->orderBy('start_time')
            ->get();

        [$upcoming, $past] = $appointments->partition(
            fn (Appointment $a) => $a->appointment_date->gte($today)
        );

        return response()->json([
            'upcoming' => $upcoming->values()->map(fn ($a) => $this->appointmentData($a)),
            'past'     => $past->sortByDesc('appointment_date')->values()->map(fn ($a) => $this->appointmentData($a)),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'service_id'  => ['required', 'integer'],
            'location_id' => ['required', 'integer'],
            'date'        => ['required', 'date_format:Y-m-d'],
            'start_time'  => ['required', 'date_format:H:i'],
            'notes'       => ['nullable', 'string', 'max:2000'],
        ]);

        $patient = $request->user();
        $doctor  = $patient->doctor;

        $service  = $doctor->medicalServices()->find($data['service_id']);
        $location = $doctor->locations()->find($data['location_id']);

        if (! $service || ! $location) {
            throw ValidationException::withMessages([
                'service_id' => ['Prestazione o sede non valida.'],
            ]);
        }

        $date = Carbon::createFromFormat('Y-m-d', $data['date'])->startOfDay();

        // La disponibilità è ricalcolata server-side: non ci si fida del client.
        if (! $this->slots->isSlotBookable($doctor, $service, $date, $data['start_time'])) {
            throw ValidationException::withMessages([
                'start_time' => ['Questo orario non è (più) disponibile.'],
            ]);
        }

        $start = $data['start_time'];
        $end   = Carbon::createFromFormat('H:i', $start)
            ->addMinutes($service->duration_minutes)->format('H:i');

        $appointment = Appointment::create([
            'user_id'            => $doctor->id,
            'patient_id'         => $patient->id,
            'medical_service_id' => $service->id,
            'location_id'        => $location->id,
            'appointment_date'   => $date->toDateString(),
            'start_time'         => $start,
            'end_time'           => $end,
            'duration_minutes'   => $service->duration_minutes,
            'notes'              => $data['notes'] ?? null,
            'status'             => 'pending',
            'source'             => 'patient',
        ]);

        $appointment->load(['medicalService', 'location']);

        return response()->json([
            'message'     => 'Richiesta di prenotazione inviata. In attesa di conferma dello studio.',
            'appointment' => $this->appointmentData($appointment),
        ], 201);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $patient = $request->user();

        // Solo i propri appuntamenti (lookup vincolato al paziente).
        $appointment = $patient->appointments()->find($id);

        if (! $appointment) {
            return response()->json(['message' => 'Appuntamento non trovato.'], 404);
        }

        $appointment->update(['status' => 'cancelled']);

        return response()->json(['message' => 'Prenotazione annullata.']);
    }
}
