<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordIsChanged
{
    /**
     * Korisnik sa privremenom šifrom mora prvo da postavi svoju.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->mora_promeniti_lozinku && ! $request->routeIs('lozinka.*', 'logout')) {
            return redirect()->route('lozinka.edit');
        }

        return $next($request);
    }
}
