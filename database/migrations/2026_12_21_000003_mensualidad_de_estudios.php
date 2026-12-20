<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('estudios', function (Blueprint $table) {
            $table->decimal('mensualidad', 10, 2)->nullable()->after('max_usuarios')->comment('Bs por mes');
            $table->date('vence_el')->nullable()->after('mensualidad')->comment('null = no vence nunca');
            $table->unsignedTinyInteger('dia_vencimiento')->nullable()->after('vence_el')->comment('Día original: un vencimiento del 31 vuelve al 31 después de un mes corto');
        });

        Schema::create('pagos_estudio', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estudio_id')->constrained('estudios')->restrictOnDelete();
            $table->foreignId('registrado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->date('fecha');
            $table->unsignedTinyInteger('meses');
            $table->decimal('monto', 10, 2);
            $table->string('metodo', 20);
            $table->string('nota', 255)->nullable();
            // Para poder anular el último pago y volver a como estaba.
            $table->date('vencimiento_anterior')->nullable();
            $table->unsignedTinyInteger('dia_anterior')->nullable();
            $table->date('vencimiento_nuevo');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagos_estudio');
        Schema::table('estudios', fn (Blueprint $table) => $table->dropColumn(['mensualidad', 'vence_el', 'dia_vencimiento']));
    }
};
