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

<div class="max-w-xl bg-white rounded-xl shadow-sm p-6 mt-8 space-y-4 text-sm">
    <div>
        <h3 class="font-semibold text-gray-800 text-base">Administradores</h3>
        <p class="text-xs text-gray-500 mt-1">Si alguno no puede entrar, mandale un enlace para que elija otra contraseña. <strong>Antes confirmá que sea la persona</strong>, por ejemplo llamando al teléfono que ya tenés del estudio.</p>
    </div>
    @forelse($estudio->administradores() as $admin)
    <div class="border-t pt-4 space-y-2">
        <div class="flex items-center justify-between gap-3 flex-wrap">
            <div>
                <p class="font-medium text-gray-800">{{ $admin->name }}</p>
                <p class="text-xs text-gray-500">{{ $admin->email }}</p>
            </div>
            <form method="POST" action="{{ route('plataforma.estudios.administradores.acceso', [$estudio, $admin]) }}"
                  onsubmit="return confirm({{ \Illuminate\Support\Js::from("¿Crear un enlace para que {$admin->name} elija otra contraseña?") }})">
                @csrf
                <button type="submit" class="border hover:bg-gray-50 text-gray-700 px-3 py-2 rounded-lg text-xs"><i class="fas fa-link mr-1"></i> Crear enlace de acceso</button>
            </form>
        </div>
        @if(($enlace = session('enlace_admin')) && $enlace['usuario'] === $admin->id)
        <div class="bg-amber-50 border border-amber-200 rounded-lg p-3 space-y-2">
            <p class="text-xs text-amber-800">Solo se muestra esta vez. Mandáselo únicamente a esta persona.</p>
            <input type="text" readonly value="{{ $enlace['url'] }}" onclick="this.select()" aria-label="Enlace de acceso" class="w-full border border-gray-300 rounded-lg px-2 py-1.5 text-xs bg-white">
            @if($numero = \App\Support\Telefono::whatsapp($estudio->telefono))
            <a href="https://wa.me/{{ $numero }}?text={{ rawurlencode("Hola {$admin->name}, con este enlace podés elegir una contraseña nueva para Metaline Legal (vence en " . \App\Models\User::HORAS_ENLACE_ADMINISTRADOR . " horas, no lo compartas):\n{$enlace['url']}") }}"
               target="_blank" rel="noopener" class="inline-flex items-center gap-2 bg-[#25D366] hover:bg-[#1ebe57] text-white px-3 py-2 rounded-lg text-xs"><i class="fab fa-whatsapp"></i> Enviar al teléfono del estudio</a>
            @endif
        </div>
        @endif
    </div>
    @empty
    <p class="text-gray-500 border-t pt-4">No tiene administradores activos.</p>
    @endforelse
</div>
@endsection
