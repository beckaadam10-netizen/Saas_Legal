<?php

use App\Models\Cliente;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

// Los clientes entraban con su DNI como contraseña y la consulta pública pedía solo nombre y
// DNI. Ahora cada uno elige su contraseña (con un enlace que le manda el estudio) y la
// consulta pública usa un código privado.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->string('codigo_consulta', 12)->nullable()->unique()->after('dni');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('acceso_token', 64)->nullable()->unique()->comment('SHA-256 del enlace para elegir contraseña');
            $table->timestamp('acceso_vence_at')->nullable();
            $table->timestamp('acceso_activado_at')->nullable();
        });

        foreach (DB::table('clientes')->pluck('id') as $id) {
            DB::table('clientes')->where('id', $id)->update(['codigo_consulta' => Cliente::generarCodigoConsulta()]);
        }

        Schema::table('clientes', function (Blueprint $table) {
            $table->string('codigo_consulta', 12)->nullable(false)->change();
        });

        $usuarios = DB::table('users')
            ->join('clientes', 'clientes.id', '=', 'users.cliente_id')
            ->select('users.id', 'users.password', 'clientes.dni')
            ->get();

        foreach ($usuarios as $usuario) {
            // Quien ya había elegido una contraseña propia la conserva.
            if (! Hash::check($usuario->dni, $usuario->password)) {
                DB::table('users')->where('id', $usuario->id)->update(['acceso_activado_at' => now()]);
                continue;
            }

            DB::table('users')->where('id', $usuario->id)->update([
                'password'       => Hash::make(Str::random(40)),
                'remember_token' => null,
            ]);
            DB::table('sessions')->where('user_id', $usuario->id)->delete();
        }
    }

    // No devuelve las contraseñas anteriores: eran el DNI de cada cliente.
    public function down(): void
    {
        Schema::table('clientes', fn (Blueprint $table) => $table->dropColumn('codigo_consulta'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['acceso_token', 'acceso_vence_at', 'acceso_activado_at']));
    }
};
