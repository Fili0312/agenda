<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * Multi-tenancy "un medico = un account".
 *
 * Ogni model che usa questo trait:
 *  - viene filtrato automaticamente sul medico loggato (global scope), così le
 *    query esistenti dei controller non vanno toccate e non c'è rischio di
 *    vedere dati di un altro studio;
 *  - alla creazione riceve automaticamente lo `user_id` del medico loggato.
 *
 * Nota: il global scope si applica solo quando c'è un utente autenticato sul
 * guard web (medico). Nei contesti senza utente (seeder, comandi artisan,
 * import) il filtro è inattivo: in quei casi lo `user_id` va impostato a mano.
 */
trait BelongsToUser
{
    public static function bootBelongsToUser(): void
    {
        // Filtra ogni lettura sul medico autenticato.
        static::addGlobalScope('user', function (Builder $builder) {
            if (Auth::hasUser()) {
                $builder->where($builder->getModel()->getTable() . '.user_id', Auth::id());
            }
        });

        // Imposta il proprietario alla creazione, se non già valorizzato.
        static::creating(function ($model) {
            if (empty($model->user_id) && Auth::hasUser()) {
                $model->user_id = Auth::id();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Query esplicita senza filtro per tenant (per seeder, job, admin). */
    public function scopeWithoutUserScope(Builder $query): Builder
    {
        return $query->withoutGlobalScope('user');
    }
}
