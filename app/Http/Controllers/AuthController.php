<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Autenticazione dei medici (email + password).
 *
 * I medici non si registrano da soli: vengono invitati dall'amministratore
 * (vedi InvitationController) e impostano la password tramite link monouso.
 */
class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route($this->homeRouteFor(Auth::user()));
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'Credenziali non valide.',
            ]);
        }

        // Account sospeso dall'amministratore: niente accesso.
        if (! Auth::user()->is_active) {
            Auth::logout();
            throw ValidationException::withMessages([
                'email' => 'Account sospeso. Contatta l\'amministratore.',
            ]);
        }

        $request->session()->regenerate();

        // Un admin che entra dalla login pubblica va comunque al suo pannello.
        if (Auth::user()->isAdmin()) {
            return redirect()->route('admin.doctors.index');
        }

        return redirect()->intended(route('agenda.index'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /** Rotta "home" in base al ruolo. */
    private function homeRouteFor(\App\Models\User $user): string
    {
        return $user->isAdmin() ? 'admin.doctors.index' : 'agenda.index';
    }
}
