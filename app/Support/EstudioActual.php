<?php

namespace App\Support;

use App\Models\Estudio;
use Illuminate\Support\Facades\URL;

// Estudio jurídico con el que se está trabajando en este momento. Lo fijan los middleware
// EstablecerEstudio (según el usuario logueado) y PortalEstudio (según la URL pública), y
// de acá lo leen el filtro de los modelos, la validación y las vistas.
//
// Si no hay ninguno fijado, las consultas a datos de un estudio no devuelven nada: un
// olvido se nota como "no hay datos", nunca como datos de otro estudio.
class EstudioActual
{
    private ?Estudio $estudio = null;

    private static function instancia(): self
    {
        return app(self::class);
    }

    public static function establecer(?Estudio $estudio): void
    {
        self::instancia()->estudio = $estudio;

        // Así route('rastreo.index') y demás rutas /estudio/{estudio}/... se arman solas.
        URL::defaults(['estudio' => $estudio?->slug]);
    }

    public static function get(): ?Estudio
    {
        return self::instancia()->estudio;
    }

    public static function id(): ?int
    {
        return self::instancia()->estudio?->id;
    }

    // Ejecuta algo dentro de un estudio y vuelve al que estaba antes.
    public static function ejecutar(Estudio $estudio, callable $accion): mixed
    {
        $anterior = self::get();
        self::establecer($estudio);

        try {
            return $accion($estudio);
        } finally {
            self::establecer($anterior);
        }
    }

    // Carpeta (dentro del disco "public") donde se guardan los archivos del estudio.
    public static function carpeta(string $subcarpeta): string
    {
        return 'estudios/' . (self::id() ?? throw new \LogicException('No hay un estudio activo.')) . "/{$subcarpeta}";
    }
}
