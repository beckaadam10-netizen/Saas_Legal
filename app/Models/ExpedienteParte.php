<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAEstudio;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExpedienteParte extends Model
{
    use PerteneceAEstudio;

    protected $fillable = [
        'expediente_id',
        'tipo',
        'nombre',
        'representante',
        'abogados_registrados',
        'orden',
    ];

    public function expediente(): BelongsTo
    {
        return $this->belongsTo(Expediente::class);
    }
}
