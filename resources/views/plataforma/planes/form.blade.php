@extends('layouts.app')

@section('title', $plan->exists ? 'Editar plan' : 'Nuevo plan')
@section('header', $plan->exists ? 'Planes / Editar' : 'Planes / Nuevo')

@section('content')
@php
    $input = 'w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-brand-400';
@endphp
<form method="POST" action="{{ $plan->exists ? route('plataforma.planes.update', $plan) : route('plataforma.planes.store') }}" class="max-w-xl space-y-6">
    @csrf
    @if($plan->exists) @method('PUT') @endif

    <div class="bg-white rounded-xl shadow-sm p-6 space-y-4">
        <div>
            <label for="nombre" class="block text-sm font-medium text-gray-700 mb-1">Nombre *</label>
            <input type="text" name="nombre" id="nombre" maxlength="60" value="{{ old('nombre', $plan->nombre) }}" required class="{{ $input }}">
            @error('nombre')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
        </div>
        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label for="mensualidad" class="block text-sm font-medium text-gray-700 mb-1">Mensualidad (Bs) *</label>
                <input type="number" name="mensualidad" id="mensualidad" min="0" step="0.01" value="{{ old('mensualidad', $plan->mensualidad) }}" required class="{{ $input }}">
                @error('mensualidad')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="max_usuarios" class="block text-sm font-medium text-gray-700 mb-1">Límite de usuarios</label>
                <input type="number" name="max_usuarios" id="max_usuarios" min="1" max="10000" value="{{ old('max_usuarios', $plan->max_usuarios) }}" placeholder="Sin límite" class="{{ $input }}">
                @error('max_usuarios')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>
        </div>
        <div>
            <label for="descripcion" class="block text-sm font-medium text-gray-700 mb-1">Descripción</label>
            <input type="text" name="descripcion" id="descripcion" maxlength="255" value="{{ old('descripcion', $plan->descripcion) }}" class="{{ $input }}">
            @error('descripcion')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <input type="hidden" name="activo" value="0">
            <label class="flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" name="activo" value="1" {{ old('activo', $plan->activo) ? 'checked' : '' }} class="rounded border-gray-300 text-brand-700"> Ofrecer este plan
            </label>
            <p class="text-xs text-gray-400 mt-1">Si lo quitás, no se puede elegir para otros estudios. Los que ya lo tienen siguen igual.</p>
        </div>
    </div>

    @if($plan->estudios_count)
    <div class="bg-amber-50 border border-amber-200 rounded-xl p-5 text-sm">
        <label class="flex items-start gap-2 text-gray-800">
            <input type="checkbox" name="aplicar" value="1" {{ old('aplicar') ? 'checked' : '' }} class="rounded border-gray-300 text-brand-700 mt-0.5">
            <span>Aplicar el precio y el límite nuevos también a los {{ $plan->estudios_count }} estudio(s) que ya tienen este plan</span>
        </label>
        <p class="text-xs text-gray-600 mt-2">Sin marcar, el cambio vale solo para los próximos. A los que tienen un precio o límite especial se les respeta. Si vas a subir el precio, avisales antes.</p>
    </div>
    @endif

    <div class="flex gap-3">
        <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white px-6 py-2 rounded-lg font-medium"><i class="fas fa-save mr-1"></i> Guardar</button>
        <a href="{{ route('plataforma.planes.index') }}" class="text-gray-600 hover:text-gray-800 px-4 py-2 rounded-lg border hover:bg-gray-50">Cancelar</a>
    </div>
</form>
@endsection
