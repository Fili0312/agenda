<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Area medico: gli amministratori non hanno dati di agenda propri, quindi se
 * un admin apre una pagina dell'area medico viene rimandato al suo pannello.
 * (Si applica dopo "auth", quando l'utente è già autenticato.)
 */
class EnsureDoctor
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && Auth::user()->isAdmin()) {
            return redirect()->route('admin.doctors.index');
        }

        return $next($request);
    }
}
