<?php

namespace App\Http\Controllers;

use App\Models\MedicalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Gestione delle prestazioni (nome, durata, colore).
 */
class MedicalServiceController extends Controller
{
    public function index(): View
    {
        $services = MedicalService::orderBy('name')->get();

        return view('services.index', compact('services'));
    }

    public function store(Request $request): RedirectResponse
    {
        MedicalService::create($this->validateData($request));

        return redirect()->route('services.index')->with('success', 'Prestazione creata.');
    }

    public function update(Request $request, MedicalService $service): RedirectResponse
    {
        $service->update($this->validateData($request));

        return redirect()->route('services.index')->with('success', 'Prestazione aggiornata.');
    }

    public function destroy(MedicalService $service): RedirectResponse
    {
        // Evita di lasciare appuntamenti orfani.
        if ($service->appointments()->exists()) {
            return redirect()->route('services.index')
                ->with('error', 'Impossibile eliminare: esistono appuntamenti con questa prestazione.');
        }

        $service->delete();

        return redirect()->route('services.index')->with('success', 'Prestazione eliminata.');
    }

    private function validateData(Request $request): array
    {
        return $request->validate([
            'name'             => ['required', 'string', 'max:120'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:480'],
            'color'            => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ], [
            'color.regex' => 'Il colore deve essere in formato esadecimale (es. #2f6df6).',
        ]);
    }
}
