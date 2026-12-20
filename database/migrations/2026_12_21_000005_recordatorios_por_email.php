<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('estudios', function (Blueprint $table) {
            $table->boolean('recordatorios_email')->default(true)->after('activo');
        });
    }

    public function down(): void
    {
        Schema::table('estudios', fn (Blueprint $table) => $table->dropColumn('recordatorios_email'));
    }
};
