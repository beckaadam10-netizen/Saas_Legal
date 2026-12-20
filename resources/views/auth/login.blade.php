<x-guest-layout>
    {{-- Es la portada pública del sitio: descripción y datos estructurados para buscadores y agentes de IA. --}}
    @push('head')
        @php
            $portal = \App\Support\EstudioActual::get();
            $descripcion = 'Seguimiento de trámites y expedientes de Metaline Legal: consultá el avance de tu caso, las actuaciones registradas y el estado de cuenta.';
            $sitio = url('/');
            $datosEstructurados = [
                '@context' => 'https://schema.org',
                '@graph' => [
                    [
                        '@type' => 'Organization',
                        '@id' => $sitio.'#organizacion',
                        'name' => 'Metaline Legal',
                        'url' => $sitio,
                        'logo' => asset('imagen/logo-icono.png').'?v=2',
                    ],
                    [
                        '@type' => 'WebSite',
                        'name' => 'Metaline Legal',
                        'url' => $sitio,
                        'inLanguage' => 'es',
                        'publisher' => ['@id' => $sitio.'#organizacion'],
                    ],
                    [
                        '@type' => 'WebApplication',
                        'name' => 'Seguimiento de trámites y expedientes',
                        'url' => route('rastreo.elegir'),
                        'description' => $descripcion,
                        'applicationCategory' => 'BusinessApplication',
                        'operatingSystem' => 'Web',
                        'provider' => ['@id' => $sitio.'#organizacion'],
                    ],
                ],
            ];
        @endphp
        <meta name="description" content="{{ $descripcion }}">
        <link rel="canonical" href="{{ $portal ? route('portal.login') : route('login') }}">
        <script type="application/ld+json">{!! json_encode($datosEstructurados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @endpush

    @if($estudioImpago = session('pagar_estudio_id') ? \App\Models\Estudio::find(session('pagar_estudio_id')) : null)
    <div class="mb-6 pb-6 border-b">
        <h2 class="text-center font-semibold text-gray-800">{{ $estudioImpago->nombre }}: cuenta suspendida</h2>
        <p class="text-center text-sm text-gray-600 mt-1">La mensualidad venció el {{ $estudioImpago->vence_el?->format('d/m/Y') }}. Tus datos están guardados: se reactiva al confirmar el pago.</p>
        @if($estudioImpago->avisoDePago()?->estado === 'pendiente')
        <p class="text-center text-sm font-medium text-green-700 mt-3">Ya avisaste tu pago: lo estamos revisando.</p>
        @endif
        <p class="text-center mt-3">
            <button type="button" onclick="document.getElementById('ventana-pago').showModal()" class="text-sm font-semibold text-brand-600 underline"><i class="fas fa-qrcode"></i> Ver QR para pagar</button>
        </p>
        @include('partials.ventana-pago', ['estudio' => $estudioImpago, 'abierta' => $estudioImpago->avisoDePago()?->estado !== 'pendiente'])
    </div>
    @endif

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ $portal ? route('portal.login') : route('login') }}">
        @csrf

        <!-- Email o Nombre/DNI -->
        <div>
            <x-input-label for="email" :value="$portal ? 'C.I/NIT (clientes) o email (personal)' : 'Email'" />
            <x-text-input id="email" class="block mt-1 w-full" type="text" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4" x-data="{ mostrar: false }">
            <x-input-label for="password" value="Contraseña" />

            <div class="relative">
                <x-text-input id="password" class="block mt-1 w-full pr-10"
                                type="password"
                                x-bind:type="mostrar ? 'text' : 'password'"
                                name="password"
                                required autocomplete="current-password" />

                <button type="button" @click="mostrar = !mostrar"
                        class="absolute inset-y-0 right-0 mt-1 flex items-center pr-3 text-gray-400 hover:text-gray-600">
                    <i class="fas" :class="mostrar ? 'fa-eye-slash' : 'fa-eye'"></i>
                </button>
            </div>

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="block mt-4">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded border-gray-300 text-brand-600 shadow-sm focus:ring-brand-500" name="remember">
                <span class="ms-2 text-sm text-gray-600">Recordarme</span>
            </label>
        </div>

        <div class="flex items-center justify-center mt-4">
            <x-primary-button>
                Iniciar sesión
            </x-primary-button>
        </div>
    </form>

    <div class="mt-6 pt-4 border-t text-center">
        @if($portal)
        <p class="text-xs text-gray-500 mb-3">¿Es tu primera vez o te olvidaste la contraseña? Pedile a tu estudio un enlace de acceso.</p>
        @endif
        <a href="{{ $portal ? route('rastreo.index') : route('rastreo.elegir') }}" class="text-sm text-gray-600 hover:text-gray-900 underline">
            ¿Querés consultar el estado de tu trámite sin iniciar sesión?
        </a>
    </div>

    {{-- WebMCP: los agentes del navegador pueden ir a la consulta pública. Sin soporte del navegador no hace nada. --}}
    <script>
        if (navigator.modelContext?.registerTool) {
            Promise.resolve().then(() => navigator.modelContext.registerTool({
                name: 'abrir_consulta_de_tramite',
                description: 'Abre la página pública para consultar el estado de un trámite o expediente sin iniciar sesión.',
                inputSchema: { type: 'object', properties: {} },
                execute: async () => {
                    window.location.assign(@json($portal ? route('rastreo.index') : route('rastreo.elegir')));
                    return { content: [{ type: 'text', text: 'Se abrió la consulta de trámites.' }] };
                },
            })).catch((error) => console.warn('No se pudo registrar WebMCP:', error));
        }
    </script>
</x-guest-layout>
