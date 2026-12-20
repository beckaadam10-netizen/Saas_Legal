<x-guest-layout>
    <h2 class="text-lg font-semibold text-gray-800">Consultá tu trámite</h2>
    <p class="text-sm text-gray-600 mt-1 mb-4">
        Ingresá el código de tu estudio jurídico. Si no lo sabés, usá el enlace que te enviaron o pedíselo al estudio.
    </p>

    <form method="GET" action="{{ route('rastreo.elegir') }}">
        <x-input-label for="estudio" value="Código del estudio" />
        <x-text-input id="estudio" class="block mt-1 w-full" type="text" name="estudio" :value="request()->string('estudio')" required autofocus />
        @if($noEncontrado)
            <x-input-error messages="No encontramos un estudio con ese código." class="mt-2" />
        @endif

        <div class="flex items-center justify-between mt-4">
            <a href="{{ route('login') }}" class="text-sm text-gray-600 hover:text-gray-900 underline">Iniciar sesión</a>
            <x-primary-button>Continuar</x-primary-button>
        </div>
    </form>
</x-guest-layout>
