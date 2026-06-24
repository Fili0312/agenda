<?php

namespace App\Http\Controllers;

use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Gestione degli ambulatori / luoghi in cui si erogano le prestazioni.
 */
class LocationController extends Controller
{
    public function index(): View
    {
        $locations = Location::withCount('appointments')->orderBy('name')->get();

        return view('locations.index', compact('locations'));
    }

    public function store(Request $request): RedirectResponse
    {
        Location::create($this->validateData($request));

        return redirect()->route('locations.index')->with('success', 'Ambulatorio creato.');
    }

    public function update(Request $request, Location $location): RedirectResponse
    {
        $location->update($this->validateData($request));

        return redirect()->route('locations.index')->with('success', 'Ambulatorio aggiornato.');
    }

    public function destroy(Location $location): RedirectResponse
    {
        // Evita appuntamenti orfani.
        if ($location->appointments()->exists()) {
            return redirect()->route('locations.index')
                ->with('error', 'Impossibile eliminare: esistono appuntamenti in questo ambulatorio.');
        }

        $location->delete();

        return redirect()->route('locations.index')->with('success', 'Ambulatorio eliminato.');
    }

    private function validateData(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);
    }
}
