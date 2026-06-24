<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\Patient;
use App\Models\User;
use App\Notifications\DoctorInvitation;
use App\Notifications\PatientInvitation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Gestione degli inviti monouso (sottosistema condiviso medici + pazienti).
 *
 * Nel DB salviamo solo l'hash del token; il token in chiaro è restituito una
 * sola volta (per costruire il link) e mai più recuperabile.
 */
class InvitationService
{
    /** Durata di validità dell'invito. */
    private const EXPIRES_HOURS = 72;

    /**
     * Invita un nuovo medico: crea l'account in stato "in attesa" (password
     * casuale inutilizzabile finché non accetta) e invia l'email con il link.
     */
    public function inviteDoctor(string $email, string $name, User $admin): Invitation
    {
        return DB::transaction(function () use ($email, $name, $admin) {
            $doctor = User::create([
                'name'      => $name,
                'email'     => $email,
                'password'  => Hash::make(Str::random(40)), // sostituita all'accettazione
                'role'      => User::ROLE_DOCTOR,
                'is_active' => true,
            ]);

            return $this->issueInvitation(
                ['user_id' => $doctor->id],
                ['email' => $email, 'role' => User::ROLE_DOCTOR, 'name' => $name, 'invited_by' => $admin->id],
                $doctor,
                DoctorInvitation::class,
            );
        });
    }

    /** Rigenera il token e rispedisce l'invito a un medico ancora in attesa. */
    public function resendDoctorInvitation(User $doctor, User $admin): Invitation
    {
        return $this->issueInvitation(
            ['user_id' => $doctor->id],
            ['email' => $doctor->email, 'role' => User::ROLE_DOCTOR, 'name' => $doctor->name, 'invited_by' => $admin->id],
            $doctor,
            DoctorInvitation::class,
        );
    }

    /**
     * Invita un paziente ad attivare l'app. L'invito è legato al record paziente
     * esistente (anagrafica del medico); il tenant resta il medico del paziente.
     */
    public function invitePatient(Patient $patient, User $doctor): Invitation
    {
        return $this->issueInvitation(
            ['patient_id' => $patient->id],
            ['email' => $patient->email, 'role' => 'patient', 'name' => $patient->full_name, 'invited_by' => $doctor->id],
            $patient,
            PatientInvitation::class,
        );
    }

    /**
     * Accetta l'invito di un MEDICO: imposta password, attiva l'account, esegue
     * il provisioning iniziale. Lancia eccezione se il token non è valido.
     */
    public function accept(string $plainToken, string $password): User
    {
        $invitation = $this->findPending($plainToken);

        if (! $invitation || $invitation->role !== User::ROLE_DOCTOR || ! $invitation->user) {
            throw new \RuntimeException('Invito non valido, scaduto o già utilizzato.');
        }

        return DB::transaction(function () use ($invitation, $password) {
            $user = $invitation->user;
            $user->forceFill([
                'password'  => Hash::make($password),
                'is_active' => true,
            ])->save();

            $invitation->forceFill(['accepted_at' => now()])->save();

            if ($user->isDoctor() && $user->locations()->count() === 0) {
                app(DoctorProvisioner::class)->provision($user);
            }

            return $user;
        });
    }

    /**
     * Accetta l'invito di un PAZIENTE: imposta la password sull'account app del
     * paziente e marca l'invito come usato. Lancia eccezione se non valido.
     */
    public function acceptPatientInvitation(string $plainToken, string $password): Patient
    {
        $invitation = $this->findPending($plainToken);

        if (! $invitation || $invitation->role !== 'patient' || ! $invitation->patient) {
            throw new \RuntimeException('Invito non valido, scaduto o già utilizzato.');
        }

        return DB::transaction(function () use ($invitation, $password) {
            $patient = $invitation->patient;
            $patient->password = $password; // il cast "hashed" lo cifra
            $patient->save();

            $invitation->forceFill(['accepted_at' => now()])->save();

            return $patient;
        });
    }

    /** Invito ancora utilizzabile per il token in chiaro, altrimenti null. */
    public function findPending(string $plainToken): ?Invitation
    {
        $invitation = Invitation::where('token', $this->hash($plainToken))->first();

        return $invitation && $invitation->isPending() ? $invitation : null;
    }

    /**
     * Crea/sostituisce l'invito (chiave $uniqueBy) e invia la notifica.
     * Il token in chiaro è disponibile solo qui (passato alla notifica).
     *
     * @param  array<string, mixed>  $uniqueBy
     * @param  array<string, mixed>  $attributes
     * @param  Model&\Illuminate\Notifications\Notifiable  $notifiable
     * @param  class-string  $notificationClass  notifica che accetta il token nel costruttore
     */
    private function issueInvitation(array $uniqueBy, array $attributes, Model $notifiable, string $notificationClass): Invitation
    {
        $plain = Str::random(64);

        $invitation = Invitation::updateOrCreate($uniqueBy, array_merge($attributes, [
            'token'       => $this->hash($plain),
            'expires_at'  => now()->addHours(self::EXPIRES_HOURS),
            'accepted_at' => null,
        ]));

        $notifiable->notify(new $notificationClass($plain));

        return $invitation;
    }

    private function hash(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }
}
