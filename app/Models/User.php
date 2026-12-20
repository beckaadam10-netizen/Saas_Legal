<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAEstudio;
use App\Models\Scopes\EstudioScope;
use App\Support\CodigoTemporal;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PerteneceAEstudio;

    public const DIAS_ENLACE_ACCESO = 7;
    // El de un administrador abre todo un estudio: dura menos.
    public const HORAS_ENLACE_ADMINISTRADOR = 24;

    // Al cambiar la contraseña, por la vía que sea, el enlace de acceso pendiente deja de
    // servir. Si es un cliente, además queda marcado como activado.
    protected static function booted(): void
    {
        static::updating(function (User $user) {
            if ($user->isDirty('password')) {
                $user->acceso_token = null;
                $user->acceso_vence_at = null;

                if ($user->esCliente()) {
                    $user->acceso_activado_at = now();
                }
            }
        });
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role_id',
        'activo',
        'cliente_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'acceso_token',
        'dos_pasos_secreto',
        'dos_pasos_codigos',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'activo' => 'boolean',
            'es_superadmin' => 'boolean',
            'acceso_vence_at' => 'datetime',
            'acceso_activado_at' => 'datetime',
            'dos_pasos_secreto' => 'encrypted',
            'dos_pasos_codigos' => 'array',
            'dos_pasos_activado_at' => 'datetime',
        ];
    }

    // El login y la recuperación de contraseña buscan al usuario antes de saber de qué
    // estudio es; el resto del sistema siempre consulta con un estudio activo.
    public function ocultarSinEstudio(): bool
    {
        return false;
    }

    public function exigeEstudio(): bool
    {
        return ! $this->es_superadmin;
    }

    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class, 'role_id');
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    // Gastos que cargó este usuario.
    public function gastos(): HasMany
    {
        return $this->hasMany(Gasto::class, 'usuario_id');
    }

    // true cuando este usuario es el acceso de un cliente (no un usuario interno del estudio).
    public function esCliente(): bool
    {
        return ! is_null($this->cliente_id);
    }

    public function esAdmin(): bool
    {
        return $this->rol?->nombre === 'Administrador';
    }

    public function tienePermiso(string $permiso): bool
    {
        if (! $this->activo) {
            return false;
        }

        return $this->rol?->permisos->contains(fn (Permiso $p) => $p->nombre === $permiso && $p->activo) ?? false;
    }

    // Azúcar sintáctica para plantillas: $user->puede('clientes', 'crear')
    public function puede(string $modulo, string $accion = 'ver'): bool
    {
        return $this->tienePermiso("{$modulo}.{$accion}");
    }

    // Primer día que todavía puede entrar en un PDF nuevo del Reporte de Pasantes: el día
    // siguiente al "Hasta" más reciente de los PDFs que generó este usuario, o null si
    // todavía no generó ninguno. withTrashed(): un período eliminado igual ya se facturó.
    // Un PDF viejo pudo quedar con "Hasta" en el futuro (antes se podía elegir); para ese
    // se toma el día en que se generó, así no bloquea días que todavía no habían pasado.
    // Los gastos con fecha futura que ese PDF ya incluyó siguen excluidos igual, porque
    // queryGastosPasante() corta por cuándo se creó cada gasto.
    public function siguienteDesdeReporte(): ?Carbon
    {
        $ultimoHasta = ReportePasanteGenerado::withTrashed()
            ->where('usuario_id', $this->id)
            ->get(['hasta', 'created_at'])
            ->map(fn (ReportePasanteGenerado $r) => $r->hasta->copy()->min($r->created_at->copy()->startOfDay()))
            ->max();

        return $ultimoHasta ? $ultimoHasta->copy()->addDay()->startOfDay() : null;
    }

    // ── Verificación en dos pasos ────────────────────────────────
    public function tieneDosPasos(): bool
    {
        return $this->dos_pasos_activado_at !== null;
    }

    // Activa con un secreto ya comprobado y devuelve los códigos de recuperación, que solo se
    // pueden ver en ese momento.
    public function activarDosPasos(string $secreto, int $intervalo): array
    {
        $codigos = array_map(fn () => Str::lower(Str::random(5) . '-' . Str::random(5)), range(1, 8));

        $this->forceFill([
            'dos_pasos_secreto'     => $secreto,
            'dos_pasos_codigos'     => array_map(fn ($c) => hash('sha256', $c), $codigos),
            'dos_pasos_activado_at' => now(),
            'dos_pasos_ultimo'      => $intervalo,
        ])->save();

        return $codigos;
    }

    public function quitarDosPasos(): void
    {
        $this->forceFill(['dos_pasos_secreto' => null, 'dos_pasos_codigos' => null, 'dos_pasos_activado_at' => null, 'dos_pasos_ultimo' => null])->save();
    }

    // Acepta el código del teléfono o uno de recuperación. Ninguno sirve dos veces.
    public function verificarDosPasos(string $codigo): bool
    {
        return DB::transaction(function () use ($codigo) {
            $user      = static::whereKey($this->id)->lockForUpdate()->firstOrFail();
            $intervalo = CodigoTemporal::verificar($user->dos_pasos_secreto, $codigo, $user->dos_pasos_ultimo);

            if ($intervalo !== null) {
                $user->forceFill(['dos_pasos_ultimo' => $intervalo])->save();

                return true;
            }

            $hash = hash('sha256', Str::lower(trim($codigo)));
            if (! in_array($hash, $user->dos_pasos_codigos ?? [], true)) {
                return false;
            }

            $user->forceFill(['dos_pasos_codigos' => array_values(array_diff($user->dos_pasos_codigos, [$hash]))])->save();

            return true;
        });
    }

    // Crea un enlace de un solo uso para que el usuario elija su contraseña y devuelve su
    // token. En la base queda solo el hash. Uno nuevo anula el anterior.
    public function generarEnlaceDeAcceso(?CarbonInterface $vence = null): string
    {
        $token = Str::random(48);

        $this->acceso_token = hash('sha256', $token);
        $this->acceso_vence_at = $vence ?? now()->addDays(self::DIAS_ENLACE_ACCESO);
        $this->save();

        return $token;
    }

    public static function porEnlaceDeAcceso(string $token): ?self
    {
        return static::where('acceso_token', hash('sha256', $token))
            ->where('acceso_vence_at', '>', now())
            ->where('activo', true)
            ->whereHas('cliente', fn ($q) => $q->activos())
            ->first();
    }

    // Lo mismo, para el personal de un estudio (no usa la página pública del estudio).
    public static function personalPorEnlaceDeAcceso(string $token): ?self
    {
        $user = static::where('acceso_token', hash('sha256', $token))
            ->where('acceso_vence_at', '>', now())
            ->where('activo', true)
            ->where('es_superadmin', false)
            ->whereNull('cliente_id')
            ->first();

        return $user?->estudio?->activo ? $user : null;
    }

    // Guarda la contraseña elegida con un enlace y cierra las sesiones que hubiera abiertas.
    public function elegirContrasena(string $clave): void
    {
        $this->password = $clave;
        $this->remember_token = Str::random(60);
        $this->save();

        DB::table('sessions')->where('user_id', $this->id)->delete();
    }

    // Cuenta de acceso de un cliente. La crea si todavía no existe (con una contraseña al
    // azar que nadie conoce: el cliente elige la suya con generarEnlaceDeAcceso()), o la
    // resincroniza con sus datos actuales si ya existía. Rol siempre "Cliente".
    public static function paraCliente(Cliente $cliente): self
    {
        $rolCliente = Rol::where('nombre', 'Cliente')->first();

        $user = static::firstOrNew(['cliente_id' => $cliente->id]);
        $user->name = $cliente->nombre_completo;
        $user->email = static::emailParaCliente($cliente, $user->id);
        if (! $user->exists) {
            $user->password = Hash::make(Str::random(40));
        }
        $user->role_id = $rolCliente?->id;
        $user->activo = $user->exists ? $user->activo : true;
        $user->email_verified_at = $user->email_verified_at ?? now();
        $user->save();

        return $user;
    }

    // El email de usuario es único en todo el sistema. Si el del cliente ya lo usa otra
    // cuenta (ej. es cliente de dos estudios), se le arma uno interno: igual entra con su
    // DNI desde la página de su estudio.
    private static function emailParaCliente(Cliente $cliente, ?int $userId): string
    {
        $enUso = $cliente->email && static::withoutGlobalScope(EstudioScope::class)
            ->where('email', $cliente->email)
            ->when($userId, fn ($q) => $q->whereKeyNot($userId))
            ->exists();

        return $cliente->email && ! $enUso
            ? $cliente->email
            : "dni{$cliente->dni}.{$cliente->estudio_id}@cliente.local";
    }
}
