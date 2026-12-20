<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Cómo les paga cada estudio a la plataforma. Una sola fila.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('datos_cobro', function (Blueprint $table) {
            $table->id();
            $table->string('qr')->nullable()->comment('Ruta en el disco privado');
            $table->text('instrucciones')->nullable();
            $table->string('whatsapp', 30)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('datos_cobro');
    }
};
