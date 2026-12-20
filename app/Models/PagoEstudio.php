<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Pago de la mensualidad de un estudio a la plataforma. Solo lo maneja el superadmin: por eso
// no usa PerteneceAEstudio ni se muestra dentro de los estudios.
class PagoEstudio extends Model
{
    protected $table = 'pagos_estudio';

    public const METODOS = [
        'qr'            => 'QR',
        'transferencia' => 'Transferencia',
        'efectivo'      => 'Efectivo',
    ];

    protected $fillable = [
        'estudio_id', 'registrado_por', 'fecha', 'meses', 'monto', 'metodo', 'nota',
        'vencimiento_anterior', 'dia_anterior', 'vencimiento_nuevo',
    ];

    protected $casts = [
        'fecha'                => 'date',
        'vencimiento_anterior' => 'date',
        'vencimiento_nuevo'    => 'date',
        'monto'                => 'decimal:2',
        'meses'                => 'integer',
    ];

    public function estudio(): BelongsTo
    {
        return $this->belongsTo(Estudio::class);
    }

    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }
}
