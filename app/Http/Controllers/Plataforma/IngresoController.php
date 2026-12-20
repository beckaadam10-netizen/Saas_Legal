<?php

namespace App\Http\Controllers\Plataforma;

use App\Http\Controllers\Controller;
use App\Models\Estudio;
use App\Models\PagoEstudio;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

// Ingresos de la plataforma: lo que pagan los estudios, por la fecha en que pagaron. No tiene
// nada que ver con los gastos y cobros que cada estudio lleva con sus propios clientes.
class IngresoController extends Controller
{
    public function index(Request $request): View
    {
        $primerPago = PagoEstudio::min('fecha');
        $anios      = $primerPago ? range(today()->year, Carbon::parse($primerPago)->year) : [];
        $anio       = in_array($request->integer('anio'), $anios, true) ? $request->integer('anio') : null;

        $desde = $anio ? Carbon::create($anio, 1, 1) : today()->startOfMonth()->subMonths(11);
        $hasta = $desde->copy()->addMonths(11)->endOfMonth();
        $pagos = PagoEstudio::with('estudio')->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()])->get();

        $estudios = Estudio::withCount('pagos')->orderBy('vence_el')->get();
        // Pagan: están habilitados, tienen vencimiento y ya pagaron alguna vez. Sin ningún pago
        // todavía están en prueba: no se cuentan como ingreso.
        $pagan  = $estudios->filter(fn (Estudio $e) => $e->habilitado() && $e->vence_el && $e->pagos_count > 0);
        $prueba = $estudios->filter(fn (Estudio $e) => $e->habilitado() && $e->vence_el && $e->pagos_count === 0);

        return view('plataforma.ingresos', [
            'anios'         => $anios,
            'anio'          => $anio,
            'meses'         => $this->porMes($pagos, $desde),
            'porEstudio'    => $pagos->groupBy('estudio_id')
                ->map(fn (Collection $p) => (object) ['estudio' => $p->first()->estudio, 'pagos' => $p->count(), 'total' => (float) $p->sum('monto')])
                ->sortByDesc('total')->values(),
            'esteMes'       => $this->cobradoEn(today()),
            'mesPasado'     => $this->cobradoEn(today()->startOfMonth()->subMonth()),
            'mensualFijo'   => (float) $pagan->sum('mensualidad'),
            'pagan'         => $pagan->count(),
            'prueba'        => $prueba->count(),
            'sinVencimiento' => $estudios->filter(fn (Estudio $e) => $e->activo && ! $e->vence_el)->count(),
            'suspendidos'   => $estudios->reject->habilitado()->count(),
            'porCobrar'     => $estudios->filter(fn (Estudio $e) => in_array($e->estado_cuenta, ['por_vencer', 'vencido', 'impago'], true))->values(),
            'ultimosPagos'  => PagoEstudio::with('estudio')->orderByDesc('fecha')->orderByDesc('id')->take(8)->get(),
        ]);
    }

    private function cobradoEn(Carbon $mes): float
    {
        return (float) PagoEstudio::whereBetween('fecha', [$mes->copy()->startOfMonth()->toDateString(), $mes->copy()->endOfMonth()->toDateString()])->sum('monto');
    }

    // Los 12 meses del período, también los que no tuvieron pagos.
    private function porMes(Collection $pagos, Carbon $desde): Collection
    {
        $agrupados = $pagos->groupBy(fn (PagoEstudio $p) => $p->fecha->format('Y-m'));

        return collect(range(0, 11))->map(function (int $i) use ($desde, $agrupados) {
            $mes   = $desde->copy()->addMonths($i);
            $suyos = $agrupados->get($mes->format('Y-m'), collect());

            return (object) [
                'corto'  => ucfirst(rtrim($mes->locale('es')->isoFormat('MMM'), '.')),
                'largo'  => ucfirst($mes->locale('es')->isoFormat('MMMM YYYY')),
                'anio'   => $mes->year,
                'futuro' => $mes->isAfter(today()),
                'pagos'  => $suyos->count(),
                'total'  => (float) $suyos->sum('monto'),
            ];
        });
    }

    // Tope y marcas del eje en números redondos: 0 / 500 / 1.000 ...
    public static function escala(float $maximo): array
    {
        if ($maximo <= 0) {
            return [0];
        }

        $bruto = $maximo / 4;
        $base  = 10 ** floor(log10($bruto));
        $paso  = collect([1, 2, 2.5, 5, 10])->map(fn ($m) => $m * $base)->first(fn ($p) => $p >= $bruto);

        return array_map(fn ($i) => $i * $paso, range(0, (int) ceil($maximo / $paso)));
    }
}
