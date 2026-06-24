<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAppointmentRequest;
use App\Models\Appointment;
use App\Models\MedicalService;
use App\Models\Patient;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Creazione delle prenotazioni.
 *
 * Le sovrapposizioni tra appuntamenti sono CONSENTITE: vengono solo segnalate
 * lato client (con richiesta di conferma) prima dell'invio.
 */
class AppointmentController extends Controller
{
    public function store(StoreAppointmentRequest $request): JsonResponse
    {
        $data = $request->validated();

        // La durata (e quindi l'ora di fine) deriva SEMPRE dalla prestazione,
        // non dai dati inviati dal browser.
        $service  = MedicalService::findOrFail($data['medical_service_id']);
        $start    = $data['start_time'];                       // "HH:MM"
        $end      = $this->addMinutes($start, $service->duration_minutes); // "HH:MM"
        $date     = $data['appointment_date'];

        $appointment = DB::transaction(function () use ($data, $service, $start, $end, $date) {
            // Paziente: esistente oppure nuovo.
            $patient = $this->resolvePatient($data);

            // Creazione appuntamento (sovrapposizioni permesse).
            return Appointment::create([
                'patient_id'         => $patient->id,
                'medical_service_id' => $service->id,
                'location_id'        => $data['location_id'],
                'appointment_date'   => $date,
                'start_time'         => $start,
                'end_time'           => $end,
                'duration_minutes'   => $service->duration_minutes,
                'notes'              => $data['notes'] ?? null,
                'status'             => 'booked',
            ]);
        });

        $appointment->load(['patient', 'medicalService', 'location']);

        return response()->json([
            'message'     => 'Prenotazione salvata con successo.',
            'appointment' => AgendaController::serialize($appointment),
        ], 201);
    }

    /**
     * Sposta un appuntamento su un nuovo giorno/orario.
     * La durata (e quindi l'ora di fine) resta quella della prestazione.
     */
    public function update(Request $request, Appointment $appointment): JsonResponse
    {
        $data = $request->validate([
            'appointment_date' => ['required', 'date_format:Y-m-d'],
            'start_time'       => ['required', 'date_format:H:i'],
        ]);

        $start = $data['start_time'];
        $end   = $this->addMinutes($start, $appointment->duration_minutes);
        $date  = $data['appointment_date'];

        // Sovrapposizioni permesse: si aggiorna direttamente.
        $appointment->update([
            'appointment_date' => $date,
            'start_time'       => $start,
            'end_time'         => $end,
        ]);

        $appointment->load(['patient', 'medicalService', 'location']);

        return response()->json([
            'message'     => 'Appuntamento spostato con successo.',
            'appointment' => AgendaController::serialize($appointment),
        ]);
    }

    /** Elimina un appuntamento. */
    public function destroy(Appointment $appointment): JsonResponse
    {
        $appointment->delete();

        return response()->json(['message' => 'Appuntamento eliminato.']);
    }

    /** Trova il paziente esistente o ne crea uno nuovo dall'anagrafica. */
    private function resolvePatient(array $data): Patient
    {
        if (! empty($data['patient_id'])) {
            return Patient::findOrFail($data['patient_id']);
        }

        return Patient::create([
            'first_name'  => $data['first_name'],
            'last_name'   => $data['last_name'] ?? null,
            'fiscal_code' => $data['fiscal_code'] ?? null,
            'phone'       => $data['phone'] ?? null,
            'email'       => $data['email'] ?? null,
            'birth_date'  => $data['birth_date'] ?? null,
        ]);
    }

    /** Somma minuti ad un orario "HH:MM" e restituisce "HH:MM". */
    private function addMinutes(string $time, int $minutes): string
    {
        return Carbon::createFromFormat('H:i', $time)->addMinutes($minutes)->format('H:i');
    }
}
