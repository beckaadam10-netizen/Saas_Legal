<x-guest-layout>
    @push('head')
        <meta name="robots" content="noindex">
        <meta name="referrer" content="same-origin">
    @endpush

    @if(! $usuario)
        <h2 class="text-lg font-semibold text-gray-800">Este enlace ya no sirve</h2>
        <p class="text-sm text-gray-600 mt-2">
            Venció o ya fue usado. Pedile uno nuevo a tu estudio. Si ya elegiste tu contraseña, podés iniciar sesión.
        </p>
        <a href="{{ route('portal.login') }}" class="inline-block mt-4 text-sm text-gray-600 hover:text-gray-900 underline">Iniciar sesión</a>
    @else
        <h2 class="text-lg font-semibold text-gray-800">Hola, {{ $usuario->name }}</h2>
        <p class="text-sm text-gray-600 mt-1 mb-4">Elegí una contraseña para ver tus trámites y expedientes. Vas a entrar con tu C.I/NIT y esta contraseña.</p>

        <form method="POST" action="{{ route('portal.acceso', ['token' => $token]) }}">
            @csrf
            <div>
                <x-input-label for="password" value="Contraseña (mínimo 8 caracteres)" />
                <x-text-input id="password" class="block mt-1 w-full" type="password" name="password" required minlength="8" autofocus autocomplete="new-password" />
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>
            <div class="mt-4">
                <x-input-label for="password_confirmation" value="Repetí la contraseña" />
                <x-text-input id="password_confirmation" class="block mt-1 w-full" type="password" name="password_confirmation" required autocomplete="new-password" />
            </div>
            <div class="flex justify-end mt-4">
                <x-primary-button>Guardar contraseña</x-primary-button>
            </div>
        </form>
    @endif
</x-guest-layout>
