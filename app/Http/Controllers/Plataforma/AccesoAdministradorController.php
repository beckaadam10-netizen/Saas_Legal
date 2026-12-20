<?php

namespace App\Http\Controllers\Plataforma;

use App\Http\Controllers\Controller;
use App\Models\Bitacora;
use App\Models\Estudio;
use App\Models\RegistroPlataforma;
use App\Models\User;
use App\Support\EstudioActual;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

// Para el administrador de un estudio que no puede entrar: el superadmin le manda un enlace de
// un solo uso y elige su contraseña. El superadmin nunca la conoce.
class AccesoAdministradorController extends Controller
{
    public function crear(Estudio $registro, User $usuario): RedirectResponse
    {
        abort_unless($registro->administradores()->contains($usuario), 404);

        if (! $registro->activo) {
            return back()->with('error', 'El estudio está desactivado: activalo primero.');
        }

        $token = $usuario->generarEnlaceDeAcceso(now()->addHours(User::HORAS_ENLACE_ADMINISTRADOR));

        RegistroPlataforma::anotar("Creó un enlace de acceso para {$usuario->name} ({$usuario->email})", $registro);
        // También queda a la vista del propio estudio.
        EstudioActual::ejecutar($registro, fn () => Bitacora::create([
            'accion'      => 'actualizado',
            'modelo'      => 'User',
            'modelo_id'   => $usuario->id,
            'descripcion' => "Soporte de la plataforma creó un enlace de acceso para {$usuario->name}",
        ]));

        return redirect()->route('plataforma.estudios.edit', $registro)
            ->with('success', 'Enlace creado. Vence en ' . User::HORAS_ENLACE_ADMINISTRADOR . ' horas y se usa una sola vez.')
            ->with('enlace_admin', ['usuario' => $usuario->id, 'url' => route('acceso-personal', ['token' => $token])]);
    }

    // ── Lado del administrador ───────────────────────────────────
    public function elegir(string $token): View
    {
        return view('auth.elegir-contrasena', [
            'usuario' => User::personalPorEnlaceDeAcceso($token),
            'accion'  => route('acceso-personal', ['token' => $token]),
            'login'   => route('login'),
            'ayuda'   => 'Elegí una contraseña nueva. Vas a entrar con tu email y esta contraseña.',
        ]);
    }

    public function guardar(Request $request, string $token): RedirectResponse
    {
        $usuario = User::personalPorEnlaceDeAcceso($token);

        if (! $usuario) {
            return redirect()->route('acceso-personal', ['token' => $token]);
        }

        $request->validate(['password' => ['required', 'confirmed', Password::defaults()]]);
        $usuario->elegirContrasena($request->password);

        return redirect()->route('login')->with('status', 'Listo: ya podés entrar con tu email y tu nueva contraseña.');
    }
}
