@extends('layouts.app')

@section('title', 'Editar estudio')
@section('header', 'Estudios / Editar')

@section('content')
<form method="POST" action="{{ route('plataforma.estudios.update', $estudio) }}" class="max-w-xl space-y-6">
    @csrf @method('PUT')

    <div class="bg-white rounded-xl shadow-sm p-6 space-y-4">
        @include('plataforma.estudios._campos')
        <div>
            <input type="hidden" name="activo" value="0">
            <label class="flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" name="activo" value="1" {{ old('activo', $estudio->activo) ? 'checked' : '' }}
                       class="rounded border-gray-300 text-brand-700 focus:ring-brand-400">
                Activo
            </label>
            <p class="text-xs text-gray-400 mt-1">Al desactivarlo, sus usuarios y clientes no pueden entrar. Los datos no se borran.</p>
        </div>
    </div>

    <div class="flex gap-3">
        <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fas fa-save mr-1"></i> Guardar cambios
        </button>
        <a href="{{ route('plataforma.estudios.index') }}" class="text-gray-600 hover:text-gray-800 px-4 py-2 rounded-lg border hover:bg-gray-50">Cancelar</a>
    </div>
</form>
@endsection
