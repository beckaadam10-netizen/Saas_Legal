<?php

namespace App\Models;

use App\Support\Telefono;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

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

    // Dirección firmada: solo funciona la que arma el sistema. Cambia cuando cambia la imagen,
    // así el navegador nunca muestra un QR viejo que tenía guardado.
    public function getQrUrlAttribute(): ?string
    {
        return $this->qr && Storage::disk('local')->exists($this->qr)
            ? URL::signedRoute('mensualidad.qr', ['v' => substr(sha1($this->qr), 0, 12)])
            : null;
    }

    // Firmada y con vencimiento: la recibe solo el administrador del estudio, que puede estar
    // suspendido y por lo tanto sin sesión.
    public static function urlNotificar(Estudio $estudio): string
    {
        return URL::temporarySignedRoute('mensualidad.notificar', now()->addDay(), ['registro' => $estudio->id]);
    }

    public function enlaceComprobante(Estudio $estudio): ?string
    {
        $numero = Telefono::whatsapp($this->whatsapp);

        return $numero
            ? "https://wa.me/{$numero}?text=" . rawurlencode("Hola, te envío el comprobante de pago de la mensualidad de {$estudio->nombre}.")
            : null;
    }
}
