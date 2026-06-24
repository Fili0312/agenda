<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Ufficio medico', 'Ambulatorio 1', 'Ambulatorio 2'] as $name) {
            Location::updateOrCreate(['name' => $name]);
        }
    }
}
