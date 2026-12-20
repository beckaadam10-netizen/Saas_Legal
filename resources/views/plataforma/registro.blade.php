@extends('layouts.app')

@section('title', 'Registro')
@section('header', 'Registro')

@section('header-actions')
    <form method="GET" action="{{ route('plataforma.registro') }}">
        <label for="estudio" class="sr-only">Estudio</label>
        <select name="estudio" id="estudio" onchange="this.form.submit()" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
            <option value="">Todo</option>
            @foreach($estudios as $estudio)
            <option value="{{ $estudio->id }}" {{ request('estudio') == $estudio->id ? 'selected' : '' }}>{{ $estudio->nombre }}</option>
            @endforeach
        </select>
    </form>
@endsection

@section('content')
<div class="max-w-4xl space-y-4">
    <p class="text-sm text-gray-500">Todo lo que se hace desde este panel. No se puede editar ni borrar desde el sistema.</p>
    <div class="bg-white rounded-xl shadow-sm divide-y divide-gray-100 text-sm">
        @forelse($registros as $registro)
        <div class="px-5 py-3">
            <div class="flex items-start justify-between gap-4">
                <p class="text-gray-800">{{ $registro->descripcion }}@if($registro->estudio) <span class="text-gray-500">· {{ $registro->estudio->nombre }}</span>@endif</p>
                <p class="text-xs text-gray-500 whitespace-nowrap">{{ $registro->created_at->format('d/m/Y H:i') }}</p>
            </div>
            @foreach($registro->cambios ?? [] as $campo => [$antes, $despues])
            <p class="text-xs text-gray-600">{{ $campo }}: {{ $antes ?? '—' }} → <strong>{{ $despues ?? '—' }}</strong></p>
            @endforeach
            <p class="text-xs text-gray-400">{{ $registro->usuario?->name ?? 'Sin usuario' }} · {{ $registro->ip }}</p>
        </div>
        @empty
        <p class="px-5 py-10 text-center text-gray-400">Todavía no hay nada registrado.</p>
        @endforelse
    </div>
    {{ $registros->links() }}
</div>
@endsection
