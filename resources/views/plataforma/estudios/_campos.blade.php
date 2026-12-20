@php
    $input = 'w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-brand-400';
@endphp
<div>
    <label for="nombre" class="block text-sm font-medium text-gray-700 mb-1">Nombre *</label>
    <input type="text" name="nombre" id="nombre" value="{{ old('nombre', $estudio?->nombre) }}" required class="{{ $input }}">
    @error('nombre')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
</div>
<div>
    <label for="slug" class="block text-sm font-medium text-gray-700 mb-1">Código *</label>
    <div class="flex items-center gap-2">
        <span class="text-sm text-gray-400">/e/</span>
        <input type="text" name="slug" id="slug" value="{{ old('slug', $estudio?->slug) }}" required
               pattern="[a-z0-9]+(-[a-z0-9]+)*" placeholder="perez-asociados" class="{{ $input }}">
    </div>
    <p class="text-xs text-gray-400 mt-1">
        Minúsculas, números y guiones. Es la dirección donde entran los clientes del estudio.
        @if($estudio) Si lo cambiás, los enlaces que ya se enviaron dejan de funcionar. @endif
    </p>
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
