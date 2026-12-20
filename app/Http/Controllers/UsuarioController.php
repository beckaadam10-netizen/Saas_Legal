<?php

namespace App\Http\Controllers;

use App\Models\Estudio;
use App\Models\Rol;
use App\Models\User;
use App\Support\EstudioActual;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UsuarioController extends Controller
{
    public function create(): View
    {
        $roles = Rol::activos()->orderBy('nombre')->get();

        return view('administracion.usuarios.create', compact('roles'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'     => 'required|string|max:150',
            'email'    => 'required|email|max:150|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'role_id'  => 'nullable|exists:roles,id',
            'activo'   => 'boolean',
        ]);

        $data['password'] = Hash::make($data['password']);
        $data['activo']   = $request->boolean('activo');

        DB::transaction(function () use ($data) {
            if ($data['activo']) {
                $this->exigirCupo();
            }

            User::create($data);
        });

        return redirect()
            ->route('administracion.index', ['abrir' => 'usuarios'])
            ->with('success', 'Usuario creado correctamente.');
    }

    public function edit(User $usuario): View
    {
        $roles = Rol::activos()->orderBy('nombre')->get();

        return view('administracion.usuarios.edit', ['usuario' => $usuario, 'roles' => $roles]);
    }

    public function update(Request $request, User $usuario): RedirectResponse
    {
        $data = $request->validate([
            'name'     => 'required|string|max:150',
            'email'    => 'required|email|max:150|unique:users,email,' . $usuario->id,
            'password' => 'nullable|string|min:8|confirmed',
            'role_id'  => 'nullable|exists:roles,id',
            'activo'   => 'boolean',
        ]);

        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $data['activo'] = $request->boolean('activo');

        if ($usuario->id === auth()->id() && ! $data['activo']) {
            return back()->withInput()->with('error', 'No podés desactivar tu propio usuario.');
        }

        DB::transaction(function () use ($usuario, $data) {
            if ($data['activo'] && ! $usuario->activo && ! $usuario->esCliente()) {
                $this->exigirCupo();
            }

            $usuario->update($data);
        });

        return redirect()
            ->route('administracion.index', ['abrir' => 'usuarios'])
            ->with('success', 'Usuario actualizado correctamente.');
    }

    // Límite de usuarios que la plataforma le fijó al estudio. Bloquea la fila del estudio para
    // que dos altas simultáneas no lo superen.
    private function exigirCupo(): void
    {
        $estudio = Estudio::whereKey(EstudioActual::id())->lockForUpdate()->first();

        if (! $estudio->tieneCupo()) {
            throw ValidationException::withMessages([
                'activo' => "Tu estudio llegó al límite de {$estudio->max_usuarios} usuario(s) activo(s). Desactivá alguno o pedí ampliar tu plan.",
            ]);
        }
    }

    public function destroy(User $usuario): RedirectResponse
    {
        if ($usuario->id === auth()->id()) {
            return back()->with('error', 'No podés eliminar tu propio usuario.');
        }

        $usuario->delete();

        return redirect()
            ->route('administracion.index', ['abrir' => 'usuarios'])
            ->with('success', 'Usuario eliminado correctamente.');
    }
}
