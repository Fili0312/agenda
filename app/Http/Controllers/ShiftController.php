<?php

namespace App\Http\Controllers;

use App\Models\AgendaException;
use App\Models\Shift;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Gestione degli orari di lavoro: turni settimanali ricorrenti.
 * Le eccezioni per singola data sono gestite da AgendaExceptionController,
 * ma vengono mostrate nella stessa pagina.
 */
class ShiftController extends Controller
{
    public function index(): View
    {
        // Turni raggruppati per giorno della settimana (1=Lun ... 7=Dom).
        $shiftsByDay = Shift::orderBy('start_time')
            ->get()
            ->groupBy('day_of_week');

        // Eccezioni da oggi in avanti.
        $exceptions = AgendaException::whereDate('date', '>=', Carbon::today())
            ->orderBy('date')
            ->get();

        return view('shifts.index', compact('shiftsByDay', 'exceptions'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'day_of_week' => ['required', 'integer', 'between:1,7'],
            'start_time'  => ['required', 'date_format:H:i'],
            'end_time'    => ['required', 'date_format:H:i', 'after:start_time'],
        ], [
            'end_time.after' => "L'ora di fine deve essere successiva all'ora di inizio.",
        ]);

        Shift::updateOrCreate(
            ['day_of_week' => $data['day_of_week'], 'start_time' => $data['start_time']],
            ['end_time' => $data['end_time']],
        );

        return redirect()->route('shifts.index')->with('success', 'Fascia oraria aggiunta.');
    }

    public function destroy(Shift $shift): RedirectResponse
    {
        $shift->delete();

        return redirect()->route('shifts.index')->with('success', 'Fascia oraria rimossa.');
    }
}
