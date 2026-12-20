{{-- Avisos de pago sin revisar. $soloEstudio (opcional) limita a un estudio. --}}
@php
    $avisos = \App\Models\NotificacionPago::pendientes()->with('estudio')
        ->when($soloEstudio ?? null, fn ($q, $e) => $q->where('estudio_id', $e->id))
        ->oldest()->get();
@endphp
@if($avisos->isNotEmpty())
<div class="bg-amber-50 border border-amber-300 rounded-xl mb-6">
    <h3 class="px-5 py-3 font-semibold text-amber-900 border-b border-amber-200"><i class="fas fa-bell mr-1"></i> Pagos por confirmar ({{ $avisos->count() }})</h3>
    <div class="divide-y divide-amber-200 text-sm">
        @foreach($avisos as $aviso)
        <div class="px-5 py-3 flex items-center justify-between gap-4 flex-wrap">
            <div>
                <p class="font-medium text-gray-800">{{ $aviso->estudio->nombre }}@if($aviso->estudio->mensualidad > 0) · Bs {{ number_format($aviso->estudio->mensualidad, 2) }}@endif</p>
                <p class="text-xs text-gray-600">Avisó el {{ $aviso->updated_at->format('d/m/Y H:i') }} ·
                    @if($aviso->comprobante)
                    <a href="{{ route('plataforma.avisos.comprobante', $aviso) }}" target="_blank" class="text-brand-700 underline">Ver comprobante</a>
                    @else sin comprobante @endif
                </p>
            </div>
            <div class="flex items-center gap-3">
                <form method="POST" action="{{ route('plataforma.avisos.rechazar', $aviso) }}"
                      onsubmit="return confirm('¿El dinero no llegó? Su administrador verá que no encontramos el pago.')">
                    @csrf @method('PATCH')
                    <button type="submit" class="text-gray-600 hover:text-red-700 underline text-xs">No llegó</button>
                </form>
                @if($soloEstudio ?? null)
                <span class="text-xs text-gray-600">Si llegó, registralo abajo.</span>
                @else
                <a href="{{ route('plataforma.estudios.pagos.index', $aviso->estudio) }}" class="bg-brand-600 hover:bg-brand-700 text-white px-3 py-2 rounded-lg text-xs font-medium">Revisar y registrar</a>
                @endif
            </div>
        </div>
        @endforeach
    </div>
</div>
@endif
