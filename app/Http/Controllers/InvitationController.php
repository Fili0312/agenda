<?php

namespace App\Http\Controllers;

use App\Services\InvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Accettazione di un invito (link monouso): l'invitato imposta la password e
 * attiva il proprio account, poi viene autenticato.
 */
class InvitationController extends Controller
{
    public function __construct(private InvitationService $invitations)
    {
    }

    /**
     * Landing dell'invito paziente: pagina informativa che rimanda all'app
     * (deep link). L'attivazione vera avviene nell'app tramite l'API.
     */
    public function showAppInvite(string $token): View
    {
        $invitation = $this->invitations->findPending($token);

        if (! $invitation || $invitation->role !== 'patient') {
            return view('invitations.invalid');
        }

        return view('invitations.app', [
            'token'      => $token,
            'doctorName' => $invitation->inviter?->name,
            'firstName'  => $invitation->patient?->first_name,
        ]);
    }

    /** Mostra il form "imposta password" se il token è valido. */
    public function show(string $token): View
    {
        $invitation = $this->invitations->findPending($token);

        if (! $invitation) {
            return view('invitations.invalid');
        }

        return view('invitations.accept', [
            'token' => $token,
            'email' => $invitation->email,
            'name'  => $invitation->name,
        ]);
    }

    /** Completa la registrazione impostando la password. */
    public function accept(Request $request, string $token): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'confirmed', Password::defaults()],
        ], [
            'password.confirmed' => 'La conferma password non coincide.',
        ]);

        try {
            $user = $this->invitations->accept($token, $request->input('password'));
        } catch (\RuntimeException) {
            return redirect()->route('invitation.accept', ['token' => $token]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('agenda.index');
    }
}
