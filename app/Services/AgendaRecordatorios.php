<?php

namespace App\Services;

use App\Models\Audiencia;
use App\Models\Seguimiento;
use App\Models\User;
use App\Support\Recordatorio;
use Illuminate\Support\Collection;

// Audiencias y plazos que vienen (o que ya vencieron) en el estudio actual. Es la única
// fuente de la campanita, la página Recordatorios, el panel y el correo diario.
class AgendaRecordatorios
{
    public const DIAS = 7;

    /** @return Collection<int, Recordatorio> */
    public function todos(int $dias = self::DIAS): Collection
    {
        return $this->audiencias($dias)->concat($this->plazos($dias))->sortBy('fecha')->values();
    }

    // Solo lo que el usuario tiene permiso de ver. Un cliente no ve la agenda del estudio.
    public function para(User $user, int $dias = self::DIAS): Collection
    {
        if (! self::puedeVer($user)) {
            return collect();
        }

        return collect()
            ->concat($user->puede('audiencias') ? $this->audiencias($dias) : [])
            ->concat($user->puede('seguimientos') ? $this->plazos($dias) : [])
            ->sortBy('fecha')
            ->values();
    }

    public static function puedeVer(User $user): bool
    {
        return ! $user->es_superadmin && ! $user->esCliente()
            && ($user->puede('audiencias') || $user->puede('seguimientos'));
    }

    private function audiencias(int $dias): Collection
    {
        return Audiencia::with(['expediente.cliente', 'expediente.abogado', 'abogado'])
            ->whereHas('expediente')
            ->whereIn('estado', ['programada', 'confirmada'])
            ->whereBetween('fecha_hora', [now(), today()->addDays($dias)->endOfDay()])
            ->get()
            ->map(function (Audiencia $a) {
                $cliente = $a->expediente->cliente;
                $lugar   = $a->modalidad === 'virtual' ? 'Virtual' : implode(', ', array_filter([$a->lugar, $a->sala ? "Sala {$a->sala}" : null]));

                return new Recordatorio(
                    tipo: 'audiencia',
                    titulo: $a->titulo,
                    fecha: $a->fecha_hora,
                    caso: "{$a->expediente->numero} · {$a->expediente->caratula}",
                    cliente: $cliente?->nombre_completo,
                    responsable: $a->abogado ?? $a->expediente->abogado,
                    detalle: $lugar ?: null,
                    url: route('audiencias.index', ['id' => $a->id]),
                    whatsappCliente: $cliente?->whatsappUrl(
                        "Hola {$cliente->nombre_completo}, te recordamos tu audiencia \"{$a->titulo}\": "
                        . $a->fecha_hora->format('d/m/Y') . ' a las ' . $a->fecha_hora->format('H:i')
                        . ($lugar ? ". Lugar: {$lugar}" : '') . '.'
                    ),
                );
            });
    }

    private function plazos(int $dias): Collection
    {
        return Seguimiento::with(['expediente.cliente', 'expediente.abogado', 'tramite.cliente', 'tramite.responsable'])
            ->where(fn ($q) => $q->whereHas('expediente')->orWhereHas('tramite'))
            ->whereNotNull('fecha_vencimiento')
            ->where('respondido', false)
            ->where('fecha_vencimiento', '<=', today()->addDays($dias))
            // Si cargaron la fecha y no marcaron "requiere respuesta", igual se avisa antes.
            // Una vez vencido ya no: no tendría botón para marcarlo respondido y quedaría
            // avisando para siempre.
            ->where(fn ($q) => $q->where('requiere_respuesta', true)->orWhere('fecha_vencimiento', '>=', today()))
            ->get()
            ->map(function (Seguimiento $s) {
                $caso = $s->expediente ?? $s->tramite;

                return new Recordatorio(
                    tipo: 'plazo',
                    titulo: $s->titulo,
                    fecha: $s->fecha_vencimiento,
                    caso: $s->expediente ? "{$caso->numero} · {$caso->caratula}" : "{$caso->codigo} · {$caso->nombre}",
                    cliente: $caso->cliente?->nombre_completo,
                    responsable: $s->expediente ? $caso->abogado : $caso->responsable,
                    detalle: in_array($s->prioridad, ['alta', 'urgente'], true) ? 'Prioridad ' . $s->prioridad : null,
                    url: route('seguimientos.show', $s),
                );
            });
    }
}
