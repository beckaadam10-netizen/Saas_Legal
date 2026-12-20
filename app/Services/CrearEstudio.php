<?php

namespace App\Services;

use App\Models\Estudio;
use App\Models\Permiso;
use App\Models\Rol;
use App\Models\User;
use App\Support\EstudioActual;
use Illuminate\Support\Facades\DB;

// Alta de un estudio: lo deja listo para usar, con sus roles, sus catálogos y su primer
// usuario administrador.
class CrearEstudio
{
    /**
     * @param array{nombre: string, slug: string, email?: ?string, telefono?: ?string} $datos
     * @param array{name: string, email: string, password: string} $admin
     */
    public function crear(array $datos, array $admin): Estudio
    {
        return DB::transaction(function () use ($datos, $admin) {
            $estudio = Estudio::create($datos + ['activo' => true]);

            EstudioActual::ejecutar($estudio, function () use ($admin) {
                $this->crearRoles();

                foreach (config('plantilla_estudio.catalogos') as $modelo => $filas) {
                    foreach ($filas as $fila) {
                        $modelo::create($fila + ['activo' => true]);
                    }
                }

                $usuario = new User([
                    'name'     => $admin['name'],
                    'email'    => $admin['email'],
                    'password' => $admin['password'],
                    'role_id'  => Rol::where('nombre', 'Administrador')->value('id'),
                    'activo'   => true,
                ]);
                $usuario->email_verified_at = now();
                $usuario->save();
            });

            return $estudio;
        });
    }

    private function crearRoles(): void
    {
        $permisos = Permiso::pluck('id', 'nombre');

        foreach (config('plantilla_estudio.roles') as $datos) {
            $rol = Rol::create([
                'nombre'      => $datos['nombre'],
                'descripcion' => $datos['descripcion'],
                'activo'      => true,
            ]);

            $rol->permisos()->sync(
                $datos['permisos'] === '*' ? $permisos->values() : $permisos->only($datos['permisos'])->values()
            );
        }
    }
}
