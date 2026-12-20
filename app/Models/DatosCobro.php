<?php

namespace App\Models;

use App\Support\Telefono;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

// QR y datos con los que los estudios pagan su mensualidad. Los carga el superadmin.
class DatosCobro extends Model
{
    protected $table = 'datos_cobro';

    protected $fillable = ['qr', 'instrucciones', 'whatsapp'];

    public static function actual(): self
    {
        return static::first() ?? new static();
    }

    public function configurado(): bool
    {
        return (bool) ($this->qr || $this->instrucciones || $this->whatsapp);
    }

    // La imagen va dentro de la página: así no hace falta una dirección pública para el QR.
    public function getQrIncrustadoAttribute(): ?string
    {
        $disco = Storage::disk('local');

        return $this->qr && $disco->exists($this->qr)
            ? 'data:' . $disco->mimeType($this->qr) . ';base64,' . base64_encode($disco->get($this->qr))
            : null;
    }

    public function enlaceComprobante(Estudio $estudio): ?string
    {
        $numero = Telefono::whatsapp($this->whatsapp);

        return $numero
            ? "https://wa.me/{$numero}?text=" . rawurlencode("Hola, te envío el comprobante de pago de la mensualidad de {$estudio->nombre}.")
            : null;
    }
}
