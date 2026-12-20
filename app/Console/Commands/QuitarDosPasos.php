<?php

namespace App\Console\Commands;

use App\Models\RegistroPlataforma;
use App\Models\User;
use Illuminate\Console\Command;

// Salida de emergencia: perdió el teléfono y también los códigos de recuperación. Exige acceso
// al servidor, así que no debilita la protección desde la web.
class QuitarDosPasos extends Command
{
    protected $signature = 'plataforma:quitar-dos-pasos {email}';

    protected $description = 'Desactiva la verificación en dos pasos de un superadmin que se quedó sin acceso';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->where('es_superadmin', true)->first();

        if (! $user?->tieneDosPasos()) {
            $this->error('No hay un superadmin con ese email que tenga la verificación activada.');

            return self::FAILURE;
        }

        $user->quitarDosPasos();
        RegistroPlataforma::anotar('Se quitó la verificación en dos pasos desde la consola', usuario: $user);
        $this->info("Listo. {$user->email} entra solo con su contraseña: conviene activarla de nuevo.");

        return self::SUCCESS;
    }
}
