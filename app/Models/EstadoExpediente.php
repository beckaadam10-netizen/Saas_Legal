<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAEstudio;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EstadoExpediente extends Model
{
    use HasFactory, PerteneceAEstudio;

    protected $table = 'estados_expediente';

    protected $fillable = [
        'nombre',
        'descripcion',
        'color',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }

    public function expedientes(): HasMany
    {
        return $this->hasMany(Expediente::class);
    }
}
