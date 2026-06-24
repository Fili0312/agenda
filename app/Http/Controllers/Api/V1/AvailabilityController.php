<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\SlotAvailabilityService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Slot prenotabili dal paziente per una prestazione in una data, calcolati
 * server-side dal SlotAvailabilityService (unica fonte di verità).
 */
class AvailabilityController extends ApiController
{
    public function __construct(private SlotAvailabilityService $slots)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'service_id' => ['required', 'integer'],
            'date'       => ['required', 'date_format:Y-m-d'],
        ]);

        $doctor  = $request->user()->doctor;
        $service = $doctor->medicalServices()->find($data['service_id']);

        if (! $service) {
            return response()->json(['message' => 'Prestazione non trovata.'], 404);
        }

        $date  = Carbon::createFromFormat('Y-m-d', $data['date'])->startOfDay();
        $slots = $this->slots->availableSlots($doctor, $service, $date);

        return response()->json([
            'date'    => $data['date'],
            'service' => $this->serviceData($service),
            'slots'   => $slots,
        ]);
    }
}
