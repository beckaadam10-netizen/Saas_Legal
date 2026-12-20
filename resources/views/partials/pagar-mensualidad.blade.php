{{-- Recibe $estudio. Se usa dentro del sistema y en el login de un estudio suspendido. --}}
@php
    $cobro = \App\Models\DatosCobro::actual();
@endphp
<div class="text-sm text-gray-700 space-y-3 text-center">
    @if($estudio->mensualidad > 0)
        <p>Mensualidad: <strong class="text-lg text-gray-900">Bs {{ number_format($estudio->mensualidad, 2) }}</strong></p>
    @endif
    @if($imagen = $cobro->qr_incrustado)
        <img src="{{ $imagen }}" alt="QR para pagar la mensualidad" class="mx-auto w-96 max-w-full border rounded-lg bg-white">
        <a href="{{ $imagen }}" download="qr-mensualidad" class="inline-block text-xs text-gray-500 hover:text-gray-800 underline">Descargar QR</a>
    @endif
    @if($cobro->instrucciones)
        <p class="whitespace-pre-line">{{ $cobro->instrucciones }}</p>
    @endif
    @if($enlace = $cobro->enlaceComprobante($estudio))
        <a href="{{ $enlace }}" target="_blank" rel="noopener"
           class="inline-flex items-center gap-2 bg-[#25D366] hover:bg-[#1ebe57] text-white px-4 py-2 rounded-lg font-medium">
            <i class="fab fa-whatsapp"></i> Enviar comprobante
        </a>
    @endif
    @if($cobro->configurado())
        <p class="text-xs text-gray-500">El pago no se acredita solo: lo confirmamos al recibir tu comprobante.</p>
    @else
        <p>Comunicate con Metaline Legal para coordinar el pago.</p>
    @endif
</div>
