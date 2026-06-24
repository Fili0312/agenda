<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Location;
use App\Models\MedicalService;
use App\Models\Patient;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class AppointmentSeeder extends Seeder
{
    public function run(): void
    {
        // Usa oggi se è un giorno lavorativo (lun-ven), altrimenti il prossimo lunedì.
        $date = Carbon::today();
        if ($date->dayOfWeekIso >= 6) {
            $date = $date->next(Carbon::MONDAY);
        }
        $dateStr = $date->toDateString();

        $patients  = Patient::orderBy('id')->get()->values();
        $locations = Location::orderBy('id')->get()->values();
        $services  = MedicalService::all()->keyBy('name');

        if ($patients->isEmpty() || $locations->isEmpty() || $services->isEmpty()) {
            return;
        }

        // [start, nome prestazione, indice paziente, indice luogo]
        $rows = [
            ['08:00', 'Prima visita',         0, 0],
            ['09:00', 'Ecografia',            1, 1],
            ['10:10', 'Visita urgente',       2, 0],
            ['11:00', 'Visita specialistica', 3, 2],
            ['15:30', 'Controllo',            4, 1],
            ['16:20', 'Medicazione',          0, 0],
        ];

        foreach ($rows as [$start, $serviceName, $pIdx, $lIdx]) {
            $service = $services->get($serviceName);
            if (! $service) {
                continue;
            }

            $end = Carbon::createFromFormat('H:i', $start)
                ->addMinutes($service->duration_minutes)
                ->format('H:i');

            Appointment::updateOrCreate(
                ['appointment_date' => $dateStr, 'start_time' => $start],
                [
                    'patient_id'         => $patients[$pIdx % $patients->count()]->id,
                    'medical_service_id' => $service->id,
                    'location_id'        => $locations[$lIdx % $locations->count()]->id,
                    'end_time'           => $end,
                    'duration_minutes'   => $service->duration_minutes,
                    'notes'              => null,
                    'status'             => 'booked',
                ],
            );
        }
    }
}
