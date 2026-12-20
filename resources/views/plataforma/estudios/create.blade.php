@extends('layouts.app')

@section('title', 'Nuevo estudio')
@section('header', 'Estudios / Nuevo')

@section('content')
@php
    $input = 'w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-brand-400';
@endphp
<form method="POST" action="{{ route('plataforma.estudios.store') }}" class="max-w-xl space-y-6">
    @csrf

    <div class="bg-white rounded-xl shadow-sm p-6 space-y-4">
        <h3 class="font-semibold text-gray-800">Datos del estudio</h3>
        @include('plataforma.estudios._campos', ['estudio' => null])
    </div>

    <div class="bg-white rounded-xl shadow-sm p-6 space-y-4">
        <h3 class="font-semibold text-gray-800">Primer administrador</h3>
        <p class="text-xs text-gray-500">Con esta cuenta el estudio entra por primera vez y crea al resto de sus usuarios.</p>
        <div>
            <label for="admin_name" class="block text-sm font-medium text-gray-700 mb-1">Nombre *</label>
            <input type="text" name="admin_name" id="admin_name" value="{{ old('admin_name') }}" required class="{{ $input }}">
            @error('admin_name')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="admin_email" class="block text-sm font-medium text-gray-700 mb-1">Email *</label>
            <input type="email" name="admin_email" id="admin_email" value="{{ old('admin_email') }}" required class="{{ $input }}">
            @error('admin_email')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
        </div>
        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label for="admin_password" class="block text-sm font-medium text-gray-700 mb-1">Contraseña *</label>
                <input type="password" name="admin_password" id="admin_password" required minlength="8" autocomplete="new-password" class="{{ $input }}">
                @error('admin_password')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="admin_password_confirmation" class="block text-sm font-medium text-gray-700 mb-1">Confirmar contraseña *</label>
                <input type="password" name="admin_password_confirmation" id="admin_password_confirmation" required autocomplete="new-password" class="{{ $input }}">
            </div>
        </div>
    </div>

    <div class="flex gap-3">
        <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fas fa-save mr-1"></i> Crear estudio
        </button>
        <a href="{{ route('plataforma.estudios.index') }}" class="text-gray-600 hover:text-gray-800 px-4 py-2 rounded-lg border hover:bg-gray-50">Cancelar</a>
    </div>
</form>
@endsection
