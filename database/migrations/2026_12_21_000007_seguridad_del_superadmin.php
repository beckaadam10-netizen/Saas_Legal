<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('dos_pasos_secreto')->nullable()->comment('Cifrado');
            $table->text('dos_pasos_codigos')->nullable()->comment('Hashes de los códigos de recuperación');
            $table->timestamp('dos_pasos_activado_at')->nullable();
            $table->unsignedBigInteger('dos_pasos_ultimo')->nullable()->comment('Último intervalo usado: un código no sirve dos veces');
        });

        Schema::create('registros_plataforma', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('estudio_id')->nullable()->constrained('estudios')->nullOnDelete();
            $table->string('descripcion', 500);
            $table->json('cambios')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registros_plataforma');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['dos_pasos_secreto', 'dos_pasos_codigos', 'dos_pasos_activado_at', 'dos_pasos_ultimo']));
    }
};
