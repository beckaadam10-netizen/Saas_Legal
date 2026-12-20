@php
    $acceso  = $cliente->usuario;
    $enlace  = session('enlace_acceso');
    $boton   = 'w-full border hover:bg-gray-50 text-gray-700 px-3 py-2 rounded-lg text-sm flex items-center justify-center gap-2';
    $verde   = 'w-full bg-[#25D366] hover:bg-[#1ebe57] text-white px-3 py-2 rounded-lg text-sm flex items-center justify-center gap-2';
@endphp
<div class="bg-white rounded-xl shadow-sm p-5 space-y-4 text-sm">
    <div class="flex items-center justify-between">
        <h3 class="font-semibold text-gray-800"><i class="fas fa-key text-brand-600 mr-1"></i> Acceso del cliente</h3>
        @if($acceso?->acceso_activado_at)
            <span class="px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-700">Activado</span>
        @elseif($acceso?->acceso_vence_at?->isFuture())
            <span class="px-2 py-0.5 rounded text-xs font-medium bg-amber-100 text-amber-700">Enlace creado</span>
        @else
            <span class="px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-600">Sin activar</span>
        @endif
    </div>

    @if($enlace)
        <div class="bg-amber-50 border border-amber-200 rounded-lg p-3 space-y-2">
            <p class="text-xs text-amber-800">Enlace para que elija su contraseña. Solo se muestra esta vez.</p>
            <input type="text" readonly value="{{ $enlace }}" onclick="this.select()" aria-label="Enlace de acceso"
                   class="w-full border border-gray-300 rounded-lg px-2 py-1.5 text-xs bg-white">
            @if($url = $cliente->whatsappUrl("Hola {$cliente->nombre_completo}, te damos acceso para seguir tus casos en {$nombreEstudio}. Entrá a este enlace y elegí tu contraseña (vence en " . \App\Models\User::DIAS_ENLACE_ACCESO . " días, no lo compartas):\n{$enlace}"))
                <a href="{{ $url }}" target="_blank" rel="noopener" class="{{ $verde }}"><i class="fab fa-whatsapp"></i> Enviar por WhatsApp</a>
            @endif
        </div>
    @else
        <p class="text-xs text-gray-500">
            {{ $acceso?->acceso_activado_at ? 'Ya eligió su contraseña. Si la olvidó, mandale un enlace nuevo.' : 'El cliente elige su propia contraseña con un enlace que le mandás.' }}
        </p>
        <form method="POST" action="{{ route('clientes.acceso', $cliente) }}">
            @csrf
            <button type="submit" class="{{ $boton }}"><i class="fas fa-link"></i> Crear enlace de acceso</button>
        </form>
    @endif

    <div class="border-t pt-4 space-y-2">
        <p class="text-gray-500">Código de consulta (sin iniciar sesión)</p>
        <p class="font-mono font-semibold tracking-wider text-gray-800">{{ $cliente->codigo_consulta_legible }}</p>
        <p class="text-xs text-gray-500">Quien tenga este código ve el estado de sus casos y su saldo.</p>
        @if($url = $cliente->whatsappUrl("Hola {$cliente->nombre_completo}, podés ver el estado de tu caso en {$nombreEstudio} acá:\n" . $cliente->enlace_consulta))
            <a href="{{ $url }}" target="_blank" rel="noopener" class="{{ $boton }}"><i class="fab fa-whatsapp"></i> Enviar consulta</a>
        @endif
        <form method="POST" action="{{ route('clientes.codigo', $cliente) }}"
              onsubmit="return confirm('¿Cambiar el código? Los enlaces de consulta que ya enviaste dejarán de funcionar.')">
            @csrf
            <button type="submit" class="text-xs text-gray-500 hover:text-brand-700 underline">Cambiar código</button>
        </form>
    </div>
</div>
