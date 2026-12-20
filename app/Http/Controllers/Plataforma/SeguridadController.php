<?php

namespace App\Http\Controllers\Plataforma;

use App\Http\Controllers\Controller;
use App\Models\RegistroPlataforma;
use App\Support\CodigoTemporal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use TCPDF2DBarcode;

class SeguridadController extends Controller
{
    private const INTENTOS = 5;

    public function index(Request $request): View
    {
        $user    = $request->user();
        $secreto = null;
        $qr      = null;

        if (! $user->tieneDosPasos()) {
            // Queda en la sesión hasta que confirme con un código que lo cargó bien.
            $secreto = $request->session()->get('dos_pasos_nuevo') ?? CodigoTemporal::nuevoSecreto();
            $request->session()->put('dos_pasos_nuevo', $secreto);

            $svg = (new TCPDF2DBarcode(CodigoTemporal::enlace($secreto, $user->email), 'QRCODE,M'))->getBarcodeSVGcode(5, 5, 'black');
            // Sin suavizado: si no, quedan líneas claras entre los cuadritos.
            $qr  = 'data:image/svg+xml;base64,' . base64_encode(str_replace('<svg ', '<svg shape-rendering="crispEdges" ', $svg));
        }

        return view('plataforma.seguridad', compact('user', 'secreto', 'qr'));
    }

    public function activar(Request $request): RedirectResponse
    {
        $request->validate(['clave' => 'required|current_password', 'codigo' => 'required|string|max:10'], ['clave.current_password' => 'La contraseña no es correcta.']);

        $secreto   = $request->session()->get('dos_pasos_nuevo');
        $intervalo = $secreto ? CodigoTemporal::verificar($secreto, $request->codigo) : null;

        if ($intervalo === null || $request->user()->tieneDosPasos()) {
            throw ValidationException::withMessages(['codigo' => 'El código no es correcto. Fijate que la hora del teléfono sea automática y probá con el siguiente.']);
        }

        $codigos = $request->user()->activarDosPasos($secreto, $intervalo);
        $request->session()->forget('dos_pasos_nuevo');
        $request->session()->put('dos_pasos_ok', $request->user()->id);
        RegistroPlataforma::anotar('Activó la verificación en dos pasos');

        return redirect()->route('plataforma.seguridad')->with('codigos', $codigos)->with('success', 'Verificación en dos pasos activada.');
    }

    public function desactivar(Request $request): RedirectResponse
    {
        $request->validate(['clave' => 'required|current_password', 'codigo' => 'required|string|max:20'], ['clave.current_password' => 'La contraseña no es correcta.']);
        $this->verificar($request);

        $request->user()->fresh()->quitarDosPasos();
        $request->session()->forget('dos_pasos_ok');
        RegistroPlataforma::anotar('Desactivó la verificación en dos pasos');

        return redirect()->route('plataforma.seguridad')->with('success', 'Verificación en dos pasos desactivada.');
    }

    // ── Segundo paso del login (ver EstablecerEstudio) ───────────
    public function desafio(Request $request): View|RedirectResponse
    {
        return $this->pendiente($request) ? view('auth.dos-pasos') : redirect()->route('plataforma.estudios.index');
    }

    public function completar(Request $request): RedirectResponse
    {
        if (! $this->pendiente($request)) {
            return redirect()->route('plataforma.estudios.index');
        }

        $request->validate(['codigo' => 'required|string|max:20']);
        $this->verificar($request);

        $request->session()->regenerate();
        $request->session()->put('dos_pasos_ok', $request->user()->id);
        RegistroPlataforma::anotar('Completó el segundo paso del inicio de sesión');

        return redirect()->route('plataforma.estudios.index');
    }

    private function pendiente(Request $request): bool
    {
        return $request->user()->es_superadmin && $request->user()->tieneDosPasos()
            && $request->session()->get('dos_pasos_ok') !== $request->user()->id;
    }

    private function verificar(Request $request): void
    {
        $clave = 'dos-pasos:' . $request->user()->id;

        if (RateLimiter::tooManyAttempts($clave, self::INTENTOS)) {
            throw ValidationException::withMessages(['codigo' => 'Demasiados intentos. Probá de nuevo en ' . ceil(RateLimiter::availableIn($clave) / 60) . ' minuto(s).']);
        }

        if (! $request->user()->verificarDosPasos($request->codigo)) {
            RateLimiter::hit($clave, 300);
            RegistroPlataforma::anotar('Código de verificación incorrecto');

            throw ValidationException::withMessages(['codigo' => 'El código no es correcto o ya fue usado.']);
        }

        RateLimiter::clear($clave);
    }
}
