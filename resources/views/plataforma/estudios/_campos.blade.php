@php
    $input = 'w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-brand-400';
@endphp
<div>
    <label for="nombre" class="block text-sm font-medium text-gray-700 mb-1">Nombre *</label>
    <input type="text" name="nombre" id="nombre" value="{{ old('nombre', $estudio?->nombre) }}" required class="{{ $input }}">
    @error('nombre')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
</div>
<div>
    <label for="slug" class="block text-sm font-medium text-gray-700 mb-1">Dirección web del estudio *</label>
    <input type="text" name="slug" id="slug" value="{{ old('slug', $estudio?->slug) }}" required maxlength="60"
           pattern="[a-z0-9]+(-[a-z0-9]+)*" title="Minúsculas, números y guiones" placeholder="perez-asociados" autocomplete="off" class="{{ $input }}">
    <p class="text-xs text-gray-500 mt-1">
        Sus clientes entran en:
        <span class="font-medium text-gray-700 break-all">{{ url('estudio') }}/<span id="slug-vista" class="text-brand-700">{{ old('slug', $estudio?->slug) ?: '…' }}</span>/login</span>
    </p>
    @if($estudio)
    <p class="text-xs text-amber-700 mt-1">Si la cambiás, los enlaces que ya se enviaron dejan de funcionar.</p>
    @endif
    @error('slug')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
</div>
<div class="grid sm:grid-cols-2 gap-4">
    <div>
        <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email de contacto</label>
        <input type="email" name="email" id="email" value="{{ old('email', $estudio?->email) }}" class="{{ $input }}">
        @error('email')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="telefono" class="block text-sm font-medium text-gray-700 mb-1">Teléfono</label>
        <input type="text" name="telefono" id="telefono" value="{{ old('telefono', $estudio?->telefono) }}" class="{{ $input }}">
        @error('telefono')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
    </div>
</div>
@if($planes->isNotEmpty())
<div>
    <label for="plan_id" class="block text-sm font-medium text-gray-700 mb-1">Plan</label>
    <select name="plan_id" id="plan_id" class="{{ $input }}">
        <option value="">Sin plan</option>
        @foreach($planes as $plan)
        <option value="{{ $plan->id }}" data-mensualidad="{{ $plan->mensualidad }}" data-usuarios="{{ $plan->max_usuarios }}" {{ old('plan_id', $estudio?->plan_id) == $plan->id ? 'selected' : '' }}>
            {{ $plan->nombre }} · Bs {{ number_format($plan->mensualidad, 2) }} · {{ $plan->max_usuarios ? "{$plan->max_usuarios} usuario(s)" : 'sin límite' }}
        </option>
        @endforeach
    </select>
    <p class="text-xs text-gray-400 mt-1">Completa la mensualidad y el límite. Podés cambiarlos si le das una condición especial a este estudio.</p>
    @error('plan_id')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
</div>
@endif
<div>
    <label for="max_usuarios" class="block text-sm font-medium text-gray-700 mb-1">Límite de usuarios</label>
    <input type="number" name="max_usuarios" id="max_usuarios" min="1" max="10000" value="{{ old('max_usuarios', $estudio?->max_usuarios) }}" placeholder="Sin límite" class="{{ $input }}">
    <p class="text-xs text-gray-400 mt-1">
        Cuenta solo al personal activo, no a los clientes del estudio. En blanco: sin límite.
        @if($estudio) Hoy tiene {{ $estudio->personalActivo()->count() }}. Si ponés menos, nadie pierde el acceso, pero no podrá agregar más. @endif
    </p>
    @error('max_usuarios')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
</div>
<div class="grid sm:grid-cols-2 gap-4">
    <div>
        <label for="mensualidad" class="block text-sm font-medium text-gray-700 mb-1">Mensualidad (Bs)</label>
        <input type="number" name="mensualidad" id="mensualidad" min="0" step="0.01" value="{{ old('mensualidad', $estudio?->mensualidad) }}" class="{{ $input }}">
        @error('mensualidad')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="vence_el" class="block text-sm font-medium text-gray-700 mb-1">{{ $estudio ? 'Vence el' : 'Primer vencimiento' }}</label>
        <input type="date" name="vence_el" id="vence_el" value="{{ old('vence_el', $estudio?->vence_el?->toDateString()) }}" class="{{ $input }}">
        @error('vence_el')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
    </div>
</div>
<p class="text-xs text-gray-400">
    Se suspende solo {{ \App\Models\Estudio::DIAS_TOLERANCIA }} días después del vencimiento. Sin fecha, no vence nunca.
    @if($estudio) Para extenderlo por un pago, usá la pantalla de Pagos. @else Para dar una prueba gratis de 14 días, poné {{ today()->addDays(14)->format('d/m/Y') }}. @endif
</p>

@push('scripts')
<script>
    document.getElementById('plan_id')?.addEventListener('change', (e) => {
        const plan = e.target.selectedOptions[0];
        if (! plan.value) return;
        document.getElementById('mensualidad').value  = plan.dataset.mensualidad;
        document.getElementById('max_usuarios').value = plan.dataset.usuarios;
    });

    (() => {
        const nombre = document.getElementById('nombre');
        const slug   = document.getElementById('slug');
        const vista  = document.getElementById('slug-vista');

        // "Pérez & Asociados" → "perez-asociados"
        const convertir = (texto) => texto.normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+/, '').slice(0, 60);
        const mostrar = () => { vista.textContent = slug.value.replace(/-+$/, '') || '…'; };

        // Se completa sola desde el nombre, salvo que ya tenga un valor o la escriban a mano.
        let automatica = slug.value === '';
        nombre.addEventListener('input', () => {
            if (automatica) {
                slug.value = convertir(nombre.value).replace(/-+$/, '');
                mostrar();
            }
        });
        slug.addEventListener('input', () => {
            slug.value = convertir(slug.value);
            automatica = slug.value === '';
            mostrar();
        });
        slug.addEventListener('blur', () => { slug.value = slug.value.replace(/-+$/, ''); });
    })();
</script>
@endpush
