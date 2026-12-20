<?php

namespace App\Models\Concerns;

use App\Models\Estudio;
use App\Models\Scopes\EstudioScope;
use App\Support\EstudioActual;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use LogicException;

// Todo modelo con columna estudio_id usa este trait: filtra cada consulta por el estudio
// actual y le asigna ese estudio a cada registro nuevo. estudio_id no va en $fillable.
trait PerteneceAEstudio
{
    public static function bootPerteneceAEstudio(): void
    {
        static::addGlobalScope(new EstudioScope());

        static::creating(function (self $modelo) {
            $actual = EstudioActual::id();
            $modelo->estudio_id ??= $actual;

            if ($modelo->estudio_id === null && $modelo->exigeEstudio()) {
                throw new LogicException('No se puede crear ' . class_basename($modelo) . ' sin un estudio activo.');
            }

            if ($actual !== null && (int) $modelo->estudio_id !== $actual) {
                throw new LogicException('No se puede crear ' . class_basename($modelo) . ' en otro estudio.');
            }
        });

        static::updating(function (self $modelo) {
            if ($modelo->isDirty('estudio_id')) {
                throw new LogicException('Un registro no puede cambiar de estudio.');
            }
        });
    }

    public function estudio(): BelongsTo
    {
        return $this->belongsTo(Estudio::class);
    }

    // Sin estudio activo, ¿las consultas devuelven vacío?
    public function ocultarSinEstudio(): bool
    {
        return true;
    }

    public function exigeEstudio(): bool
    {
        return true;
    }

    // Próximo código correlativo del estudio (ej. "TRAM-2026-00012"). Cada estudio lleva su
    // propia numeración; cuenta también los eliminados, que siguen ocupando su código.
    protected static function siguienteCorrelativo(string $columna, string $prefijo): string
    {
        $ultimo = static::query()
            ->withoutGlobalScope(SoftDeletingScope::class)
            ->where($columna, 'like', "{$prefijo}%")
            ->pluck($columna)
            ->map(fn (string $codigo) => (int) substr($codigo, strlen($prefijo)))
            ->max() ?? 0;

        return $prefijo . str_pad((string) ($ultimo + 1), 5, '0', STR_PAD_LEFT);
    }
}
