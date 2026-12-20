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

        if (! $user || $user->es_superadmin) {
            return $next($request);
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
