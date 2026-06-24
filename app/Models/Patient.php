<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Auth\Authenticatable as AuthenticatableTrait;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Paziente: anagrafica gestita dal medico e, quando attiva l'app, account
 * autenticabile via token Sanctum. Il tenant (medico) del paziente è user_id.
 */
class Patient extends Model implements AuthenticatableContract
{
    use AuthenticatableTrait, BelongsToUser, HasApiTokens, Notifiable;

    protected $fillable = [
        'user_id',
        'first_name',
        'last_name',
        'sex',
        'fiscal_code',
        'phone',
        'email',
        'address',
        'birth_date',
        'health_card_expiry',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'birth_date'         => 'date',
        'health_card_expiry' => 'date',
        'password'           => 'hashed',
    ];

    /** Il medico (tenant) a cui appartiene il paziente. */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    /** L'account app è attivo quando è stata impostata una password. */
    public function hasAppAccount(): bool
    {
        return $this->password !== null;
    }

    /**
     * Stato dell'account app per la UI del medico.
     * Richiede la relazione `invitations` caricata.
     *
     * @return 'attivo'|'invitato'|'invito_scaduto'|'nessuno'
     */
    public function appStatus(): string
    {
        if ($this->hasAppAccount()) {
            return 'attivo';
        }

        $invitation = $this->invitations->sortByDesc('id')->first();
        if ($invitation) {
            return $invitation->isExpired() ? 'invito_scaduto' : 'invitato';
        }

        return 'nessuno';
    }

    /** Nome completo "Cognome Nome" comodo per la UI. */
    public function getFullNameAttribute(): string
    {
        return trim("{$this->last_name} {$this->first_name}");
    }
}
