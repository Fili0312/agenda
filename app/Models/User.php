<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Medico/tenant. Ogni utente possiede i propri pazienti, prestazioni, sedi,
 * turni, eccezioni e appuntamenti (vedi trait App\Models\Concerns\BelongsToUser).
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** Ruoli di piattaforma. */
    public const ROLE_ADMIN = 'admin';
    public const ROLE_DOCTOR = 'doctor';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isDoctor(): bool
    {
        return $this->role === self::ROLE_DOCTOR;
    }

    public function patients(): HasMany
    {
        return $this->hasMany(Patient::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function medicalServices(): HasMany
    {
        return $this->hasMany(MedicalService::class);
    }

    public function locations(): HasMany
    {
        return $this->hasMany(Location::class);
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(Shift::class);
    }

    public function agendaExceptions(): HasMany
    {
        return $this->hasMany(AgendaException::class);
    }

    /** Inviti emessi verso questo account (es. onboarding del medico). */
    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    /**
     * Stato di onboarding del medico per l'area admin.
     * Richiede la relazione `invitations` già caricata.
     *
     * @return 'in_attesa'|'invito_scaduto'|'sospeso'|'attivo'
     */
    public function doctorStatus(): string
    {
        $invitation = $this->invitations->sortByDesc('id')->first();

        if ($invitation && ! $invitation->isAccepted()) {
            return $invitation->isExpired() ? 'invito_scaduto' : 'in_attesa';
        }

        return $this->is_active ? 'attivo' : 'sospeso';
    }
}
