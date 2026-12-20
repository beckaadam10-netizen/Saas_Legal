<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// "Ya pagué": el aviso que manda el administrador de un estudio. No acredita nada por sí
// solo: el superadmin revisa que el dinero haya llegado y recién ahí registra el pago.
class NotificacionPago extends Model
{
    protected $table = 'notificaciones_pago';

    protected $fillable = ['estudio_id', 'pago_id', 'estado', 'comprobante', 'atendida_at'];

    protected $casts = ['atendida_at' => 'datetime'];

    public function estudio(): BelongsTo
    {
        return $this->belongsTo(Estudio::class);
    }

    public function scopePendientes($query)
    {
        return $query->where('estado', 'pendiente');
    }
}
