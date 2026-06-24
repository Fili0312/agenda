<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Notifications\AppointmentConfirmed;
use App\Notifications\AppointmentRejected;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Richieste di prenotazione create dai pazienti via app (status 'pending',
 * source 'patient'): lo studio le conferma o le rifiuta. Tutte le query sono
 * vincolate al medico loggato dal global scope.
 */
class BookingRequestController extends Controller
{
    /** Elenco delle richieste in attesa di conferma. */
    public function index(): View
    {
        $requests = Appointment::with(['patient', 'medicalService', 'location'])
            ->where('status', 'pending')
            ->where('source', 'patient')
            ->orderBy('appointment_date')
            ->orderBy('start_time')
            ->get();

        return view('requests.index', compact('requests'));
    }

    public function confirm(Appointment $appointment): RedirectResponse
    {
        $this->assertPendingPatientRequest($appointment);

        $appointment->update(['status' => 'booked']);
        $appointment->patient?->notify(new AppointmentConfirmed($appointment));

        return back()->with('success', 'Prenotazione confermata.');
    }

    public function reject(Appointment $appointment): RedirectResponse
    {
        $this->assertPendingPatientRequest($appointment);

        $appointment->update(['status' => 'rejected']);
        $appointment->patient?->notify(new AppointmentRejected($appointment));

        return back()->with('success', 'Prenotazione rifiutata.');
    }

    /** Agisce solo su richieste paziente ancora in attesa. */
    private function assertPendingPatientRequest(Appointment $appointment): void
    {
        abort_unless(
            $appointment->status === 'pending' && $appointment->source === 'patient',
            404,
        );
    }
}
