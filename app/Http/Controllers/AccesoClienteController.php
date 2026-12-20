<?php

namespace App\Http\Controllers;

use App\Models\Bitacora;
use App\Models\Cliente;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

// Acceso de los clientes: el estudio les manda un enlace de un solo uso y ellos eligen su
// contraseña. El estudio nunca la conoce. Sirve igual para el que se la olvidó.
class AccesoClienteController extends Controller
{
    // ── Lado del estudio (ficha del cliente) ─────────────────────
    public function invitar(Cliente $cliente): RedirectResponse
    {
        if (! $cliente->activo) {
            return back()->with('error', 'El cliente está inactivo: no puede entrar.');
        }

        $token = User::paraCliente($cliente)->generarEnlaceDeAcceso();
        $this->registrar($cliente, "Generó un enlace de acceso para {$cliente->nombre_completo}");

        return redirect()->route('clientes.show', $cliente)
            ->with('success', 'Enlace de acceso creado. Mandáselo solo al cliente: vence en ' . User::DIAS_ENLACE_ACCESO . ' días y se usa una sola vez.')
            ->with('enlace_acceso', route('portal.acceso', ['token' => $token]));
    }

    public function cambiarCodigo(Cliente $cliente): RedirectResponse
    {
        $cliente->codigo_consulta = Cliente::generarCodigoConsulta();
        $cliente->save();
        $this->registrar($cliente, "Cambió el código de consulta de {$cliente->nombre_completo}");

        return redirect()->route('clientes.show', $cliente)
            ->with('success', 'Código de consulta cambiado. Los enlaces de consulta que ya se enviaron dejaron de funcionar.');
    }

    // ── Lado del cliente (/estudio/{estudio}/acceso/{token}) ───────────
    public function elegir(string $token): View
    {
        return view('auth.elegir-contrasena', ['token' => $token, 'usuario' => User::porEnlaceDeAcceso($token)]);
    }

    public function guardar(Request $request, string $token): RedirectResponse
    {
        $usuario = User::porEnlaceDeAcceso($token);

        if (! $usuario) {
            return redirect()->route('portal.acceso', ['token' => $token]);
        }

        $dni = $usuario->cliente->dni;
        $request->validate([
            'password' => ['required', 'confirmed', Password::defaults(), function ($atributo, $valor, $fallar) use ($dni) {
                if (str_contains($valor, $dni)) {
                    $fallar('La contraseña no puede contener tu C.I/NIT.');
                }
            }],
        ]);

        // Al cambiar la contraseña, el modelo anula el enlace y marca el acceso como activado.
        $usuario->password = $request->password;
        $usuario->remember_token = Str::random(60);
        $usuario->save();

        // Por si alguien más había entrado con la contraseña anterior.
        DB::table('sessions')->where('user_id', $usuario->id)->delete();

        return redirect()->route('portal.login')->with('status', 'Listo: ya podés entrar con tu C.I/NIT y tu nueva contraseña.');
    }

    private function registrar(Cliente $cliente, string $descripcion): void
    {
        Bitacora::create([
            'usuario_id'  => auth()->id(),
            'accion'      => 'actualizado',
            'modelo'      => 'Cliente',
            'modelo_id'   => $cliente->id,
            'descripcion' => $descripcion,
            'ip'          => request()->ip(),
        ]);
    }
}
