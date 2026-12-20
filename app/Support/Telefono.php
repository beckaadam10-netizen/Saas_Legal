<?php

namespace App\Support;

class Telefono
{
    // Para enlaces wa.me: solo dígitos, con código de país (591) si falta.
    public static function whatsapp(?string $telefono): ?string
    {
        $digitos = preg_replace('/\D+/', '', (string) $telefono);

        if (strlen($digitos) === 8) {
            $digitos = '591' . $digitos;
        }

        return $digitos ?: null;
    }
}
