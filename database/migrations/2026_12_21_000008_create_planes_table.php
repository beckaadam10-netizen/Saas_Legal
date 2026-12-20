<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('planes', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 60)->unique();
            $table->string('descripcion', 255)->nullable();
            $table->decimal('mensualidad', 10, 2);
            $table->unsignedInteger('max_usuarios')->nullable()->comment('null = sin límite');
            $table->boolean('activo')->default(true)->comment('Se ofrece a estudios nuevos');
            $table->timestamps();
        });

        Schema::table('estudios', function (Blueprint $table) {
            $table->foreignId('plan_id')->nullable()->after('telefono')->constrained('planes')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('estudios', fn (Blueprint $table) => $table->dropConstrainedForeignId('plan_id'));
        Schema::dropIfExists('planes');
    }
};
