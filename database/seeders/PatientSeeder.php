<?php

namespace Database\Seeders;

use App\Models\Patient;
use Illuminate\Database\Seeder;

class PatientSeeder extends Seeder
{
    public function run(): void
    {
        $patients = [
            ['first_name' => 'Mario',    'last_name' => 'Rossi',    'fiscal_code' => 'RSSMRA80A01H501U', 'phone' => '3331112233', 'email' => 'mario.rossi@example.com',    'birth_date' => '1980-01-01'],
            ['first_name' => 'Giulia',   'last_name' => 'Bianchi',  'fiscal_code' => 'BNCGLI90M41F205Z', 'phone' => '3334445566', 'email' => 'giulia.bianchi@example.com', 'birth_date' => '1990-08-01'],
            ['first_name' => 'Luca',     'last_name' => 'Verdi',    'fiscal_code' => 'VRDLCU75T10L219K', 'phone' => '3337778899', 'email' => 'luca.verdi@example.com',     'birth_date' => '1975-12-10'],
            ['first_name' => 'Anna',     'last_name' => 'Ferrari',  'fiscal_code' => 'FRRNNA85E55A662W', 'phone' => '3201234567', 'email' => 'anna.ferrari@example.com',   'birth_date' => '1985-05-15'],
            ['first_name' => 'Paolo',    'last_name' => 'Esposito', 'fiscal_code' => 'SPSPLA70B20F839X', 'phone' => '3479876543', 'email' => 'paolo.esposito@example.com', 'birth_date' => '1970-02-20'],
        ];

        foreach ($patients as $patient) {
            Patient::updateOrCreate(['fiscal_code' => $patient['fiscal_code']], $patient);
        }
    }
}
