<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

// Convierte el sistema en multi-estudio: cada registro pasa a pertenecer a un estudio.
// Si ya había datos, quedan todos en un primer estudio creado acá.
return new class extends Migration
{
    private const CATALOGOS = [
        'roles', 'tipos_audiencia', 'tipos_documento', 'tipos_actuacion', 'tipos_tramite',
        'tipos_gasto', 'instituciones_publicas', 'estados_expediente',
    ];

    private const DATOS = [
        'clientes', 'abogados', 'expedientes', 'expediente_partes', 'actualizaciones_expediente',
        'tramites', 'seguimientos', 'audiencias', 'documentos', 'gastos', 'cobros',
        'reportes_pasantes_generados',
    ];

    // Pueden no tener estudio: el superadmin y su propia actividad.
    private const OPCIONALES = ['users', 'bitacoras'];

    // Valores que eran únicos en todo el sistema y ahora lo son dentro de cada estudio.
    private function unicos(): array
    {
        return array_fill_keys(self::CATALOGOS, 'nombre')
            + ['clientes' => 'dni', 'expedientes' => 'numero', 'tramites' => 'codigo'];
    }

    public function up(): void
    {
        Schema::create('estudios', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 150);
            $table->string('slug', 60)->unique()->comment('Código del estudio en la URL: /estudio/{slug}');
            $table->string('email', 150)->nullable();
            $table->string('telefono', 50)->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('es_superadmin')->default(false);
        });

        $tablas = [...self::CATALOGOS, ...self::DATOS, ...self::OPCIONALES];

        foreach ($tablas as $tabla) {
            Schema::table($tabla, function (Blueprint $table) {
                $table->foreignId('estudio_id')->nullable()->after('id')->constrained('estudios')->restrictOnDelete();
            });
        }

        if (DB::table('users')->exists() || DB::table('clientes')->exists()) {
            $nombre    = config('app.name') ?: 'Estudio principal';
            $estudioId = DB::table('estudios')->insertGetId([
                'nombre'     => $nombre,
                'slug'       => Str::slug($nombre) ?: 'principal',
                'activo'     => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($tablas as $tabla) {
                DB::table($tabla)->update(['estudio_id' => $estudioId]);
            }
        } else {
            // Instalación nueva: los roles y catálogos que sembraron las migraciones
            // anteriores no son de nadie. Cada estudio recibe los suyos al crearse
            // (ver config/plantilla_estudio.php).
            foreach (self::CATALOGOS as $tabla) {
                DB::table($tabla)->delete();
            }
        }

        foreach ([...self::CATALOGOS, ...self::DATOS] as $tabla) {
            Schema::table($tabla, function (Blueprint $table) {
                $table->unsignedBigInteger('estudio_id')->nullable(false)->change();
            });
        }

        foreach ($this->unicos() as $tabla => $columna) {
            Schema::table($tabla, function (Blueprint $table) use ($columna) {
                $table->dropUnique([$columna]);
                $table->unique(['estudio_id', $columna]);
            });
        }
    }

    // Solo se puede volver atrás si los datos no chocan entre estudios (ej. un mismo DNI).
    public function down(): void
    {
        foreach ($this->unicos() as $tabla => $columna) {
            Schema::table($tabla, fn (Blueprint $table) => $table->unique([$columna]));
        }

        foreach ([...self::CATALOGOS, ...self::DATOS, ...self::OPCIONALES] as $tabla) {
            $columna = $this->unicos()[$tabla] ?? null;

            Schema::table($tabla, function (Blueprint $table) use ($columna) {
                $table->dropForeign(['estudio_id']);
                if ($columna) {
                    $table->dropUnique(['estudio_id', $columna]);
                }
                $table->dropColumn('estudio_id');
            });
        }

        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('es_superadmin'));
        Schema::dropIfExists('estudios');
    }
};
