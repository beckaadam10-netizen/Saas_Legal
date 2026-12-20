<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAEstudio;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Cliente extends Model
{
    use HasFactory, SoftDeletes, PerteneceAEstudio;

    protected $fillable = [
        'nombre',
        'apellido',
        'dni',
        'email',
        'telefono',
        'direccion',
        'tipo',
        'razon_social',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    // Letras y números que no se confunden al leerlos o dictarlos (sin 0/O, 1/I/L).
    private const ALFABETO_CODIGO = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    protected static function booted(): void
    {
        static::creating(function (Cliente $cliente) {
            $cliente->codigo_consulta ??= self::generarCodigoConsulta();
        });
    }

    // Código privado para la consulta pública: al azar, no se deduce de los datos del cliente.
    public static function generarCodigoConsulta(): string
    {
        $codigo = '';
        for ($i = 0; $i < 12; $i++) {
            $codigo .= self::ALFABETO_CODIGO[random_int(0, strlen(self::ALFABETO_CODIGO) - 1)];
        }

        return $codigo;
    }

    // ── Relaciones ────────────────────────────────────────────────
    public function expedientes(): HasMany
    {
        return $this->hasMany(Expediente::class);
    }

    public function tramites(): HasMany
    {
        return $this->hasMany(Tramite::class);
    }

    public function usuario(): HasOne
    {
        return $this->hasOne(User::class);
    }

    // ── Accessors ─────────────────────────────────────────────────
    public function getNombreCompletoAttribute(): string
    {
        // Algunos clientes jurídicos antiguos quedaron sin razón social (era opcional
        // antes de exigirla en el formulario), así que hace falta un respaldo para
        // que el accessor nunca devuelva null pese al tipo de retorno string.
        if ($this->tipo === 'persona_juridica') {
            return $this->razon_social ?: trim("{$this->nombre} {$this->apellido}") ?: 'Sin nombre';
        }

        return trim("{$this->nombre} {$this->apellido}") ?: 'Sin nombre';
    }

    // Teléfono normalizado para enlaces wa.me: solo dígitos, con código de país (591) si falta.
    public function getTelefonoWhatsappAttribute(): ?string
    {
        if (! $this->telefono) {
            return null;
        }

        $digitos = preg_replace('/\D+/', '', $this->telefono);

        if (strlen($digitos) === 8) {
            $digitos = '591' . $digitos;
        }

        return $digitos ?: null;
    }

    // "ABCD-EFGH-JKMN"
    public function getCodigoConsultaLegibleAttribute(): string
    {
        return implode('-', str_split($this->codigo_consulta, 4));
    }

    // Consulta pública ya cargada con el código, para mandarle al cliente.
    public function getEnlaceConsultaAttribute(): string
    {
        return route('rastreo.index', ['codigo' => $this->codigo_consulta]);
    }

    public function whatsappUrl(string $texto): ?string
    {
        return $this->telefono_whatsapp
            ? "https://wa.me/{$this->telefono_whatsapp}?text=" . rawurlencode($texto)
            : null;
    }

    // ── Scopes ────────────────────────────────────────────────────
    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }

    public function scopeBuscar($query, string $termino)
    {
        return $query->where(function ($q) use ($termino) {
            $q->where('nombre', 'like', "%{$termino}%")
              ->orWhere('apellido', 'like', "%{$termino}%")
              ->orWhere('dni', 'like', "%{$termino}%")
              ->orWhere('razon_social', 'like', "%{$termino}%")
              ->orWhere('email', 'like', "%{$termino}%");
        });
    }
}
