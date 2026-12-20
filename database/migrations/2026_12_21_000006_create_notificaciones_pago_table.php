<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notificaciones_pago', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estudio_id')->constrained('estudios')->restrictOnDelete();
            $table->foreignId('pago_id')->nullable()->constrained('pagos_estudio')->nullOnDelete();
            $table->string('estado', 20)->default('pendiente')->index()->comment('pendiente | confirmada | rechazada');
            $table->string('comprobante')->nullable()->comment('Ruta en el disco privado');
            $table->timestamp('atendida_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notificaciones_pago');
    }
};
