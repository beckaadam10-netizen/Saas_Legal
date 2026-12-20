<?php

namespace App\Http\Controllers\Plataforma;

use App\Http\Controllers\Controller;
use App\Models\Estudio;
use App\Models\PagoEstudio;
use App\Models\RegistroPlataforma;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// Mensualidades: el estudio paga por QR o transferencia y el superadmin lo registra acá.
class PagoEstudioController extends Controller
{
    public function index(Estudio $registro): View
    {
        return view('plataforma.estudios.pagos', [
            'estudio' => $registro,
            'pagos'   => $registro->pagos()->with('registradoPor')->get(),
        ]);
    }

    public function store(Request $request, Estudio $registro): RedirectResponse
    {
        $datos = $request->validate([
            'fecha'  => 'required|date|before_or_equal:today|after:2020-01-01',
            'meses'  => 'required|integer|min:1|max:24',
            'monto'  => 'required|numeric|min:0|max:9999999',
            'metodo' => ['required', Rule::in(array_keys(PagoEstudio::METODOS))],
            'nota'   => 'nullable|string|max:255',
        ]);

        $estudio = DB::transaction(function () use ($datos, $registro, $request) {
            // Bloqueado: dos registros a la vez deben sumar uno después del otro.
            $estudio = Estudio::whereKey($registro->id)->lockForUpdate()->firstOrFail();
            [$vencimiento, $dia] = $estudio->proximoVencimiento(Carbon::parse($datos['fecha']), (int) $datos['meses']);

            $pago = $estudio->pagos()->create($datos + [
                'registrado_por'       => $request->user()->id,
                'vencimiento_anterior' => $estudio->vence_el,
                'dia_anterior'         => $estudio->dia_vencimiento,
                'vencimiento_nuevo'    => $vencimiento,
            ]);

            $estudio->update(['vence_el' => $vencimiento, 'dia_vencimiento' => $dia]);
            $estudio->notificacionesPago()->pendientes()->update(['estado' => 'confirmada', 'pago_id' => $pago->id, 'atendida_at' => now()]);

            RegistroPlataforma::anotar("Registró un pago de Bs {$pago->monto} por {$pago->meses} mes(es)", $estudio, [
                'Vence' => [$pago->vencimiento_anterior?->format('d/m/Y'), $vencimiento->format('d/m/Y')],
            ]);

            return $estudio;
        });

        $mensaje = "Pago registrado. {$estudio->nombre} vence ahora el {$estudio->vence_el->format('d/m/Y')}.";
        if (! $estudio->activo) {
            $mensaje .= ' Ojo: sigue suspendido porque lo desactivaste a mano; activalo desde Editar.';
        }

        return redirect()->route('plataforma.estudios.pagos.index', $estudio)->with('success', $mensaje);
    }

    // Para corregir un pago mal cargado: solo el último, así las fechas siempre cierran.
    public function destroy(Estudio $registro, PagoEstudio $pago): RedirectResponse
    {
        $error = DB::transaction(function () use ($registro, $pago) {
            $estudio = Estudio::whereKey($registro->id)->lockForUpdate()->firstOrFail();

            if ($estudio->pagos()->first()?->id !== $pago->id) {
                return 'Solo se puede anular el último pago.';
            }
            if ($estudio->vence_el?->toDateString() !== $pago->vencimiento_nuevo->toDateString()) {
                return 'El vencimiento se cambió a mano después de este pago. Corregilo desde Editar.';
            }

            $estudio->update(['vence_el' => $pago->vencimiento_anterior, 'dia_vencimiento' => $pago->dia_anterior]);
            RegistroPlataforma::anotar("Anuló el pago de Bs {$pago->monto} del {$pago->fecha->format('d/m/Y')}", $estudio, [
                'Vence' => [$pago->vencimiento_nuevo->format('d/m/Y'), $pago->vencimiento_anterior?->format('d/m/Y')],
            ]);
            $pago->delete();

            return null;
        });

        return redirect()->route('plataforma.estudios.pagos.index', $registro)
            ->with($error ? 'error' : 'success', $error ?? 'Pago anulado. El vencimiento volvió a como estaba.');
    }
}
