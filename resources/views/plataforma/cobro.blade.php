@extends('layouts.app')

@section('title', 'Datos de cobro')
@section('header', 'Datos de cobro')

@section('content')
@php
    $input = 'w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-brand-400';
@endphp
<form method="POST" action="{{ route('plataforma.cobro.update') }}" enctype="multipart/form-data" class="max-w-xl space-y-6">
    @csrf @method('PUT')

    <div class="bg-white rounded-xl shadow-sm p-6 space-y-5">
        <p class="text-sm text-gray-600">Esto es lo que ve el administrador de cada estudio para pagar su mensualidad.</p>

        <div>
            <label for="qr" class="block text-sm font-medium text-gray-700 mb-1">Imagen del QR</label>
            @if($imagen = $cobro->qr_incrustado)
                <img src="{{ $imagen }}" alt="QR actual" class="w-48 border rounded-lg p-2 mb-2">
                <label class="flex items-center gap-2 text-xs text-gray-600 mb-2">
                    <input type="checkbox" name="quitar_qr" value="1" class="rounded border-gray-300 text-brand-700"> Quitar este QR
                </label>
            @endif
            <input type="file" name="qr" id="qr" accept="image/png,image/jpeg,image/webp" class="block w-full text-sm text-gray-600">
            <p class="text-xs text-gray-500 mt-1">PNG, JPG o WEBP, hasta 2 MB. Generalo en tu banco <strong>sin monto fijo</strong> y que permita varios pagos. Fijate hasta cuándo vale: cuando venza hay que subir uno nuevo.</p>
            @error('qr')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="instrucciones" class="block text-sm font-medium text-gray-700 mb-1">Datos para transferencia o indicaciones</label>
            <textarea name="instrucciones" id="instrucciones" rows="4" maxlength="1000" placeholder="Banco, número de cuenta, titular…" class="{{ $input }}">{{ old('instrucciones', $cobro->instrucciones) }}</textarea>
            @error('instrucciones')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="whatsapp" class="block text-sm font-medium text-gray-700 mb-1">WhatsApp para recibir comprobantes</label>
            <input type="tel" name="whatsapp" id="whatsapp" maxlength="30" value="{{ old('whatsapp', $cobro->whatsapp) }}" class="{{ $input }}">
            @error('whatsapp')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
        </div>
    </div>

    <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white px-6 py-2 rounded-lg font-medium">
        <i class="fas fa-save mr-1"></i> Guardar
    </button>
</form>
@endsection
