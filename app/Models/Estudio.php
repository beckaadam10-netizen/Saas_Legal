<?php

namespace App\Models;

use App\Models\Scopes\EstudioScope;
use App\Support\EstudioActual;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Un estudio jurídico suscripto al sistema: dueño de sus usuarios y de todos sus datos.
class Estudio extends Model
{
    use HasFactory;

    // Tablas cuyas filas pertenecen a un estudio (tienen estudio_id). Las reglas "exists" y
    // "unique" de la validación se limitan al estudio actual en estas tablas.
    public const TABLAS = [
        'users', 'roles', 'clientes', 'abogados', 'expedientes', 'expediente_partes',
        'actualizaciones_expediente', 'tramites', 'seguimientos', 'audiencias', 'documentos',
        'gastos', 'cobros', 'reportes_pasantes_generados', 'bitacoras',
        'tipos_audiencia', 'tipos_documento', 'tipos_actuacion', 'tipos_tramite', 'tipos_gasto',
        'instituciones_publicas', 'estados_expediente',
    ];

    // Tablas con estudio_id que son de la plataforma, no del estudio.
    public const TABLAS_PLATAFORMA = ['notificaciones_pago', 'pagos_estudio', 'registros_plataforma'];

    // Desde cuántos días antes se avisa, y cuántos días después se suspende.
    public const DIAS_AVISO = 7;
    public const DIAS_TOLERANCIA = 5;

    protected $fillable = [
        'nombre',
        'slug',
        'email',
        'telefono',
        'plan_id',
        'max_usuarios',
        'mensualidad',
        'vence_el',
        'dia_vencimiento',
        'activo',
        'recordatorios_email',
    ];

