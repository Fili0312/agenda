<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed dell'applicazione.
     */
    public function run(): void
    {
        // Medico demo per l'accesso all'agenda.
        $doctor = User::updateOrCreate(
            ['email' => 'operatore@studio.it'],
            [
                'name'     => 'Operatore Studio',
                'password' => Hash::make('agenda2026'),
            ],
        );

        // Tutti i dati demo appartengono a questo medico. Impostando il contesto
        // utente, il trait BelongsToUser valorizza automaticamente lo user_id e
        // filtra le letture sul tenant, senza modificare i singoli seeder.
        Auth::setUser($doctor);

        $this->call([
            MedicalServiceSeeder::class,
            LocationSeeder::class,
            ShiftSeeder::class,
            PatientSeeder::class,
            AppointmentSeeder::class,
        ]);
    }
}
