<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Patient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Autenticazione dell'app del paziente (token Sanctum).
 *
 * L'account app è attivo quando il paziente ha impostato una password
 * (tramite invito del medico — Fase 4). Il tenant del paziente è il suo medico
 * (patient->user_id), risolto dopo l'autenticazione.
 */
class AuthController extends ApiController
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email'       => ['required', 'email'],
            'password'    => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:255'],
        ]);

        // Cerca tra i pazienti con account app attivo. (Senza utente autenticato
        // il global scope è inattivo: la ricerca è su tutti i tenant, corretto.)
        $patient = Patient::query()
            ->where('email', $data['email'])
            ->whereNotNull('password')
            ->get()
            ->first(fn (Patient $p) => Hash::check($data['password'], $p->password));

        if (! $patient) {
            throw ValidationException::withMessages([
                'email' => ['Credenziali non valide.'],
            ]);
        }

        $token = $patient->createToken($data['device_name'] ?? 'app')->plainTextToken;

        return response()->json([
            'token'   => $token,
            'patient' => $this->patientData($patient),
            'doctor'  => $this->doctorData($patient->doctor),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $patient = $request->user();

        return response()->json([
            'patient' => $this->patientData($patient),
            'doctor'  => $this->doctorData($patient->doctor),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Disconnesso.']);
    }
}