    protected $casts = [
        'activo' => 'boolean',
        'recordatorios_email' => 'boolean',
        'max_usuarios' => 'integer',
        'mensualidad' => 'decimal:2',
        'vence_el' => 'date',
        'dia_vencimiento' => 'integer',
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    // ¿Paga o puede algo distinto de lo que dice su plan?
    public function condicionesEspeciales(): bool
    {
        return $this->plan
            && ($this->plan->mensualidad !== $this->mensualidad || $this->plan->max_usuarios !== $this->max_usuarios);
    }

    // ── Mensualidad ──────────────────────────────────────────────
    public function pagos(): HasMany
    {
        return $this->hasMany(PagoEstudio::class)->orderByDesc('id');
    }

    public function notificacionesPago(): HasMany
    {
        return $this->hasMany(NotificacionPago::class)->orderByDesc('id');
    }

    // Último aviso de pago que todavía dice algo: pendiente de revisar, o rechazado sin que
    // después se haya registrado un pago.
    public function avisoDePago(): ?NotificacionPago
    {
        $aviso = $this->notificacionesPago()->first();

        return match ($aviso?->estado) {
            'pendiente' => $aviso,
            'rechazada' => $this->pagos()->where('created_at', '>=', $aviso->atendida_at)->exists() ? null : $aviso,
            default     => null,
        };
    }

    // Días que faltan para el vencimiento: 0 = vence hoy, negativo = ya venció.
    public function diasParaVencer(?CarbonInterface $fecha = null): ?int
    {
        return $this->vence_el
            ? (int) ($fecha ?? today())->copy()->startOfDay()->diffInDays($this->vence_el, false)
            : null;
    }

    // ¿Pasó el vencimiento más la tolerancia? Se calcula al momento: no depende de ninguna
    // tarea programada, y al registrar el pago se reactiva al instante.
    public function suspendidoPorFaltaDePago(?CarbonInterface $fecha = null): bool
    {
        $dias = $this->diasParaVencer($fecha);

        return $dias !== null && $dias <= -self::DIAS_TOLERANCIA;
    }

    // Único lugar que decide si la gente de este estudio (personal y clientes) puede entrar.
    public function habilitado(): bool
    {
        return $this->activo && ! $this->suspendidoPorFaltaDePago();
    }

    // Al sacar a alguien de un estudio suspendido por falta de pago: si es el administrador
    // (ya puso bien su contraseña), el login le muestra cómo pagar.
    public static function ofrecerPagoEnLogin(User $user): void
    {
        $estudio = $user->estudio;

        if ($estudio?->activo && $estudio->suspendidoPorFaltaDePago()
            && EstudioActual::ejecutar($estudio, fn () => $user->esAdmin())) {
            session()->flash('pagar_estudio_id', $estudio->id);
        }
    }

    // suspendido (a mano) | impago | vencido | por_vencer | al_dia | sin_vencimiento
    public function getEstadoCuentaAttribute(): string
    {
        $dias = $this->diasParaVencer();

        return match (true) {
            ! $this->activo                   => 'suspendido',
            $dias === null                    => 'sin_vencimiento',
            $this->suspendidoPorFaltaDePago() => 'impago',
            $dias <= 0                        => 'vencido',
            $dias <= self::DIAS_AVISO         => 'por_vencer',
            default                           => 'al_dia',
        };
    }

    // [texto, clases de color] para la etiqueta del panel.
    public function getEstadoCuentaEtiquetaAttribute(): array
    {
        return match ($this->estado_cuenta) {
            'suspendido'      => ['Suspendido', 'bg-gray-200 text-gray-700'],
            'impago'          => ['Suspendido por falta de pago', 'bg-red-100 text-red-700'],
            'vencido'         => ['Vencido', 'bg-orange-100 text-orange-700'],
            'por_vencer'      => ['Por vencer', 'bg-amber-100 text-amber-700'],
            'sin_vencimiento' => ['Activo', 'bg-green-100 text-green-700'],
            default           => ['Al día', 'bg-green-100 text-green-700'],
        };
    }

    public function getSuspensionElAttribute(): ?CarbonInterface
    {
        return $this->vence_el?->copy()->addDays(self::DIAS_TOLERANCIA);
    }

    public function fijarVencimiento(?CarbonInterface $fecha): void
    {
        $this->vence_el = $fecha;
        $this->dia_vencimiento = $fecha?->day;
    }

    // Pagar unos días tarde no corre la fecha: se suma desde el vencimiento. Pero si ya estaba
    // suspendido (o nunca tuvo vencimiento), el período nuevo arranca el día en que pagó.
    // Devuelve [vencimiento, día original].
    public function proximoVencimiento(CarbonInterface $pagado, int $meses): array
    {
        $desdePago = ! $this->vence_el || $this->suspendidoPorFaltaDePago($pagado);
        $base      = $desdePago ? $pagado : $this->vence_el;
        $dia       = $desdePago ? $pagado->day : ($this->dia_vencimiento ?? $this->vence_el->day);
        $mes       = $base->copy()->startOfMonth()->addMonths($meses);

        return [$mes->copy()->day(min($dia, $mes->daysInMonth)), $dia];
    }

    // Se filtran por la propia relación, para poder contarlos desde el panel de la
    // plataforma, donde no hay un estudio activo.
    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class)->withoutGlobalScope(EstudioScope::class);
    }

    // Los que cuentan para el límite: personal activo. Las cuentas de los clientes no ocupan
    // lugar, ni tampoco los usuarios desactivados.
    public function personalActivo(): HasMany
    {
        return $this->usuarios()->whereNull('cliente_id')->where('activo', true);
    }

    public function administradores(): Collection
    {
        return EstudioActual::ejecutar($this, fn () => $this->personalActivo()
            ->whereHas('rol', fn ($q) => $q->where('nombre', 'Administrador'))
            ->orderBy('name')->get());
    }

    public function tieneCupo(): bool
    {
        return $this->max_usuarios === null || $this->personalActivo()->count() < $this->max_usuarios;
    }

    public function clientes(): HasMany
    {
        return $this->hasMany(Cliente::class)->withoutGlobalScope(EstudioScope::class);
    }

    public function expedientes(): HasMany
    {
        return $this->hasMany(Expediente::class)->withoutGlobalScope(EstudioScope::class);
    }

    public function tramites(): HasMany
    {
        return $this->hasMany(Tramite::class)->withoutGlobalScope(EstudioScope::class);
    }
}
