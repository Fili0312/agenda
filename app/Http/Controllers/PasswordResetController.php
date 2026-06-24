<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\PasswordChanged;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Recupero password (best-practice):
 *  - link tokenizzato monouso a scadenza (60 min, vedi config/auth.php);
 *  - risposta sempre generica per non rivelare se l'email è registrata
 *    (anti-enumerazione);
 *  - policy password forte condivisa (App\Providers\AppServiceProvider);
 *  - notifica all'utente quando la password viene cambiata.
 *
 * Il rate limiting è applicato sulle rotte (throttle).
 */
class PasswordResetController extends Controller
{
    /** Messaggio neutro mostrato sempre, a prescindere dall'esito reale. */
    private const GENERIC_STATUS = 'Se l\'indirizzo è registrato, riceverai un\'email con le istruzioni per reimpostare la password.';

    public function showLinkRequestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLinkEmail(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        // Inviamo il link se l'utente esiste, ma rispondiamo sempre uguale.
        Password::sendResetLink($request->only('email'));

        return back()->with('status', self::GENERIC_STATUS);
    }

    public function showResetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'token'    => ['required'],
            'email'    => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ], [
            'password.confirmed' => 'La conferma password non coincide.',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password'       => Hash::make($password),
                    'remember_token' => Str::random(60), // invalida i "ricordami" attivi
                ])->save();

                event(new PasswordReset($user));
                $user->notify(new PasswordChanged());
            },
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('status', 'Password aggiornata. Ora puoi accedere.');
        }

        // Token scaduto/non valido o email errata: messaggio generico sull'email.
        throw ValidationException::withMessages([
            'email' => 'Il link di reset non è valido o è scaduto. Richiedine uno nuovo.',
        ]);
    }
}
