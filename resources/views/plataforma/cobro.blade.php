@extends('layouts.app')

@section('title', 'QR de cobro')
@section('header', 'QR de cobro')

@section('content')
@php
    $input = 'w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-brand-400';
@endphp
<form method="POST" action="{{ route('plataforma.cobro.update') }}" enctype="multipart/form-data" class="max-w-xl space-y-6">
    @csrf @method('PUT')

    <div class="bg-white rounded-xl shadow-sm p-6 space-y-5">
        <p class="text-sm text-gray-600">Esto es lo que ve el administrador de cada estudio para pagar su mensualidad.</p>

        <div>
            <p class="block text-sm font-medium text-gray-700 mb-2">Imagen del QR</p>
            <div class="flex items-start gap-5 flex-wrap">
                <div class="w-48 min-h-48 border rounded-lg bg-gray-50 flex items-center justify-center overflow-hidden">
                    <img id="qr-vista" src="{{ $cobro->qr_url }}" alt="QR de cobro" class="w-full {{ $cobro->qr_url ? '' : 'hidden' }}">
                    <span id="qr-vacio" class="text-xs text-gray-400 {{ $cobro->qr_url ? 'hidden' : '' }}">Sin imagen</span>
                </div>
                <div class="space-y-3 flex-1 min-w-48">
                    <label for="qr" class="inline-flex items-center gap-2 cursor-pointer bg-brand-600 hover:bg-brand-700 text-white px-4 py-2 rounded-lg text-sm font-medium focus-within:ring-2 focus-within:ring-brand-400">
                        <i class="fas fa-image"></i> {{ $cobro->qr_url ? 'Cambiar imagen' : 'Subir imagen' }}
                        <input type="file" name="qr" id="qr" accept="image/png,image/jpeg,image/webp" class="sr-only">
                    </label>
                    <p id="qr-nuevo" class="hidden text-xs font-medium text-amber-700">Imagen nueva: pulsá Guardar para que la vean los estudios.</p>
                    @if($cobro->qr_url)
                    <label class="flex items-center gap-2 text-xs text-gray-600">
                        <input type="checkbox" name="quitar_qr" value="1" class="rounded border-gray-300 text-brand-700"> Quitar este QR
                    </label>
                    @endif
                    <p class="text-xs text-gray-500">PNG, JPG o WEBP, hasta 2 MB. Generalo en tu banco <strong>sin monto fijo</strong> y que permita varios pagos. Cuando venza, subí uno nuevo acá.</p>
                    @error('qr')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>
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

@push('scripts')
<script>
    // Vista previa de la imagen elegida, antes de guardar.
    document.getElementById('qr').addEventListener('change', (e) => {
        const archivo = e.target.files[0];
        if (! archivo) return;
        const vista = document.getElementById('qr-vista');
        vista.src = URL.createObjectURL(archivo);
        vista.classList.remove('hidden');
        document.getElementById('qr-vacio').classList.add('hidden');
        document.getElementById('qr-nuevo').classList.remove('hidden');
    });
</script>
@endpush
