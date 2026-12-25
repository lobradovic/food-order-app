<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureIsFirmaAdmin
{
    /**
     * Pušta samo admina firme koju je glavni admin odobrio.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->role?->naziv_role !== 'Firma admin' || ! $user->firma) {
            abort(403, 'Nemate dozvolu za pristup ovoj stranici.');
        }

        if (! $user->firma->jeOdobrena()) {
            abort(403, 'Firma mora biti odobrena da biste upravljali zaposlenima.');
        }

        return $next($request);
    }
}
