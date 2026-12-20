@extends('layouts.app')

@section('title', 'Recordatorios')
@section('header', 'Recordatorios')

@section('header-actions')
    @foreach(\App\Http\Controllers\RecordatorioController::PERIODOS as $periodo)
    <a href="{{ route('recordatorios.index', ['dias' => $periodo]) }}"
       class="px-3 py-2 rounded-lg text-sm border {{ $periodo === $dias ? 'bg-brand-600 border-brand-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-50' }}">{{ $periodo }} días</a>
    @endforeach
@endsection

@section('content')
<div class="max-w-4xl space-y-6">
    @forelse($grupos as $grupo => $recordatorios)
    <div class="bg-white rounded-xl shadow-sm">
        <h3 class="px-5 py-4 border-b font-semibold {{ $grupo === 'Vencidos' ? 'text-red-700' : 'text-gray-700' }}">{{ $grupo }} ({{ $recordatorios->count() }})</h3>
        <div class="divide-y divide-gray-100">
            @foreach($recordatorios as $r)
                @include('recordatorios._item')
            @endforeach
        </div>
    </div>
    @empty
    <div class="bg-white rounded-xl shadow-sm px-5 py-12 text-center text-gray-400">
        <i class="fas fa-calendar-check text-3xl mb-2"></i>
        <p class="text-sm">No hay audiencias ni plazos en los próximos {{ $dias }} días.</p>
    </div>
    @endforelse

    @if(auth()->user()->esAdmin())
    <form method="POST" action="{{ route('recordatorios.configurar') }}" class="bg-white rounded-xl shadow-sm p-5 flex items-center justify-between gap-4 flex-wrap">
        @csrf @method('PUT')
        <div class="text-sm">
            <p class="font-medium text-gray-800">Correo diario: {{ $estudio->recordatorios_email ? 'activado' : 'desactivado' }}</p>
            <p class="text-xs text-gray-500">Avisa 7, 3 y 1 día antes, y el mismo día. Cada abogado recibe lo suyo en el email de su ficha; los administradores, todo.</p>
        </div>
        <input type="hidden" name="recordatorios_email" value="{{ $estudio->recordatorios_email ? 0 : 1 }}">
        <button type="submit" class="border hover:bg-gray-50 text-gray-700 px-4 py-2 rounded-lg text-sm">{{ $estudio->recordatorios_email ? 'Desactivar' : 'Activar' }}</button>
    </form>
    @endif
</div>
@endsection
