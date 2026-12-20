@extends('layouts.app')

@section('title', 'Ingresos')
@section('header', 'Ingresos')

@section('content')
@php
    $bs       = fn ($monto) => 'Bs ' . number_format($monto, fmod((float) $monto, 1) == 0 ? 0 : 2);
    $total    = $meses->sum('total');
    $periodo  = $anio ? (string) $anio : 'últimos 12 meses';
    $marcas   = \App\Http\Controllers\Plataforma\IngresoController::escala($meses->max('total'));
    $tope     = end($marcas) ?: 1;
    $mayor    = $total > 0 ? $meses->search(fn ($m) => $m->total === $meses->max('total')) : null;
    $deuda    = $porCobrar->sum('mensualidad');
@endphp
@include('plataforma._avisos-pago')
<div class="space-y-6">

    <div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-5">
        <div class="bg-white rounded-xl shadow-sm p-5">
            <p class="text-sm text-gray-500">Cobrado este mes</p>
            <p class="text-2xl font-semibold text-gray-800 mt-1">{{ $bs($esteMes) }}</p>
            <p class="text-xs text-gray-500 mt-1">Todo el mes pasado: {{ $bs($mesPasado) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5">
            <p class="text-sm text-gray-500">Ingreso mensual esperado</p>
            <p class="text-2xl font-semibold text-gray-800 mt-1">{{ $bs($mensualFijo) }}</p>
            <p class="text-xs text-gray-500 mt-1">Suma de las mensualidades de quienes ya pagan</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5">
            <p class="text-sm text-gray-500">Por cobrar</p>
            <p class="text-2xl font-semibold text-gray-800 mt-1">{{ $bs($deuda) }}</p>
            <p class="text-xs text-gray-500 mt-1">Vencido o vence en {{ \App\Models\Estudio::DIAS_AVISO }} días · {{ $porCobrar->count() }} estudio(s)</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5">
            <p class="text-sm text-gray-500">Estudios que pagan</p>
            <p class="text-2xl font-semibold text-gray-800 mt-1">{{ $pagan }}</p>
            <p class="text-xs text-gray-500 mt-1">{{ $prueba }} en prueba · {{ $sinVencimiento }} sin vencimiento · {{ $suspendidos }} suspendido(s)</p>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm p-5">
        <div class="flex items-start justify-between gap-4 flex-wrap">
            <div>
                <h3 class="font-semibold text-gray-800">Cobrado por mes</h3>
                <p class="text-sm text-gray-500">{{ \Illuminate\Support\Str::ucfirst($periodo) }}: {{ $bs($total) }} en total, según la fecha en que pagaron</p>
            </div>
            @if(count($anios))
            <form method="GET" action="{{ route('plataforma.ingresos') }}">
                <label for="anio" class="sr-only">Período</label>
                <select name="anio" id="anio" onchange="this.form.submit()" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    <option value="">Últimos 12 meses</option>
                    @foreach($anios as $opcion)
                    <option value="{{ $opcion }}" {{ $anio === $opcion ? 'selected' : '' }}>{{ $opcion }}</option>
                    @endforeach
                </select>
            </form>
            @endif
        </div>

        @if($total > 0)
        <div class="overflow-x-auto">
            <div class="min-w-[560px] pt-14">
                <div class="relative h-56 ml-16" role="group" aria-label="Cobrado por mes, en bolivianos">
                    @foreach($marcas as $marca)
                    <div class="absolute inset-x-0 border-t {{ $loop->first ? 'border-gray-300' : 'border-gray-100' }}" style="bottom: {{ $marca / $tope * 100 }}%">
                        <span class="absolute right-full mr-2 -translate-y-1/2 text-xs text-gray-500 whitespace-nowrap">{{ number_format($marca, fmod($marca, 1) == 0 ? 0 : 2) }}</span>
                    </div>
                    @endforeach
                    <div class="absolute inset-0 grid grid-cols-12">
                        @foreach($meses as $i => $mes)
                        <div class="group relative h-full flex items-end justify-center focus:outline-none" tabindex="0"
                             aria-label="{{ $mes->largo }}: {{ $bs($mes->total) }}, {{ $mes->pagos }} pago(s)">
                            @if($mes->total > 0)
                            <div class="relative w-6 rounded-t bg-brand-500 group-hover:bg-brand-600 group-focus:bg-brand-600" style="height: {{ $mes->total / $tope * 100 }}%">
                                @if($i === $mayor)
                                <span class="absolute bottom-full mb-1 left-1/2 -translate-x-1/2 text-xs font-medium text-gray-700 whitespace-nowrap group-hover:invisible group-focus:invisible">{{ number_format($mes->total) }}</span>
                                @endif
                            </div>
                            @endif
                            <div class="hidden group-hover:block group-focus:block absolute z-10 pointer-events-none bg-white border border-gray-200 shadow-lg rounded-lg px-3 py-2 text-xs whitespace-nowrap {{ $i < 2 ? 'left-0' : ($i > 9 ? 'right-0' : 'left-1/2 -translate-x-1/2') }}"
                                 style="bottom: calc({{ $mes->total / $tope * 100 }}% + 6px)">
                                <p class="font-semibold text-gray-800 text-sm">{{ $bs($mes->total) }}</p>
                                <p class="text-gray-500">{{ $mes->largo }} · {{ $mes->pagos }} pago(s)</p>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
                <div class="grid grid-cols-12 ml-16 mt-2 text-center text-xs text-gray-500" aria-hidden="true">
                    @foreach($meses as $i => $mes)
                    <span>{{ $mes->corto }}@if(! $anio && ($i === 0 || $mes->anio !== $meses[$i - 1]->anio))<br>{{ $mes->anio }}@endif</span>
                    @endforeach
                </div>
            </div>
        </div>

        <details class="mt-5">
            <summary class="text-sm text-brand-700 cursor-pointer">Ver como tabla</summary>
            <table class="w-full max-w-md text-sm mt-3">
                <thead class="text-xs text-gray-500"><tr><th class="py-1 text-left">Mes</th><th class="py-1 text-right">Pagos</th><th class="py-1 text-right">Cobrado</th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($meses->reject->futuro as $mes)
                    <tr><td class="py-1.5">{{ $mes->largo }}</td><td class="py-1.5 text-right tabular-nums">{{ $mes->pagos }}</td><td class="py-1.5 text-right tabular-nums">{{ $bs($mes->total) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </details>
        @else
        <p class="py-10 text-center text-sm text-gray-500">No hay pagos registrados en este período. Se cargan desde Estudios → Pagos.</p>
        @endif
    </div>

    <div class="grid lg:grid-cols-2 gap-6 items-start">
        <div class="bg-white rounded-xl shadow-sm">
            <h3 class="font-semibold text-gray-800 p-5 border-b">Por cobrar</h3>
            <div class="divide-y divide-gray-100 text-sm">
                @forelse($porCobrar as $estudio)
                <div class="px-5 py-3 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <a href="{{ route('plataforma.estudios.pagos.index', $estudio) }}" class="font-medium text-gray-800 hover:text-brand-700 hover:underline">{{ $estudio->nombre }}</a>
                        <p class="text-xs text-gray-500">
                            {{ $estudio->diasParaVencer() < 0 ? 'Venció' : 'Vence' }} el {{ $estudio->vence_el->format('d/m/Y') }}
                            @if($estudio->pagos_count === 0) · en prueba @endif
                        </p>
                    </div>
                    <div class="text-right flex-shrink-0">
                        <p class="font-medium tabular-nums">{{ $estudio->mensualidad !== null ? $bs($estudio->mensualidad) : 'Sin precio' }}</p>
                        <span class="inline-block px-2 py-0.5 rounded-full text-xs font-medium {{ $estudio->estado_cuenta_etiqueta[1] }}">{{ $estudio->estado_cuenta_etiqueta[0] }}</span>
                    </div>
                </div>
                @empty
                <p class="px-5 py-8 text-center text-gray-500">Nadie debe ni está por vencer.</p>
                @endforelse
            </div>
        </div>

        <div class="space-y-6">
            <div class="bg-white rounded-xl shadow-sm">
                <h3 class="font-semibold text-gray-800 p-5 border-b">Últimos pagos</h3>
                <div class="divide-y divide-gray-100 text-sm">
                    @forelse($ultimosPagos as $pago)
                    <div class="px-5 py-3 flex items-center justify-between gap-3">
                        <div>
                            <p class="font-medium text-gray-800">{{ $pago->estudio->nombre }}</p>
                            <p class="text-xs text-gray-500">{{ $pago->fecha->format('d/m/Y') }} · {{ \App\Models\PagoEstudio::METODOS[$pago->metodo] ?? $pago->metodo }} · {{ $pago->meses }} mes(es)</p>
                        </div>
                        <p class="font-medium tabular-nums">{{ $bs($pago->monto) }}</p>
                    </div>
                    @empty
                    <p class="px-5 py-8 text-center text-gray-500">Todavía no hay pagos.</p>
                    @endforelse
                </div>
            </div>

            @if($porEstudio->isNotEmpty())
            <div class="bg-white rounded-xl shadow-sm">
                <h3 class="font-semibold text-gray-800 p-5 border-b">Cobrado por estudio <span class="font-normal text-sm text-gray-500">({{ $periodo }})</span></h3>
                <table class="w-full text-sm">
                    <tbody class="divide-y divide-gray-100">
                        @foreach($porEstudio as $fila)
                        <tr><td class="px-5 py-2.5">{{ $fila->estudio->nombre }}</td><td class="px-5 py-2.5 text-right text-gray-500">{{ $fila->pagos }} pago(s)</td><td class="px-5 py-2.5 text-right font-medium tabular-nums">{{ $bs($fila->total) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
