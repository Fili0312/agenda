<?php

namespace Database\Seeders;

use App\Models\MedicalService;
use Illuminate\Database\Seeder;

class MedicalServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            ['name' => 'Visita veloce',        'duration_minutes' => 10, 'color' => '#2f6df6'], // blu
            ['name' => 'Visita urgente',       'duration_minutes' => 20, 'color' => '#e11d48'], // rosso
            ['name' => 'Prima visita',         'duration_minutes' => 30, 'color' => '#16a34a'], // verde
            ['name' => 'Controllo',            'duration_minutes' => 15, 'color' => '#7c3aed'], // viola
            ['name' => 'Visita specialistica', 'duration_minutes' => 45, 'color' => '#f97316'], // arancione
            ['name' => 'Ecografia',            'duration_minutes' => 30, 'color' => '#0ea5e9'], // azzurro
            ['name' => 'Medicazione',          'duration_minutes' => 20, 'color' => '#ec4899'], // rosa
        ];

        foreach ($services as $service) {
            MedicalService::updateOrCreate(['name' => $service['name']], $service);
        }
    }
}
