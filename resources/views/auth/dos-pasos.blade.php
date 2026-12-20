<x-guest-layout>
    <h2 class="text-lg font-semibold text-gray-800">Verificación en dos pasos</h2>
    <p class="text-sm text-gray-600 mt-1 mb-4">Abrí la aplicación de tu teléfono e ingresá el código de 6 números. Si no la tenés, usá uno de tus códigos de recuperación.</p>

    <form method="POST" action="{{ route('dos-pasos') }}">
        @csrf
        <x-input-label for="codigo" value="Código" />
        <x-text-input id="codigo" class="block mt-1 w-full" type="text" name="codigo" required autofocus autocomplete="one-time-code" maxlength="20" />
        <x-input-error :messages="$errors->get('codigo')" class="mt-2" />
        <div class="flex justify-end mt-4"><x-primary-button>Verificar</x-primary-button></div>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-4">
        @csrf
        <button type="submit" class="text-sm text-gray-600 hover:text-gray-900 underline">Cancelar</button>
    </form>
</x-guest-layout>
