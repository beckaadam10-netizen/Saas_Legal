<?php

namespace App\Support;

// Códigos de 6 dígitos que cambian cada 30 segundos (TOTP, RFC 6238): los que muestran Google
// Authenticator, Microsoft Authenticator, Authy y similares.
class CodigoTemporal
{
    private const ALFABETO = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    private const INTERVALO = 30;

    public static function nuevoSecreto(): string
    {
        $secreto = '';
        for ($i = 0; $i < 32; $i++) {
            $secreto .= self::ALFABETO[random_int(0, 31)];
        }

        return $secreto;
    }

    public static function intervalo(?int $momento = null): int
    {
        return intdiv($momento ?? now()->getTimestamp(), self::INTERVALO);
    }

    public static function codigo(string $secreto, int $intervalo): string
    {
        $hash   = hash_hmac('sha1', pack('J', $intervalo), self::decodificar($secreto), true);
        $inicio = ord($hash[19]) & 0x0F;
        $numero = (unpack('N', substr($hash, $inicio, 4))[1] & 0x7FFFFFFF) % 1_000_000;

        return str_pad((string) $numero, 6, '0', STR_PAD_LEFT);
    }

    // Devuelve el intervalo al que corresponde, o null si no es válido. Acepta uno antes y uno
    // después, por si el reloj del teléfono está algo corrido. $usado: el último ya aceptado.
    public static function verificar(string $secreto, string $codigo, ?int $usado = null): ?int
    {
        $codigo = preg_replace('/\s+/', '', $codigo);
        $actual = self::intervalo();

        foreach ([$actual, $actual - 1, $actual + 1] as $intervalo) {
            if ($intervalo > ($usado ?? 0) && hash_equals(self::codigo($secreto, $intervalo), $codigo)) {
                return $intervalo;
            }
        }

        return null;
    }

    // Lo que lee la aplicación del teléfono al escanear el QR.
    public static function enlace(string $secreto, string $cuenta, string $emisor = 'Metaline Legal'): string
    {
        return 'otpauth://totp/' . rawurlencode("{$emisor}:{$cuenta}") . '?' . http_build_query(['secret' => $secreto, 'issuer' => $emisor], '', '&', PHP_QUERY_RFC3986);
    }

    private static function decodificar(string $secreto): string
    {
        $bits = '';
        foreach (str_split(strtoupper($secreto)) as $letra) {
            $bits .= str_pad(decbin((int) strpos(self::ALFABETO, $letra)), 5, '0', STR_PAD_LEFT);
        }

        return implode('', array_map(fn ($byte) => chr(bindec($byte)), array_filter(str_split($bits, 8), fn ($b) => strlen($b) === 8)));
    }
}
