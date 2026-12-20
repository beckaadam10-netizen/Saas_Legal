<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

// Qué se hizo desde el panel de la plataforma, quién y cuándo. Es solo de agregar: no se
// edita ni se borra desde el sistema (la bitácora de cada estudio es aparte).
class RegistroPlataforma extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'registros_plataforma';

    protected $fillable = ['usuario_id', 'estudio_id', 'descripcion', 'cambios', 'ip'];

    protected $casts = ['cambios' => 'array'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('El registro de la plataforma no se puede modificar.'));
        static::deleting(fn () => throw new LogicException('El registro de la plataforma no se puede borrar.'));
    }

    /** @param array<string, array{0: mixed, 1: mixed}> $cambios campo => [antes, después] */
    public static function anotar(string $descripcion, ?Estudio $estudio = null, array $cambios = [], ?User $usuario = null): self
    {
        return static::create([
            'usuario_id'  => $usuario?->id ?? auth()->id(),
            'estudio_id'  => $estudio?->id,
            'descripcion' => $descripcion,
            'cambios'     => $cambios ?: null,
            'ip'          => app()->runningInConsole() && ! app()->runningUnitTests() ? 'consola' : request()->ip(),
        ]);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function estudio(): BelongsTo
    {
        return $this->belongsTo(Estudio::class);
    }
}
