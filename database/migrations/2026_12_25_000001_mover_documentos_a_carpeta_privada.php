<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

// Los documentos estaban en storage/app/public, la carpeta que Laravel publica en /storage
// si alguien crea el enlace (php artisan storage:link). Pasan a storage/app/documentos, que
// no tiene dirección web. Las rutas guardadas en la base no cambian.
return new class extends Migration
{
    public function up(): void
    {
        $this->mover('public', 'documentos');
    }

    public function down(): void
    {
        $this->mover('documentos', 'public');
    }

    private function mover(string $desde, string $hacia): void
    {
        $origen  = Storage::disk($desde);
        $destino = Storage::disk($hacia);

        $rutas = DB::table('documentos')->pluck('archivo')
            ->concat(DB::table('seguimientos')->whereNotNull('archivo_adjunto')->pluck('archivo_adjunto'))
            ->filter()->unique();

        foreach ($rutas as $ruta) {
            if (! $origen->exists($ruta) || $destino->exists($ruta)) {
                continue;
            }

            File::ensureDirectoryExists(dirname($destino->path($ruta)));
            // Copiar y verificar antes de borrar: si algo falla, el original sigue en su lugar.
            if (! File::copy($origen->path($ruta), $destino->path($ruta)) || filesize($origen->path($ruta)) !== filesize($destino->path($ruta))) {
                throw new RuntimeException("No se pudo copiar {$ruta}.");
            }
            $origen->delete($ruta);
        }
    }
};
