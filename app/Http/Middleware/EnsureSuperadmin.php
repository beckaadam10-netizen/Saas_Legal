<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Solo el dueño de la plataforma: alta de estudios y respaldos de toda la base.
class EnsureSuperadmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless($user?->es_superadmin && $user->activo, 403, 'No tenés permiso para acceder a esta sección.');

        return $next($request);
    }
}
