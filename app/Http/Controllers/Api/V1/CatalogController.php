<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Catalogo del medico del paziente: prestazioni e sedi disponibili per la
 * prenotazione. Sempre limitato al tenant del paziente (patient->doctor).
 */
class CatalogController extends ApiController
{
    public function services(Request $request): JsonResponse
    {
        $doctor = $request->user()->doctor;

        $services = $doctor->medicalServices()->orderBy('name')->get()
            ->map(fn ($s) => $this->serviceData($s));

        return response()->json(['services' => $services]);
    }

    public function locations(Request $request): JsonResponse
    {
        $doctor = $request->user()->doctor;

        $locations = $doctor->locations()->orderBy('name')->get()
            ->map(fn ($l) => $this->locationData($l));

        return response()->json(['locations' => $locations]);
    }
}
