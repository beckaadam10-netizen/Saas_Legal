@extends('layouts.app')

@section('title', 'Pagos de ' . $estudio->nombre)
@section('header', 'Estudios / Pagos')

@section('header-actions')
    <a href="{{ route('plataforma.estudios.index') }}" class="bg-white border hover:bg-gray-50 text-gray-700 px-3 py-2 rounded-lg text-sm flex items-center gap-2">
        <i class="fas fa-arrow-left"></i> Volver
    </a>
@endsection

@section('content')
@php
    $input = 'w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-brand-400';
    $dias  = $estudio->diasParaVencer();
@endphp
@include('plataforma._avisos-pago', ['soloEstudio' => $estudio])
<div class="grid lg:grid-cols-3 gap-6 items-start">

    <div class="space-y-6">
        <div class="bg-white rounded-xl shadow-sm p-5 text-sm space-y-3">
            <div class="flex items-start justify-between gap-3">
                <h3 class="font-semibold text-gray-800">{{ $estudio->nombre }}</h3>
                <span class="px-2 py-1 rounded-full text-xs font-medium text-center {{ $estudio->estado_cuenta_etiqueta[1] }}">{{ $estudio->estado_cuenta_etiqueta[0] }}</span>
            </div>
            <dl class="space-y-2">
                <div class="flex justify-between"><dt class="text-gray-500">Mensualidad</dt><dd class="font-medium">{{ $estudio->mensualidad !== null ? 'Bs ' . number_format($estudio->mensualidad, 2) : 'Sin definir' }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Vence</dt><dd class="font-medium">{{ $estudio->vence_el?->format('d/m/Y') ?? 'Sin fecha' }}</dd></div>
            </dl>
            @if($dias !== null && $estudio->activo)
            <p class="text-xs text-gray-500">
                @if($estudio->suspendidoPorFaltaDePago())
                    Suspendido desde el {{ $estudio->suspension_el->format('d/m/Y') }}. Al registrar el pago se reactiva al instante.
                @elseif($dias <= 0)
                    {{ $dias === 0 ? 'Vence hoy' : 'Venció hace ' . abs($dias) . ' día(s)' }}. Se suspende el {{ $estudio->suspension_el->format('d/m/Y') }}.
                @else
                    Faltan {{ $dias }} día(s).
                @endif
            </p>
            @endif
        </div>

        <form method="POST" action="{{ route('plataforma.estudios.pagos.store', $estudio) }}" class="bg-white rounded-xl shadow-sm p-5 space-y-4"
              onsubmit="this.querySelector('button[type=submit]').disabled = true">
            @csrf
            <h3 class="font-semibold text-gray-800">Registrar pago</h3>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="meses" class="block text-sm font-medium text-gray-700 mb-1">Meses *</label>
                    <input type="number" name="meses" id="meses" min="1" max="24" value="{{ old('meses', 1) }}" required class="{{ $input }}">
                    @error('meses')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="monto" class="block text-sm font-medium text-gray-700 mb-1">Monto (Bs) *</label>
                    <input type="number" name="monto" id="monto" min="0" step="0.01" value="{{ old('monto', $estudio->mensualidad) }}" required class="{{ $input }}">
                    @error('monto')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <div class="col-span-2">
                    <label for="fecha" class="block text-sm font-medium text-gray-700 mb-1">Fecha en que pagó *</label>
                    <input type="date" name="fecha" id="fecha" max="{{ today()->toDateString() }}" value="{{ old('fecha', today()->toDateString()) }}" required class="{{ $input }}">
                    @error('fecha')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <div class="col-span-2">
                    <label for="metodo" class="block text-sm font-medium text-gray-700 mb-1">Método *</label>
                    <select name="metodo" id="metodo" required class="{{ $input }}">
                        @foreach(\App\Models\PagoEstudio::METODOS as $valor => $texto)
                        <option value="{{ $valor }}" {{ old('metodo') === $valor ? 'selected' : '' }}>{{ $texto }}</option>
                        @endforeach
                    </select>
                    @error('metodo')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>
            </div>
            <div>
                <label for="nota" class="block text-sm font-medium text-gray-700 mb-1">Nota</label>
                <input type="text" name="nota" id="nota" maxlength="255" value="{{ old('nota') }}" placeholder="Ej: N.° de comprobante" class="{{ $input }}">
                @error('nota')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 disabled:opacity-60 text-white px-6 py-2 rounded-lg font-medium">
                <i class="fas fa-check mr-1"></i> Registrar pago
            </button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-xl shadow-sm overflow-x-auto">
        <h3 class="font-semibold text-gray-800 p-5 border-b">Historial</h3>
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                <tr>
                    <th class="px-4 py-3 text-left">Pagó el</th>
                    <th class="px-4 py-3 text-right">Meses</th>
                    <th class="px-4 py-3 text-right">Monto</th>
                    <th class="px-4 py-3 text-left">Método</th>
                    <th class="px-4 py-3 text-left">Cubre hasta</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($pagos as $pago)
                <tr>
                    <td class="px-4 py-3">{{ $pago->fecha->format('d/m/Y') }}</td>
                    <td class="px-4 py-3 text-right">{{ $pago->meses }}</td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">Bs {{ number_format($pago->monto, 2) }}</td>
                    <td class="px-4 py-3">{{ \App\Models\PagoEstudio::METODOS[$pago->metodo] ?? $pago->metodo }}
                        @if($pago->nota)<p class="text-xs text-gray-400">{{ $pago->nota }}</p>@endif
                    </td>
                    <td class="px-4 py-3">{{ $pago->vencimiento_nuevo->format('d/m/Y') }}</td>
                    <td class="px-4 py-3 text-right">
                        @if($loop->first)
                        <form method="POST" action="{{ route('plataforma.estudios.pagos.destroy', [$estudio, $pago]) }}"
                              onsubmit="return confirm('¿Anular este pago? El vencimiento vuelve a como estaba antes.')">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-xs text-gray-500 hover:text-red-600 underline">Anular</button>
                        </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="px-4 py-10 text-center text-gray-400">Todavía no hay pagos registrados.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($estudio->mensualidad !== null)
@push('scripts')
<script>
    // El monto acompaña a la cantidad de meses, salvo que lo hayan escrito a mano.
    (() => {
        const meses = document.getElementById('meses'), monto = document.getElementById('monto');
        let automatico = @json(old('monto') === null);
        monto.addEventListener('input', () => { automatico = false; });
        meses.addEventListener('input', () => {
            if (automatico && meses.value > 0) monto.value = (meses.value * {{ (float) $estudio->mensualidad }}).toFixed(2);
        });
    })();
</script>
@endpush
@endif
@endsection
