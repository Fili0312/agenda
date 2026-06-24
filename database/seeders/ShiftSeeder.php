<?php

namespace Database\Seeders;

use App\Models\Shift;
use Illuminate\Database\Seeder;

class ShiftSeeder extends Seeder
{
    public function run(): void
    {
        // Dal lunedì (1) al venerdì (5): mattina e pomeriggio.
        for ($day = 1; $day <= 5; $day++) {
            foreach ([['08:00', '13:00'], ['15:00', '19:00']] as [$start, $end]) {
                Shift::updateOrCreate(
                    ['day_of_week' => $day, 'start_time' => $start],
                    ['end_time' => $end],
                );
            }
        }
    }
}
