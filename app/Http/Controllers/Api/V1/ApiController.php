<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Location;
use App\Models\MedicalService;
use App\Models\Patient;
use App\Models\User;

/**
 * Base per i controller API v1: formattazione condivisa dei payload JSON.
 * Nessun dato di altri tenant è mai esposto perché tutte le query partono
 * dal medico ricavato da $patient->doctor (vedi singoli controller).
 */
abstract class ApiController extends Controller
{
    protected function patientData(Patient $p): array
    {
        return [
            'id'         => $p->id,
            'first_name' => $p->first_name,
            'last_name'  => $p->last_name,
            'full_name'  => $p->full_name,
            'email'      => $p->email,
            'phone'      => $p->phone,
        ];
    }

    protected function doctorData(User $d): array
    {
        return [
            'id'   => $d->id,
            'name' => $d->name,
        ];
    }

    protected function serviceData(MedicalService $s): array
    {
        return [
            'id'               => $s->id,
            'name'             => $s->name,
            'duration_minutes' => $s->duration_minutes,
            'color'            => $s->color,
        ];
    }

    protected function locationData(Location $l): array
    {
        return [
            'id'   => $l->id,
            'name' => $l->name,
        ];
    }

    protected function appointmentData(Appointment $a): array
    {
        return [
            'id'               => $a->id,
            'date'             => $a->appointment_date->toDateString(),
            'start_time'       => substr($a->start_time, 0, 5),
            'end_time'         => substr($a->end_time, 0, 5),
            'duration_minutes' => $a->duration_minutes,
            'status'           => $a->status,
            'source'           => $a->source,
            'notes'            => $a->notes,
            'service'          => $a->relationLoaded('medicalService') && $a->medicalService
                ? $this->serviceData($a->medicalService) : null,
            'location'         => $a->relationLoaded('location') && $a->location
                ? $this->locationData($a->location) : null,
        ];
    }
}
