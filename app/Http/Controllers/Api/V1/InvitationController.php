<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\InvitationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

/**
 * Accettazione dell'invito paziente dall'app: anteprima dell'invito e
 * attivazione dell'account (impostazione password) con rilascio del token.
 * Endpoint pubblici (il paziente non è ancora autenticato).
 */
class InvitationController extends ApiController
{
    public function __construct(private InvitationService $invitations)
    {
    }

    /** Anteprima dell'invito: chi invita, per quale paziente. */
    public function show(string $token): JsonResponse
    {
        $invitation = $this->invitations->findPending($token);

        if (! $invitation || $invitation->role !== 'patient' || ! $invitation->patient) {
            return response()->json(['message' => 'Invito non valido, scaduto o già utilizzato.'], 404);
        }

        return response()->json([
            'email'      => $invitation->email,
            'patient'    => $this->patientData($invitation->patient),
            'doctor'     => $invitation->patient->doctor ? $this->doctorData($invitation->patient->doctor) : null,
            'expires_at' => $invitation->expires_at->toIso8601String(),
        ]);
    }

    /** Attiva l'account paziente impostando la password e rilascia un token. */
    public function accept(Request $request, string $token): JsonResponse
    {
        $data = $request->validate([
            'password'    => ['required', 'confirmed', Password::defaults()],
            'device_name' => ['nullable', 'string', 'max:255'],
        ], [
            'password.confirmed' => 'La conferma password non coincide.',
        ]);

        try {
            $patient = $this->invitations->acceptPatientInvitation($token, $data['password']);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $apiToken = $patient->createToken($data['device_name'] ?? 'app')->plainTextToken;

        return response()->json([
            'token'   => $apiToken,
            'patient' => $this->patientData($patient),
            'doctor'  => $patient->doctor ? $this->doctorData($patient->doctor) : null,
        ], 201);
    }
}
