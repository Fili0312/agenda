<?php

namespace App\Http\Controllers;

use App\Models\AgendaException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Eccezioni dell'agenda per singola data (chiusure / orari speciali).
 */
class AgendaExceptionController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'date'    => ['required', 'date_format:Y-m-d'],
            'mode'    => ['required', 'in:closed,custom'],
            'note'    => ['nullable', 'string', 'max:120'],
            // Fino a due fasce orarie speciali (mattina / pomeriggio).
            'ranges'           => ['array'],
            'ranges.*.start'   => ['nullable', 'date_format:H:i'],
            'ranges.*.end'     => ['nullable', 'date_format:H:i', 'after:ranges.*.start'],
        ], [
            'ranges.*.end.after' => "L'ora di fine deve essere successiva all'inizio.",
        ]);

        $isClosed = $data['mode'] === 'closed';

        // Raccoglie solo le fasce con inizio e fine valorizzati.
        $ranges = [];
        if (! $isClosed) {
            foreach ($data['ranges'] ?? [] as $range) {
                if (! empty($range['start']) && ! empty($range['end'])) {
                    $ranges[] = [$range['start'], $range['end']];
                }
            }
        }

        AgendaException::updateOrCreate(
            ['date' => $data['date']],
            [
                'is_closed'     => $isClosed,
                'custom_ranges' => $ranges ?: null,
                'note'          => $data['note'] ?? null,
            ],
        );

        return redirect()->route('shifts.index')->with('success', 'Eccezione salvata.');
    }

    public function destroy(AgendaException $exception): RedirectResponse
    {
        $exception->delete();

        return redirect()->route('shifts.index')->with('success', 'Eccezione rimossa.');
    }
}
