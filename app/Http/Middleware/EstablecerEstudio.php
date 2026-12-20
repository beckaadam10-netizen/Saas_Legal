<?php

namespace App\Http\Middleware;

use App\Models\Estudio;
use App\Support\EstudioActual;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

// Fija el estudio del usuario logueado. Corre en todas las rutas web y antes de resolver
// los modelos de la URL (ver bootstrap/app.php): /clientes/5 de otro estudio da 404.
class EstablecerEstudio
{
    public function handle(Request $request, Closure $next): Response
    {
        EstudioActual::establecer(null);

        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        if ($user->es_superadmin) {
            // Con la contraseña sola no alcanza: hasta completar el segundo paso no puede ver
            // ni cambiar nada (tampoco su contraseña). Vale para las sesiones recordadas.
            $falta = $user->tieneDosPasos() && $request->session()->get('dos_pasos_ok') !== $user->id;

            return $falta && ! $request->routeIs('dos-pasos', 'dos-pasos.completar', 'logout')
                ? redirect()->route('dos-pasos')
                : $next($request);
        }

        if (! $user->estudio?->habilitado()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            Estudio::ofrecerPagoEnLogin($user);

            return redirect()->route('login')->withErrors([
                'email' => 'La cuenta de tu estudio está suspendida. Si sos quien la administra, comunicate con Metaline Legal para reactivarla.',
            ]);
        }

        EstudioActual::establecer($user->estudio);

        return $next($request);
    }
}
