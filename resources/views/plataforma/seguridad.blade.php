@extends('layouts.app')

@section('title', 'Seguridad')
@section('header', 'Seguridad')

@section('content')
@php
    $input = 'w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-brand-400';
    $boton = 'bg-brand-600 hover:bg-brand-700 text-white px-5 py-2 rounded-lg text-sm font-medium';
@endphp
<div class="max-w-2xl space-y-6">

    @if(session('codigos'))
    <div class="bg-amber-50 border border-amber-300 rounded-xl p-5 text-sm">
        <h3 class="font-semibold text-amber-900">Guardá estos códigos de recuperación</h3>
        <p class="text-amber-900 mt-1">Sirven para entrar si perdés el teléfono, cada uno una sola vez. <strong>No se vuelven a mostrar.</strong> Imprimilos o guardalos fuera de esta computadora.</p>
        <div class="grid grid-cols-2 gap-2 mt-3 font-mono text-base text-gray-900">
            @foreach(session('codigos') as $codigo)<span>{{ $codigo }}</span>@endforeach
        </div>
    </div>
    @endif

    <div class="bg-white rounded-xl shadow-sm p-6 space-y-4 text-sm">
        <div class="flex items-center justify-between">
            <h3 class="font-semibold text-gray-800 text-base">Verificación en dos pasos</h3>
            <span class="px-2 py-1 rounded-full text-xs font-medium {{ $user->tieneDosPasos() ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700' }}">{{ $user->tieneDosPasos() ? 'Activada' : 'Desactivada' }}</span>
        </div>

        @if($user->tieneDosPasos())
        <p class="text-gray-600">Al entrar se pide tu contraseña y un código de tu teléfono. Te quedan {{ count($user->dos_pasos_codigos ?? []) }} códigos de recuperación. Para tener códigos nuevos o cambiar de teléfono, desactivala y volvé a activarla.</p>
        <form method="POST" action="{{ route('plataforma.seguridad.desactivar') }}" class="space-y-3">
            @csrf @method('DELETE')
        @else
        <ol class="list-decimal list-inside space-y-1 text-gray-600">
            <li>Instalá Google Authenticator, Microsoft Authenticator o Authy en tu teléfono.</li>
            <li>Escaneá este código desde la aplicación.</li>
            <li>Escribí abajo los 6 números que te muestra.</li>
        </ol>
        <img src="{{ $qr }}" alt="Código para la aplicación de verificación" class="w-48 border rounded-lg p-3 bg-white">
        <p class="text-xs text-gray-500">¿No podés escanearlo? Escribí esta clave: <span class="font-mono text-gray-800 break-all">{{ implode(' ', str_split($secreto, 4)) }}</span></p>
        <form method="POST" action="{{ route('plataforma.seguridad.activar') }}" class="space-y-3">
            @csrf
        @endif
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label for="codigo" class="block font-medium text-gray-700 mb-1">Código del teléfono</label>
                    <input type="text" name="codigo" id="codigo" required maxlength="20" autocomplete="one-time-code" class="{{ $input }}">
                    @error('codigo')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="clave" class="block font-medium text-gray-700 mb-1">Tu contraseña actual</label>
                    <input type="password" name="clave" id="clave" required autocomplete="current-password" class="{{ $input }}">
                    @error('clave')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>
            </div>
            <button type="submit" class="{{ $user->tieneDosPasos() ? 'border hover:bg-gray-50 text-gray-700 px-5 py-2 rounded-lg text-sm' : $boton }}">{{ $user->tieneDosPasos() ? 'Desactivar' : 'Activar' }}</button>
        </form>
    </div>

    <form method="POST" action="{{ route('password.update') }}" class="bg-white rounded-xl shadow-sm p-6 space-y-4 text-sm">
        @csrf @method('PUT')
        <h3 class="font-semibold text-gray-800 text-base">Cambiar contraseña</h3>
        @if(session('status') === 'password-updated')<p class="text-green-700">Contraseña cambiada.</p>@endif
        @foreach(['current_password' => 'Contraseña actual', 'password' => 'Contraseña nueva (mínimo 8 caracteres)', 'password_confirmation' => 'Repetí la contraseña nueva'] as $campo => $etiqueta)
        <div>
            <label for="{{ $campo }}" class="block font-medium text-gray-700 mb-1">{{ $etiqueta }}</label>
            <input type="password" name="{{ $campo }}" id="{{ $campo }}" required autocomplete="{{ $campo === 'current_password' ? 'current-password' : 'new-password' }}" class="{{ $input }}">
            @error($campo, 'updatePassword')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
        </div>
        @endforeach
        <button type="submit" class="{{ $boton }}">Cambiar contraseña</button>
    </form>
</div>
@endsection
