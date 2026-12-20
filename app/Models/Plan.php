<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Precio y límite que se le ofrecen a los estudios. Al elegir un plan sus valores se copian al
// estudio, que es de donde los lee el resto del sistema: así se le puede dejar un precio
// especial a uno, y cambiar un plan no le cambia el precio a nadie sin querer.
class Plan extends Model
{
    protected $table = 'planes';

    protected $fillable = ['nombre', 'descripcion', 'mensualidad', 'max_usuarios', 'activo'];

    protected $casts = [
        'mensualidad'  => 'decimal:2',
        'max_usuarios' => 'integer',
        'activo'       => 'boolean',
    ];

    public function estudios(): HasMany
    {
        return $this->hasMany(Estudio::class);
    }
}
