@php
    $urgente = $r->dias() <= 1;
@endphp
<div class="px-5 py-3 flex items-center gap-4">
    <div class="w-9 h-9 rounded-full flex items-center justify-center text-sm flex-shrink-0 {{ $r->dias() < 0 ? 'bg-red-100 text-red-600' : ($urgente ? 'bg-amber-100 text-amber-700' : 'bg-brand-100 text-brand-700') }}">
        <i class="fas {{ $r->tipo === 'audiencia' ? 'fa-gavel' : 'fa-hourglass-half' }}"></i>
    </div>
    <div class="flex-1 min-w-0">
        <a href="{{ $r->url }}" class="text-sm font-medium text-gray-800 hover:text-brand-700 hover:underline">{{ $r->encabezado() }}</a>
        <p class="text-xs text-gray-500 truncate">{{ $r->caso }}@if($r->cliente) · {{ $r->cliente }}@endif</p>
        @if($r->responsable || $r->detalle)
        <p class="text-xs text-gray-500">{{ implode(' · ', array_filter([$r->responsable?->nombre, $r->detalle])) }}</p>
        @endif
    </div>
    <div class="text-right flex-shrink-0">
        <p class="text-xs font-medium {{ $r->dias() < 0 ? 'text-red-600' : ($urgente ? 'text-amber-700' : 'text-gray-600') }}">{{ $r->cuando() }}</p>
        @if($r->whatsappCliente)
        <a href="{{ $r->whatsappCliente }}" target="_blank" rel="noopener" class="text-xs text-emerald-700 hover:underline"><i class="fab fa-whatsapp"></i> Recordar al cliente</a>
        @endif
    </div>
</div>
