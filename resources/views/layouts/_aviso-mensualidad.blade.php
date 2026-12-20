{{-- Solo para el administrador del estudio, desde una semana antes del vencimiento. --}}
@php
    $estudioAviso = auth()->user()->esAdmin() ? \App\Support\EstudioActual::get() : null;
    $diasAviso    = $estudioAviso?->diasParaVencer();
@endphp
@if($diasAviso !== null && $diasAviso <= \App\Models\Estudio::DIAS_AVISO)
<div class="border px-4 py-3 rounded-lg mb-4 text-sm {{ $diasAviso <= 0 ? 'bg-red-50 border-red-300 text-red-800' : 'bg-amber-50 border-amber-300 text-amber-800' }}">
    <i class="fas fa-calendar-day mr-1"></i>
    @if($diasAviso > 0)
        La mensualidad de tu estudio vence {{ $diasAviso === 1 ? 'mañana' : "en {$diasAviso} días" }}, el {{ $estudioAviso->vence_el->format('d/m/Y') }}.
    @else
        La mensualidad de tu estudio {{ $diasAviso === 0 ? 'vence hoy' : 'venció el ' . $estudioAviso->vence_el->format('d/m/Y') }}.
        Si no se registra el pago, el acceso se suspende el {{ $estudioAviso->suspension_el->format('d/m/Y') }}, también para tus clientes.
    @endif
    @if($estudioAviso->mensualidad > 0) Monto: <strong>Bs {{ number_format($estudioAviso->mensualidad, 2) }}</strong>. @endif
    @if($estudioAviso->avisoDePago()?->estado === 'pendiente')
    <span class="font-semibold">Ya avisaste tu pago: lo estamos revisando.</span>
    @else
    <button type="button" onclick="document.getElementById('ventana-pago').showModal()" class="font-semibold underline whitespace-nowrap"><i class="fas fa-qrcode"></i> Pagar ahora</button>
    @endif
</div>
@endif
