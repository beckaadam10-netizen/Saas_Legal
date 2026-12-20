<?php

namespace App\Support;

use App\Models\Abogado;
use Carbon\CarbonInterface;

// Una audiencia o un plazo, con lo necesario para mostrarlo en pantalla o en un correo.
class Recordatorio
{
    public function __construct(
        public readonly string $tipo, // audiencia | plazo
        public readonly string $titulo,
        public readonly CarbonInterface $fecha,
        public readonly string $caso,
        public readonly ?string $cliente,
        public readonly ?Abogado $responsable,
        public readonly ?string $detalle,
        public readonly string $url,
        public readonly ?string $whatsappCliente = null,
    ) {
    }

    // Evita "Audiencia: Audiencia preliminar".
    public function encabezado(): string
    {
        $tipo = $this->tipo === 'audiencia' ? 'Audiencia' : 'Plazo';

        return mb_stripos($this->titulo, $tipo) === 0 ? $this->titulo : "{$tipo}: {$this->titulo}";
    }

    // 0 = hoy, 1 = mañana, negativo = ya pasó.
    public function dias(): int
    {
        return (int) today()->diffInDays($this->fecha->copy()->startOfDay(), false);
    }

    public function grupo(): string
    {
        return match (true) {
            $this->dias() < 0   => 'Vencidos',
            $this->dias() === 0 => 'Hoy',
            $this->dias() === 1 => 'Mañana',
            default             => 'Próximos días',
        };
    }

    public function cuando(): string
    {
        $dias = $this->dias();
        $hora = $this->tipo === 'audiencia' ? ' a las ' . $this->fecha->format('H:i') : '';

        return match (true) {
            $dias < -1   => 'Venció hace ' . -$dias . ' días (' . $this->fecha->format('d/m/Y') . ')',
            $dias === -1 => 'Venció ayer',
            $dias === 0  => $this->tipo === 'audiencia' ? "Hoy{$hora}" : 'Vence hoy',
            $dias === 1  => $this->tipo === 'audiencia' ? "Mañana{$hora}" : 'Vence mañana',
            default      => $this->fecha->format('d/m/Y') . "{$hora} (en {$dias} días)",
        };
    }
}
