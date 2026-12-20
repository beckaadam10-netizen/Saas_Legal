<?php

namespace App\Console\Commands;

use App\Models\RegistroPlataforma;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

// El superadmin es el dueño de la plataforma: da de alta estudios y baja respaldos, pero no
// pertenece a ninguno. Solo se puede crear desde la consola.
class CrearSuperadmin extends Command
{
    protected $signature = 'plataforma:crear-superadmin';

    protected $description = 'Crea un usuario superadmin para administrar los estudios de la plataforma';

    public function handle(): int
    {
        $datos = [
            'name'     => $this->ask('Nombre'),
            'email'    => $this->ask('Email'),
            'password' => $this->secret('Contraseña (mínimo 8 caracteres; no se muestra al escribir)'),
        ];

        $validador = Validator::make($datos, [
            'name'     => 'required|string|max:150',
            'email'    => 'required|email|max:150|unique:users,email',
            'password' => 'required|string|min:8',
        ]);

        if ($validador->fails()) {
            foreach ($validador->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = new User($datos + ['activo' => true]);
        $user->es_superadmin = true;
        $user->email_verified_at = now();
        $user->save();

        RegistroPlataforma::anotar("Se creó el superadmin {$user->email} desde la consola", usuario: $user);
        $this->info("Superadmin {$user->email} creado. Ya puede iniciar sesión en " . route('login'));

        return self::SUCCESS;
    }
}
