<?php

namespace App\Http\Middleware;

use App\Models\Estudio;
use App\Support\EstudioActual;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Páginas públicas de un estudio (/estudio/{estudio}/...): acá el estudio sale de la URL, porque
// quien entra es un cliente que todavía no inició sesión.
class PortalEstudio
{
    public function handle(Request $request, Closure $next): Response
    {
        $estudio = Estudio::where('slug', $request->route('estudio'))->where('activo', true)->first();

        abort_if(! $estudio, 404);

        EstudioActual::establecer($estudio);
        $request->route()->forgetParameter('estudio');

        return $next($request);
    }
}
