<?php

namespace App\Services;

use App\Models\Location;
use App\Models\MedicalService;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Provisioning iniziale di un nuovo medico.
 *
 * Alla registrazione l'agenda sarebbe completamente vuota (nessun turno =
 * nessuno slot prenotabile). Per renderla subito utilizzabile creiamo una
 * configurazione di partenza sensata, che il medico può poi modificare:
 *  - una sede;
 *  - una prestazione di esempio;
 *  - i turni settimanali lun-ven (mattina e pomeriggio).
 *
 * Tutti i record sono valorizzati con lo `user_id` del medico in modo esplicito,
 * senza dipendere dallo stato di autenticazione al momento della creazione.
 */
class DoctorProvisioner
{
    /** Turni di default: lun-ven, mattina e pomeriggio (day_of_week ISO 1-5). */
    private const DEFAULT_SHIFTS = [
        ['09:00', '13:00'],
        ['15:00', '19:00'],
    ];

    public function provision(User $user): void
    {
        DB::transaction(function () use ($user) {
            Location::create([
                'user_id' => $user->id,
                'name'    => 'Studio principale',
            ]);

            MedicalService::create([
                'user_id'          => $user->id,
                'name'             => 'Visita',
                'duration_minutes' => 30,
                'color'            => '#2563eb',
            ]);

            foreach (range(1, 5) as $day) {
                foreach (self::DEFAULT_SHIFTS as [$start, $end]) {
                    Shift::create([
                        'user_id'     => $user->id,
                        'day_of_week' => $day,
                        'start_time'  => $start,
                        'end_time'    => $end,
                    ]);
                }
            }
        });
    }
}
