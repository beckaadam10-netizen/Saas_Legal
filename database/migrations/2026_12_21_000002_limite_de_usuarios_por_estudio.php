<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('estudios', function (Blueprint $table) {
            $table->unsignedInteger('max_usuarios')->nullable()->after('telefono')->comment('Usuarios activos del personal; null = sin límite');
        });
    }

    public function down(): void
    {
        Schema::table('estudios', fn (Blueprint $table) => $table->dropColumn('max_usuarios'));
    }
};
