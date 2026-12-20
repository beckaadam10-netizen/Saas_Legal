{{-- Ventana flotante con el QR. Recibe $estudio y, opcional, $abierta (se abre sola).
     Se abre con: document.getElementById('ventana-pago').showModal() --}}
@php
    $cobro = \App\Models\DatosCobro::actual();
    $aviso = $estudio->avisoDePago();
@endphp
<dialog id="ventana-pago" aria-labelledby="ventana-pago-titulo" class="rounded-xl shadow-xl p-0 text-gray-700"
        style="width: min(26rem, calc(100vw - 2rem)); max-height: calc(100vh - 2rem); margin: auto;">
    <div class="p-5 text-sm text-center space-y-3">
        <div class="flex items-start justify-between gap-3 text-left">
            <div>
                <h2 id="ventana-pago-titulo" class="font-semibold text-gray-800 text-base">Pagar mensualidad{{ $estudio->plan ? " · Plan {$estudio->plan->nombre}" : '' }}</h2>
                @if($estudio->vence_el)
                <p class="text-xs text-gray-500">{{ $estudio->diasParaVencer() < 0 ? 'Venció' : 'Vence' }} el {{ $estudio->vence_el->format('d/m/Y') }}</p>
                @endif
            </div>
            <button type="button" data-cerrar aria-label="Cerrar" class="text-gray-400 hover:text-gray-700 px-2"><i class="fas fa-times text-lg"></i></button>
        </div>

        @if($estudio->mensualidad > 0)
        <p class="text-2xl font-semibold text-gray-900">Bs {{ number_format($estudio->mensualidad, 2) }}</p>
        @endif
        @if($qr = $cobro->qr_url)
        <img src="{{ $qr }}" loading="lazy" alt="QR para pagar la mensualidad" class="mx-auto w-full border rounded-lg bg-white">
        <a href="{{ $qr }}" download="qr-mensualidad" class="inline-block text-xs text-gray-500 hover:text-gray-800 underline">Descargar QR</a>
        @endif
        @if($cobro->instrucciones)
        <p class="whitespace-pre-line text-xs">{{ $cobro->instrucciones }}</p>
        @endif
        @unless($cobro->configurado())
        <p>Comunicate con Metaline Legal para coordinar el pago.</p>
        @endunless

        <div class="border-t pt-4 space-y-3">
            @if($aviso?->estado === 'pendiente')
            <p class="bg-green-50 text-green-800 border border-green-200 rounded-lg p-3">
                <i class="fas fa-check mr-1"></i> Avisaste tu pago el {{ $aviso->updated_at->format('d/m/Y') }} a las {{ $aviso->updated_at->format('H:i') }}. Lo estamos revisando.
            </p>
            @else
            @if($aviso?->estado === 'rechazada')
            <p class="bg-red-50 text-red-800 border border-red-200 rounded-lg p-3">No encontramos el pago que avisaste el {{ $aviso->created_at->format('d/m/Y') }}. Revisalo y volvé a avisar, con el comprobante.</p>
            @endif
            <form method="POST" action="{{ \App\Models\DatosCobro::urlNotificar($estudio) }}" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <div class="text-left">
                    <label for="comprobante" class="block text-xs text-gray-500 mb-1">Comprobante (opcional, imagen o PDF)</label>
                    <input type="file" name="comprobante" id="comprobante" accept="image/png,image/jpeg,image/webp,application/pdf" class="block w-full text-xs">
                    @error('comprobante')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 text-white px-4 py-2.5 rounded-lg font-semibold">
                    <i class="fas fa-bell mr-1"></i> Notificar pago
                </button>
            </form>
            @endif
            @if($enlace = $cobro->enlaceComprobante($estudio))
            <a href="{{ $enlace }}" target="_blank" rel="noopener" class="inline-block text-xs text-emerald-700 hover:underline"><i class="fab fa-whatsapp"></i> Escribir por WhatsApp</a>
            @endif
        </div>
    </div>
</dialog>
<style>#ventana-pago::backdrop { background: rgba(0, 0, 0, .55); }</style>
<script>
    (() => {
        const ventana = document.getElementById('ventana-pago');
        ventana.addEventListener('click', (e) => {
            // El clic sobre el fondo oscuro llega como clic en el propio <dialog>.
            if (e.target === ventana || e.target.closest('[data-cerrar]')) ventana.close();
        });
        @if(($abierta ?? false) || $errors->has('comprobante')) ventana.showModal(); @endif
    })();
</script>
