<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protegge l'area amministrativa: passa solo se l'utente è autenticato ed è
 * un amministratore di piattaforma. Gli altri vengono rimandati al login admin.
 *
 * Opzionalmente applica una allowlist di IP (config admin.ip_allowlist).
 */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $allowlist = config('admin.ip_allowlist', []);
        if (! empty($allowlist) && ! in_array($request->ip(), $allowlist, true)) {
            abort(404);
        }

        if (! Auth::check() || ! Auth::user()->isAdmin()) {
            return redirect()->route('admin.login');
        }

        return $next($request);
    }
}
