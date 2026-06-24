<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\InvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Gestione dei medici da parte dell'amministratore: elenco, invito,
 * sospensione/riattivazione, re-invio invito, eliminazione.
 */
class DoctorController extends Controller
{
    public function __construct(private InvitationService $invitations)
    {
    }

    public function index(): View
    {
        $doctors = User::where('role', User::ROLE_DOCTOR)
            ->with('invitations')
            ->orderByDesc('id')
            ->get();

        return view('admin.doctors.index', [
            'doctors'  => $doctors,
            'pending'  => $doctors->filter(fn (User $d) => $d->doctorStatus() === 'in_attesa')->count(),
            'active'   => $doctors->filter(fn (User $d) => $d->doctorStatus() === 'attivo')->count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'  => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
        ], [
            'email.unique' => 'Esiste già un account con questa email.',
        ]);

        $this->invitations->inviteDoctor($data['email'], $data['name'], Auth::user());

        return back()->with('success', "Invito inviato a {$data['email']}.");
    }

    public function resendInvite(User $user): RedirectResponse
    {
        $this->assertDoctor($user);
        $this->invitations->resendDoctorInvitation($user, Auth::user());

        return back()->with('success', "Invito reinviato a {$user->email}.");
    }

    public function suspend(User $user): RedirectResponse
    {
        $this->assertDoctor($user);
        $user->update(['is_active' => false]);

        return back()->with('success', "{$user->name} è stato sospeso.");
    }

    public function activate(User $user): RedirectResponse
    {
        $this->assertDoctor($user);
        $user->update(['is_active' => true]);

        return back()->with('success', "{$user->name} è stato riattivato.");
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->assertDoctor($user);
        $user->delete(); // cascade: pazienti, appuntamenti, inviti, ecc.

        return back()->with('success', 'Medico eliminato.');
    }

    /** Evita che l'admin agisca per errore su account non-medici. */
    private function assertDoctor(User $user): void
    {
        abort_unless($user->isDoctor(), 404);
    }
}
