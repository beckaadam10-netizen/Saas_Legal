@extends('layouts.app')

@section('title', 'Planes')
@section('header', 'Planes')

@section('header-actions')
    <a href="{{ route('plataforma.planes.create') }}" class="bg-brand-600 hover:bg-brand-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
        <i class="fas fa-plus"></i> Nuevo plan
    </a>
@endsection

@section('content')
@if($planes->isEmpty())
<div class="max-w-xl bg-white rounded-xl shadow-sm p-8 text-center text-sm text-gray-600">
    <i class="fas fa-layer-group text-3xl text-gray-300 mb-3"></i>
    <p>Todavía no hay planes. Creá, por ejemplo, uno para estudios chicos y otro sin límite de usuarios.</p>
</div>
@else
<div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-5">
    @foreach($planes as $plan)
    <div class="bg-white rounded-xl shadow-sm p-5 flex flex-col {{ $plan->activo ? '' : 'opacity-70' }}">
        <div class="flex items-start justify-between gap-3">
            <h3 class="font-semibold text-gray-800">{{ $plan->nombre }}</h3>
            @unless($plan->activo)<span class="px-2 py-0.5 rounded-full text-xs font-medium bg-gray-200 text-gray-700">No se ofrece</span>@endunless
        </div>
        <p class="text-2xl font-semibold text-gray-900 mt-2">Bs {{ number_format($plan->mensualidad, 2) }} <span class="text-sm font-normal text-gray-500">por mes</span></p>
        <p class="text-sm text-gray-600 mt-1">{{ $plan->max_usuarios ? "Hasta {$plan->max_usuarios} usuario(s)" : 'Usuarios sin límite' }}</p>
        @if($plan->descripcion)<p class="text-sm text-gray-500 mt-2">{{ $plan->descripcion }}</p>@endif
        <div class="flex items-center justify-between mt-auto pt-4 text-sm">
            <span class="text-gray-500">{{ $plan->estudios_count }} estudio(s)</span>
            <a href="{{ route('plataforma.planes.edit', $plan) }}" class="text-brand-700 hover:underline">Editar</a>
        </div>
    </div>
    @endforeach
</div>
@if($sinPlan)
<p class="text-sm text-gray-500 mt-5">{{ $sinPlan }} estudio(s) sin plan. Podés asignarles uno desde <a href="{{ route('plataforma.estudios.index') }}" class="text-brand-700 underline">Estudios</a>.</p>
@endif
@endif
@endsection
