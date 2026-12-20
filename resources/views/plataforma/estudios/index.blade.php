@extends('layouts.app')

@section('title', 'Estudios')
@section('header', 'Estudios')

@section('header-actions')
    <a href="{{ route('plataforma.estudios.create') }}" class="bg-brand-600 hover:bg-brand-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
        <i class="fas fa-plus"></i> Nuevo estudio
    </a>
@endsection

@section('content')
@include('plataforma._avisos-pago')
@unless(auth()->user()->tieneDosPasos())
<div class="bg-white border border-gray-200 rounded-xl px-5 py-3 mb-6 text-sm text-gray-700 flex items-center justify-between gap-4 flex-wrap">
    <span><i class="fas fa-shield-halved text-brand-600 mr-1"></i> Tu cuenta abre los datos de todos los estudios. Protegela con la verificación en dos pasos.</span>
    <a href="{{ route('plataforma.seguridad') }}" class="text-brand-700 font-medium underline">Activarla</a>
</div>
@endunless
<div class="bg-white rounded-xl shadow-sm overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
            <tr>
                <th class="px-4 py-3 text-left">Estudio</th>
                <th class="px-4 py-3 text-left">Estado</th>
                <th class="px-4 py-3 text-left">Vence</th>
                <th class="px-4 py-3 text-right">Mensualidad</th>
                <th class="px-4 py-3 text-right">Usuarios</th>
                <th class="px-4 py-3 text-right">Clientes</th>
                <th class="px-4 py-3 text-right">Casos</th>
                <th class="px-4 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse($estudios as $estudio)
            <tr class="hover:bg-gray-50">
                <td class="px-4 py-3">
                    <p class="font-medium text-gray-800">{{ $estudio->nombre }}</p>
                    @if($estudio->plan)
                    <p class="text-xs text-gray-600">Plan {{ $estudio->plan->nombre }}{{ $estudio->condicionesEspeciales() ? ' · condición especial' : '' }}</p>
                    @endif
                    <p class="text-xs text-gray-500 break-all" title="Página para sus clientes">{{ route('portal.login', ['estudio' => $estudio->slug]) }}</p>
                </td>
                <td class="px-4 py-3">
                    <span class="inline-block px-2 py-1 rounded-full text-xs font-medium {{ $estudio->estado_cuenta_etiqueta[1] }}">{{ $estudio->estado_cuenta_etiqueta[0] }}</span>
                </td>
                <td class="px-4 py-3 whitespace-nowrap">{{ $estudio->vence_el?->format('d/m/Y') ?? 'Sin fecha' }}</td>
                <td class="px-4 py-3 text-right whitespace-nowrap">{{ $estudio->mensualidad !== null ? 'Bs ' . number_format($estudio->mensualidad, 2) : '—' }}</td>
                <td class="px-4 py-3 text-right whitespace-nowrap"><span class="{{ $estudio->max_usuarios && $estudio->personal_activo_count >= $estudio->max_usuarios ? 'text-amber-700 font-semibold' : '' }}">{{ $estudio->personal_activo_count }}{{ $estudio->max_usuarios ? " / {$estudio->max_usuarios}" : '' }}</span></td>
                <td class="px-4 py-3 text-right">{{ $estudio->clientes_count }}</td>
                <td class="px-4 py-3 text-right" title="{{ $estudio->expedientes_count }} expedientes y {{ $estudio->tramites_count }} trámites">{{ $estudio->expedientes_count + $estudio->tramites_count }}</td>
                <td class="px-4 py-3 text-right whitespace-nowrap">
                    <a href="{{ route('plataforma.estudios.pagos.index', $estudio) }}" class="text-brand-600 hover:underline mr-3"><i class="fas fa-money-bill-wave"></i> Pagos</a>
                    <a href="{{ route('plataforma.estudios.edit', $estudio) }}" title="Editar" class="text-gray-500 hover:text-brand-600"><i class="fas fa-pen"></i></a>
                </td>
            </tr>
            @empty
            <tr><td colspan="8" class="px-4 py-10 text-center text-gray-400">Todavía no hay estudios.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
