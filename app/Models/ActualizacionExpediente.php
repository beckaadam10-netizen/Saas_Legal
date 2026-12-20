<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAEstudio;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActualizacionExpediente extends Model
{
    use PerteneceAEstudio;

    protected $table = 'actualizaciones_expediente';

    protected $fillable = [
        'expediente_id',
        'usuario_id',
        'texto',
    ];

    public function expediente(): BelongsTo
    {
        return $this->belongsTo(Expediente::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
