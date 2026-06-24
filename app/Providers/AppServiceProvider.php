<?php

namespace App\Providers;

use App\Models\Appointment;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Policy password condivisa (registrazione, reset, ecc.): lunghezza minima,
        // maiuscole+minuscole, numeri e controllo password compromesse (HaveIBeenPwned).
        Password::defaults(fn () => Password::min(8)
            ->mixedCase()
            ->numbers()
            ->uncompromised());

        // Email di reset password in italiano e brandizzata.
        ResetPassword::toMailUsing(function (object $notifiable, string $token) {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));

            return (new MailMessage)
                ->subject('Reimposta la tua password — ' . config('app.name'))
                ->greeting('Ciao,')
                ->line('Hai richiesto il reset della password del tuo account.')
                ->action('Reimposta password', $url)
                ->line('Il link scade tra ' . config('auth.passwords.users.expire') . ' minuti ed è utilizzabile una sola volta.')
                ->line('Se non hai richiesto tu il reset, ignora questa email: nessuna modifica verrà apportata.')
                ->salutation('— ' . config('app.name'));
        });

        // Badge "Richieste" nella topbar dell'agenda: numero di richieste paziente
        // in attesa di conferma per il medico loggato (scoped dal global scope).
        View::composer('agenda.partials.topbar', function ($view) {
            $count = 0;
            if (Auth::check() && Auth::user()->isDoctor()) {
                $count = Appointment::where('status', 'pending')->where('source', 'patient')->count();
            }
            $view->with('pendingRequestsCount', $count);
        });
    }
}
