<?php

namespace App\Models;

use App\Models\Scopes\EstudioScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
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

    protected $fillable = [
        'nombre',
        'slug',
        'email',
        'telefono',
        'max_usuarios',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
        'max_usuarios' => 'integer',
    ];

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
