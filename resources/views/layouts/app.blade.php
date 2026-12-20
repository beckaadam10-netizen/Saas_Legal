<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Estudio Jurídico') | Sistema de Gestión</title>
    <link rel="icon" href="{{ asset('imagen/logo.png').'?v=2' }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                    },
                    colors: {
                        gray: { 800: '#333333', 900: '#333333' },
                        brand: {
                            50:  '#f9f3f5',
                            100: '#f0dfe3',
                            200: '#dfbfc7',
                            300: '#AEB0B4',
                            400: '#9c4a5e',
                            500: '#8a2a42',
                            600: '#6A0D25',
                            700: '#540a1d',
                            800: '#450617',
                            900: '#2B000B',
                        },
                    },
                },
            },
        };
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .sidebar-link.active {
            background-color: #6A0D25;
            color: #FFFFFF;
            font-weight: 600;
        }
        .sidebar-scroll {
            scrollbar-width: thin;
            scrollbar-color: #6A0D25 transparent;
        }
        .sidebar-scroll::-webkit-scrollbar {
            width: 6px;
        }
        .sidebar-scroll::-webkit-scrollbar-track {
            background: transparent;
        }
        .sidebar-scroll::-webkit-scrollbar-thumb {
            background-color: #6A0D25;
            border-radius: 9999px;
        }
        .sidebar-scroll::-webkit-scrollbar-thumb:hover {
            background-color: #AEB0B4;
        }

        /* Sidebar colapsable (rail de iconos) en escritorio. El texto se "apaga" con
           font-size:0 (así no hay que envolver cada label en un span aparte) y se
           restaura solo en los íconos. */
        #sidebar {
            width: 16rem;
            transition: width 0.2s ease-in-out;
        }
        body.sidebar-collapsed #sidebar {
            width: 5rem;
        }
        body.sidebar-collapsed #sidebar * {
            font-size: 0;
        }
        body.sidebar-collapsed #sidebar i {
            font-size: 1rem !important;
        }
        body.sidebar-collapsed #sidebar .sidebar-link {
            justify-content: center;
            gap: 0;
        }
        body.sidebar-collapsed #sidebar .sidebar-grouptitle {
            display: none;
        }
        body.sidebar-collapsed #sidebar [id^="grupo-"] {
            display: block !important;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            padding-top: 0.75rem;
            margin-top: 0.5rem;
        }
        #icono-colapsar-der {
            display: none;
        }
        body.sidebar-collapsed #icono-colapsar-izq {
            display: none;
        }
        body.sidebar-collapsed #icono-colapsar-der {
            display: inline-block;
        }
    </style>
</head>
<body class="bg-gray-100 font-sans {{ request()->cookie('sidebar_colapsado') === '1' ? 'sidebar-collapsed' : '' }}">

<div class="flex h-screen overflow-hidden">

    {{-- Overlay para cerrar el sidebar en mobile --}}
    <div id="sidebar-overlay" onclick="toggleSidebar()"
         class="hidden fixed inset-0 bg-black/50 z-30 lg:hidden"></div>

    {{-- ── Sidebar ── --}}
    <aside id="sidebar" class="w-64 bg-brand-900 text-white flex flex-col flex-shrink-0
        fixed inset-y-0 left-0 z-40 -translate-x-full transition-transform duration-200 ease-in-out
        lg:translate-x-0 lg:static">
        <div class="p-5 border-b border-brand-800 flex items-center gap-3">
            <img src="{{ asset('imagen/logo-icono.png').'?v=2' }}" alt="" class="h-11 w-11 object-contain flex-shrink-0 bg-white rounded-lg p-1">
            <div class="min-w-0">
                <h1 class="text-base font-bold leading-tight">
                    <span class="text-white">Metaline Legal</span>
                </h1>
                <p class="text-[11px] text-brand-300 mt-0.5 truncate">{{ auth()->user()->es_superadmin ? 'Panel de la plataforma' : $nombreEstudio }}</p>
            </div>
            <button type="button" onclick="toggleSidebar()" class="ml-auto text-brand-300 hover:text-white flex-shrink-0 lg:hidden">
                <i class="fas fa-xmark text-lg"></i>
            </button>
            <button type="button" onclick="toggleSidebarCollapse()" title="Colapsar menú"
                    class="hidden lg:flex ml-auto text-brand-300 hover:text-white flex-shrink-0">
                <i id="icono-colapsar-izq" class="fas fa-angles-left"></i>
                <i id="icono-colapsar-der" class="fas fa-angles-right"></i>
            </button>
        </div>

        @php
            $abiertoTramites    = request()->routeIs(['clientes.*', 'abogados.*', 'expedientes.*', 'tramites.*', 'gastos-cobros.*']);
            $abiertoSeguimiento = request()->routeIs(['seguimientos.*', 'audiencias.*', 'documentos.*']);
            $abiertoParametros  = request()->routeIs(['parametros.*', 'administracion.*', 'bitacora.*']);
            $abiertoReportes    = request()->routeIs('reportes.*');

            $u = auth()->user();
            $vDashboard     = $u->puede('dashboard');
            $vClientes      = $u->puede('clientes');
            $vAbogados      = $u->puede('abogados');
            $vExpedientes   = $u->puede('expedientes');
            $vTramites      = $u->puede('tramites');
            $vGastosCobros  = $u->puede('gastos_cobros');
            $vSeguimientos  = $u->puede('seguimientos');
            $vHistorialRevision = $u->puede('historial_revision');
            $vAudiencias    = $u->puede('audiencias');
            $vParametros    = $u->puede('parametros');
            $vAdministracion= $u->puede('administracion');
            $vBitacora      = $u->puede('bitacora');
            $vReportes      = $u->puede('reportes');
            $vReportesPasantes = $u->puede('reportes', 'pasantes');
        @endphp

        <nav class="flex-1 p-4 space-y-1 overflow-y-auto sidebar-scroll">
            @if($u->es_superadmin)
            <a href="{{ route('plataforma.estudios.index') }}" title="Estudios"
               class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-stone-300 hover:bg-brand-800 hover:text-white transition {{ request()->routeIs('plataforma.estudios.*') ? 'active' : '' }}">
                <i class="fas fa-building-columns w-5 text-center"></i> Estudios
                @if($avisosPago = \App\Models\NotificacionPago::pendientes()->count())
                <span class="ml-auto bg-amber-400 text-gray-900 text-xs font-bold rounded-full px-2 py-0.5" title="Pagos por confirmar">{{ $avisosPago }}</span>
                @endif
            </a>
            <a href="{{ route('plataforma.planes.index') }}" title="Planes"
               class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-stone-300 hover:bg-brand-800 hover:text-white transition {{ request()->routeIs('plataforma.planes.*') ? 'active' : '' }}">
                <i class="fas fa-layer-group w-5 text-center"></i> Planes
            </a>
            <a href="{{ route('plataforma.ingresos') }}" title="Ingresos"
               class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-stone-300 hover:bg-brand-800 hover:text-white transition {{ request()->routeIs('plataforma.ingresos') ? 'active' : '' }}">
                <i class="fas fa-chart-column w-5 text-center"></i> Ingresos
            </a>
            <a href="{{ route('plataforma.cobro.edit') }}" title="QR de cobro"
               class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-stone-300 hover:bg-brand-800 hover:text-white transition {{ request()->routeIs('plataforma.cobro.*') ? 'active' : '' }}">
                <i class="fas fa-qrcode w-5 text-center"></i> QR de cobro
            </a>
            <a href="{{ route('respaldos.index') }}" title="Respaldos"
               class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-stone-300 hover:bg-brand-800 hover:text-white transition {{ request()->routeIs('respaldos.*') ? 'active' : '' }}">
                <i class="fas fa-database w-5 text-center"></i> Respaldos
            </a>
            <a href="{{ route('plataforma.registro') }}" title="Registro"
               class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-stone-300 hover:bg-brand-800 hover:text-white transition {{ request()->routeIs('plataforma.registro') ? 'active' : '' }}">
                <i class="fas fa-clipboard-list w-5 text-center"></i> Registro
            </a>
            <a href="{{ route('plataforma.seguridad') }}" title="Seguridad"
               class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-stone-300 hover:bg-brand-800 hover:text-white transition {{ request()->routeIs('plataforma.seguridad') ? 'active' : '' }}">
                <i class="fas fa-shield-halved w-5 text-center"></i> Seguridad
            </a>
            @endif

            @if($vDashboard)
            <a href="{{ route('dashboard') }}" title="Panel de Control"
               class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-stone-300 hover:bg-brand-800 hover:text-white transition {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i class="fas fa-chart-pie w-5 text-center"></i> Panel de Control
            </a>
            @endif

            @if(\App\Services\AgendaRecordatorios::puedeVer($u))
            @php
                // Vencido, hoy o mañana.
                $urgentes = app(\App\Services\AgendaRecordatorios::class)->para($u, 1)->count();
            @endphp
            <a href="{{ route('recordatorios.index') }}" title="Recordatorios"
               class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-stone-300 hover:bg-brand-800 hover:text-white transition {{ request()->routeIs('recordatorios.*') ? 'active' : '' }}">
                <i class="fas fa-bell w-5 text-center"></i> Recordatorios
                @if($urgentes)
                <span class="ml-auto bg-amber-400 text-gray-900 text-xs font-bold rounded-full px-2 py-0.5" title="Vencidos, de hoy o de mañana">{{ $urgentes }}</span>
                @endif
            </a>
            @endif

            @if($vClientes || $vAbogados || $vExpedientes || $vTramites || $vGastosCobros)
            <div class="pt-3 sidebar-grouptitle">
                <button type="button" onclick="toggleGrupo('tramites')"
                        class="w-full flex items-center justify-between px-3 py-1 text-xs uppercase text-brand-300 font-semibold tracking-wider hover:text-white transition">
                    <span>GESTION DE TRAMITES</span>
                    <i id="chevron-tramites" class="fas fa-chevron-down text-[10px] transition-transform {{ $abiertoTramites ? 'rotate-180' : '' }}"></i>
                </button>
            </div>

            <div id="grupo-tramites" class="space-y-1 {{ $abiertoTramites ? '' : 'hidden' }}">
                @if($vClientes)
                <a href="{{ route('clientes.index') }}" title="Clientes"
                   class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-stone-300 hover:bg-brand-800 hover:text-white transition {{ request()->routeIs('clientes.*') ? 'active' : '' }}">
                    <i class="fas fa-users w-5 text-center"></i> Clientes
                </a>
                @endif

                @if($vAbogados)
                <a href="{{ route('abogados.index') }}" title="Abogados"
                   class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-stone-300 hover:bg-brand-800 hover:text-white transition {{ request()->routeIs('abogados.*') ? 'active' : '' }}">
                    <i class="fas fa-user-tie w-5 text-center"></i> Abogados
                </a>
                @endif

                @if($vExpedientes)
                <a href="{{ route('expedientes.index') }}" title="Expedientes"
                   class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-stone-300 hover:bg-brand-800 hover:text-white transition {{ request()->routeIs('expedientes.*') ? 'active' : '' }}">
                    <i class="fas fa-folder-open w-5 text-center"></i> Expedientes
                </a>
                @endif

                @if($vTramites)
                <a href="{{ route('tramites.index') }}" title="Trámites"
                   class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-stone-300 hover:bg-brand-800 hover:text-white transition {{ request()->routeIs('tramites.*') ? 'active' : '' }}">
                    <i class="fas fa-file-circle-check w-5 text-center"></i> Trámites
                </a>
                @endif

                @if($vGastosCobros)
                <a href="{{ route('gastos-cobros.index') }}" title="Gastos y Cobros"
                   class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-stone-300 hover:bg-brand-800 hover:text-white transition {{ request()->routeIs('gastos-cobros.*') ? 'active' : '' }}">
                    <i class="fas fa-hand-holding-dollar w-5 text-center"></i> Gastos y Cobros
                </a>
                @endif
            </div>
            @endif

            @if($vSeguimientos || $vAudiencias || $vHistorialRevision)
            <div class="pt-3 sidebar-grouptitle">
                <button type="button" onclick="toggleGrupo('seguimiento')"
                        class="w-full flex items-center justify-between px-3 py-1 text-xs uppercase text-brand-300 font-semibold tracking-wider hover:text-white transition">
                    <span>SEGUIMIENTO</span>
                    <i id="chevron-seguimiento" class="fas fa-chevron-down text-[10px] transition-transform {{ $abiertoSeguimiento ? 'rotate-180' : '' }}"></i>
                </button>
            </div>

            <div id="grupo-seguimiento" class="space-y-1 {{ $abiertoSeguimiento ? '' : 'hidden' }}">
                @if($vSeguimientos)
                <a href="{{ route('seguimientos.index') }}" title="Seguimientos"
                   class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-stone-300 hover:bg-brand-800 hover:text-white transition {{ request()->routeIs('seguimientos.*') ? 'active' : '' }}">
                    <i class="fas fa-list-check w-5 text-center"></i> Seguimientos
                </a>
                @endif

                @if($vAudiencias)
                <a href="{{ route('audiencias.index') }}" title="Audiencias"
                   class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-stone-300 hover:bg-brand-800 hover:text-white transition {{ request()->routeIs('audiencias.*') ? 'active' : '' }}">
                    <i class="fas fa-gavel w-5 text-center"></i> Audiencias
                </a>
                @endif

                @if($vHistorialRevision)
                <a href="{{ route('historial-revision.index') }}" title="Historial de Revisión"
                   class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-stone-300 hover:bg-brand-800 hover:text-white transition {{ request()->routeIs('historial-revision.*') ? 'active' : '' }}">
                    <i class="fas fa-clipboard-check w-5 text-center"></i> Historial de Revisión
                </a>
                @endif

                @if($vSeguimientos)
                <a href="{{ route('documentos.index') }}" title="Documentos"
                   class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-stone-300 hover:bg-brand-800 hover:text-white transition {{ request()->routeIs('documentos.*') ? 'active' : '' }}">
                    <i class="fas fa-folder-open w-5 text-center"></i> Documentos
                </a>
                @endif
            </div>
            @endif

            @if($vParametros || $vAdministracion || $vBitacora)
            <div class="pt-3 sidebar-grouptitle">
                <button type="button" onclick="toggleGrupo('parametros')"
                        class="w-full flex items-center justify-between px-3 py-1 text-xs uppercase text-brand-300 font-semibold tracking-wider hover:text-white transition">
                    <span>PARAMETROS</span>
                    <i id="chevron-parametros" class="fas fa-chevron-down text-[10px] transition-transform {{ $abiertoParametros ? 'rotate-180' : '' }}"></i>
                </button>
            </div>

            <div id="grupo-parametros" class="space-y-1 {{ $abiertoParametros ? '' : 'hidden' }}">
                @if($vParametros)
                <a href="{{ route('parametros.index') }}" title="Gestion de Tipos"
                   class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-stone-300 hover:bg-brand-800 hover:text-white transition {{ request()->routeIs('parametros.*') ? 'active' : '' }}">
                    <i class="fas fa-sliders w-5 text-center"></i> Gestion de Tipos
                </a>
                @endif

                @if($vAdministracion)
                <a href="{{ route('administracion.index') }}" title="Administración"
                   class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-stone-300 hover:bg-brand-800 hover:text-white transition {{ request()->routeIs('administracion.*') ? 'active' : '' }}">
                    <i class="fas fa-user-shield w-5 text-center"></i> Administración
                </a>
                @endif

                @if($vBitacora)
                <a href="{{ route('bitacora.index') }}" title="Bitácora"
                   class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-stone-300 hover:bg-brand-800 hover:text-white transition {{ request()->routeIs('bitacora.*') ? 'active' : '' }}">
                    <i class="fas fa-clipboard-list w-5 text-center"></i> Bitácora
                </a>
                @endif
            </div>
            @endif

            @if($vReportes || $vReportesPasantes)
            <div class="pt-3 sidebar-grouptitle">
                <button type="button" onclick="toggleGrupo('reportes')"
                        class="w-full flex items-center justify-between px-3 py-1 text-xs uppercase text-brand-300 font-semibold tracking-wider hover:text-white transition">
                    <span>REPORTES</span>
                    <i id="chevron-reportes" class="fas fa-chevron-down text-[10px] transition-transform {{ $abiertoReportes ? 'rotate-180' : '' }}"></i>
                </button>
            </div>

            <div id="grupo-reportes" class="space-y-1 {{ $abiertoReportes ? '' : 'hidden' }}">
                @if($vReportes)
                <a href="{{ route('reportes.clientes') }}" title="Reporte de Clientes"
                   class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-stone-300 hover:bg-brand-800 hover:text-white transition {{ request()->routeIs('reportes.clientes') ? 'active' : '' }}">
                    <i class="fas fa-users w-5 text-center"></i> Reporte de Clientes
                </a>

                <a href="{{ route('reportes.expedientes') }}" title="Reporte de Expedientes"
                   class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-stone-300 hover:bg-brand-800 hover:text-white transition {{ request()->routeIs('reportes.expedientes') ? 'active' : '' }}">
                    <i class="fas fa-folder-open w-5 text-center"></i> Reporte de Expedientes
                </a>

                <a href="{{ route('reportes.tramites') }}" title="Reporte de Trámites"
                   class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-stone-300 hover:bg-brand-800 hover:text-white transition {{ request()->routeIs('reportes.tramites') ? 'active' : '' }}">
                    <i class="fas fa-file-circle-check w-5 text-center"></i> Reporte de Trámites
                </a>

                <a href="{{ route('reportes.gastos-cobros') }}" title="Reporte de Gastos y Cobros"
                   class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-stone-300 hover:bg-brand-800 hover:text-white transition {{ request()->routeIs('reportes.gastos-cobros') ? 'active' : '' }}">
                    <i class="fas fa-hand-holding-dollar w-5 text-center"></i> Reporte de Gastos y Cobros
                </a>
                @endif

                @if($vReportesPasantes)
                <a href="{{ route('reportes.pasantes') }}" title="Reporte Pasantes"
                   class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-stone-300 hover:bg-brand-800 hover:text-white transition {{ request()->routeIs('reportes.pasantes') ? 'active' : '' }}">
                    <i class="fas fa-user-graduate w-5 text-center"></i> Reporte Pasantes
                </a>
                @endif
            </div>
            @endif
        </nav>

        <div class="p-4 border-t border-brand-800">
            @if($u->esAdmin() && \App\Support\EstudioActual::get()?->vence_el)
            <button type="button" onclick="document.getElementById('ventana-pago').showModal()" title="Pagar mensualidad" class="text-xs text-brand-300 hover:text-white mb-2 block">
                <i class="fas fa-qrcode mr-1"></i> Pagar mensualidad
            </button>
            @endif
            <p class="text-xs text-brand-300">{{ auth()->user()->name ?? 'Usuario' }}</p>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="text-xs text-brand-300 hover:text-white mt-1">
                    <i class="fas fa-sign-out-alt mr-1"></i> Cerrar sesión
                </button>
            </form>
        </div>
    </aside>

    {{-- ── Contenido principal ── --}}
    <div class="flex-1 flex flex-col overflow-hidden">

        {{-- Header --}}
        <header class="bg-white shadow-sm px-4 sm:px-6 py-4 flex items-center justify-between gap-3 flex-wrap">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" onclick="toggleSidebar()" class="lg:hidden text-gray-500 hover:text-brand-700 flex-shrink-0">
                    <i class="fas fa-bars text-lg"></i>
                </button>
                <h2 class="text-lg sm:text-xl font-semibold text-gray-800 truncate">@yield('header', 'Panel')</h2>
            </div>
            <div class="flex items-center gap-2 sm:gap-3 flex-wrap justify-end">
                @yield('header-actions')
            </div>
        </header>

        {{-- Flash messages --}}
        <div class="px-6 pt-4">
            @include('layouts._aviso-mensualidad')
            @if(session('success'))
                <div class="bg-green-100 border border-green-400 text-green-800 px-4 py-3 rounded-lg mb-4 flex items-center justify-between gap-3 flex-wrap">
                    <span class="flex items-center gap-2"><i class="fas fa-check-circle"></i> {{ session('success') }}</span>
                    @if(session('whatsapp_url'))
                        <a href="{{ session('whatsapp_url') }}" target="_blank"
                           class="bg-[#25D366] hover:bg-[#1ebe57] text-white px-3 py-1.5 rounded-lg text-sm font-medium flex items-center gap-2 flex-shrink-0">
                            <i class="fab fa-whatsapp"></i> Abrir WhatsApp
                        </a>
                    @endif
                </div>
            @endif
            @if(session('error'))
                <div class="bg-red-100 border border-red-400 text-red-800 px-4 py-3 rounded-lg mb-4 flex items-center gap-2">
                    <i class="fas fa-exclamation-circle"></i> {{ session('error') }}
                </div>
            @endif
            @if($errors->any())
                <div class="bg-red-100 border border-red-400 text-red-800 px-4 py-3 rounded-lg mb-4">
                    <p class="font-semibold"><i class="fas fa-exclamation-triangle"></i> Errores de validación:</p>
                    <ul class="list-disc list-inside mt-1 text-sm">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        {{-- Main content --}}
        <main class="flex-1 overflow-y-auto p-6">
            @yield('content')
        </main>
    </div>
</div>

@if(auth()->user()->esAdmin() && \App\Support\EstudioActual::get()?->vence_el)
    @include('partials.ventana-pago', ['estudio' => \App\Support\EstudioActual::get()])
@endif

{{-- Modal genérico: vista previa del mensaje de WhatsApp antes de enviar --}}
<div id="modal-previa-whatsapp" class="hidden fixed inset-0 z-[60] overflow-y-auto">
    <div class="fixed inset-0 bg-black/60" onclick="cerrarModal('modal-previa-whatsapp')"></div>
    <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative bg-white rounded-xl shadow-lg w-full max-w-md">
            <div class="flex items-center justify-between px-6 py-4 border-b">
                <h3 class="font-semibold text-gray-800 text-lg flex items-center gap-2">
                    <i class="fab fa-whatsapp text-emerald-600"></i> Notificar al cliente
                </h3>
                <button type="button" onclick="cerrarModal('modal-previa-whatsapp')" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>
            <div class="p-6 space-y-4">
                <p class="text-sm text-gray-500">Se enviará este mensaje por WhatsApp:</p>
                <p id="previa-whatsapp-texto" class="text-sm text-gray-800 bg-gray-50 rounded-lg p-3 whitespace-pre-line border max-h-56 overflow-y-auto"></p>
                <div class="flex gap-3 pt-2">
                    <button type="button" onclick="confirmarEnvioWhatsapp()"
                            class="bg-[#25D366] hover:bg-[#1ebe57] text-white px-5 py-2 rounded-lg font-medium flex items-center gap-2">
                        <i class="fab fa-whatsapp"></i> Enviar
                    </button>
                    <button type="button" onclick="cerrarModal('modal-previa-whatsapp')"
                            class="text-gray-600 hover:text-gray-800 px-4 py-2 rounded-lg border hover:bg-gray-50">
                        Cancelar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal genérico: alta rápida de un catálogo (solo nombre) desde cualquier <select>,
     sin salir del formulario actual. Lo reconfigura abrirAltaRapida() antes de mostrarlo. --}}
<div id="modal-alta-rapida" class="hidden fixed inset-0 z-[70] overflow-y-auto">
    <div class="fixed inset-0 bg-black/50" onclick="cerrarModal('modal-alta-rapida')"></div>
    <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative bg-white rounded-xl shadow-lg w-full max-w-sm">
            <div class="flex items-center justify-between px-6 py-4 border-b">
                <h3 id="alta-rapida-titulo" class="font-semibold text-gray-800 text-lg">Nuevo registro</h3>
                <button type="button" onclick="cerrarModal('modal-alta-rapida')" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>
            <div class="p-6 space-y-4">
                <div>
                    <label id="alta-rapida-label" class="block text-sm font-medium text-gray-700 mb-1">Nombre *</label>
                    <input type="text" id="alta-rapida-input" onkeydown="if(event.key==='Enter'){event.preventDefault();guardarAltaRapida();}"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-brand-400">
                    <p id="alta-rapida-error" class="text-xs text-red-600 mt-1 hidden"></p>
                </div>
                <div class="flex gap-3">
                    <button type="button" onclick="guardarAltaRapida()"
                            class="bg-brand-600 hover:bg-brand-700 text-white px-4 py-2 rounded-lg text-sm font-medium">
                        Guardar
                    </button>
                    <button type="button" onclick="cerrarModal('modal-alta-rapida')"
                            class="text-gray-600 hover:text-gray-800 px-4 py-2 rounded-lg border hover:bg-gray-50 text-sm">
                        Cancelar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal genérico: alta rápida de un Cliente (persona física o jurídica) desde cualquier <select>. --}}
<div id="modal-cliente-rapido" class="hidden fixed inset-0 z-[70] overflow-y-auto">
    <div class="fixed inset-0 bg-black/50" onclick="cerrarModal('modal-cliente-rapido')"></div>
    <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative bg-white rounded-xl shadow-lg w-full max-w-md">
            <div class="flex items-center justify-between px-6 py-4 border-b">
                <h3 class="font-semibold text-gray-800 text-lg">Nuevo cliente</h3>
                <button type="button" onclick="cerrarModal('modal-cliente-rapido')" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>
            <div class="p-6 space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Tipo de cliente *</label>
                        <select id="cliente-rapido-tipo" onchange="toggleClienteRapidoTipo()"
                                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-brand-400">
                            <option value="persona_fisica">Persona Física</option>
                            <option value="persona_juridica">Persona Jurídica</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">C.I/NIT *</label>
                        <input type="text" id="cliente-rapido-dni"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-brand-400">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nombre *</label>
                        <input type="text" id="cliente-rapido-nombre"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-brand-400">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Apellido *</label>
                        <input type="text" id="cliente-rapido-apellido"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-brand-400">
                    </div>
                </div>
                <div id="cliente-rapido-juridica" class="hidden">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Razón Social *</label>
                    <input type="text" id="cliente-rapido-razon-social"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-brand-400">
                </div>
                <p id="cliente-rapido-error" class="text-xs text-red-600 hidden"></p>
                <div class="flex gap-3 pt-2">
                    <button type="button" onclick="guardarClienteRapido()"
                            class="bg-brand-600 hover:bg-brand-700 text-white px-4 py-2 rounded-lg text-sm font-medium">
                        Guardar
                    </button>
                    <button type="button" onclick="cerrarModal('modal-cliente-rapido')"
                            class="text-gray-600 hover:text-gray-800 px-4 py-2 rounded-lg border hover:bg-gray-50 text-sm">
                        Cancelar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Vista previa de WhatsApp: muestra el mensaje antes de enviarlo y, al confirmar,
    // abre WhatsApp (clic directo del usuario, no bloqueado) y recién ahí somete el formulario.
    let formWhatsappPendiente = null;
    let urlWhatsappPendiente = null;

    function mostrarPreviaWhatsapp(form, texto, telefono) {
        document.getElementById('previa-whatsapp-texto').textContent = texto;
        formWhatsappPendiente = form;
        urlWhatsappPendiente = 'https://wa.me/' + telefono + '?text=' + encodeURIComponent(texto);
        abrirModal('modal-previa-whatsapp');
    }

    function confirmarEnvioWhatsapp() {
        if (urlWhatsappPendiente) {
            window.open(urlWhatsappPendiente, '_blank');
        }
        cerrarModal('modal-previa-whatsapp');
        if (formWhatsappPendiente) {
            formWhatsappPendiente.dataset.whatsappConfirmado = '1';
            formWhatsappPendiente.requestSubmit();
        }
    }
</script>

<script>
    // Helper genérico de modales flotantes, usado por los formularios de crear/editar.
    function abrirModal(id) {
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }

    function cerrarModal(id) {
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        document.querySelectorAll('[id^="modal-"]:not(.hidden)').forEach(function (modal) {
            modal.classList.add('hidden');
        });
        document.body.classList.remove('overflow-hidden');
    });

    // Alta rápida genérica: botón "+" junto a un <select> que crea un registro simple
    // (un solo campo "nombre") en otro módulo sin salir del formulario actual.
    // Uso: abrirAltaRapida({ titulo, etiqueta, placeholder, url, selectId, campo })
    let altaRapidaConfig = null;

    function abrirAltaRapida(config) {
        altaRapidaConfig = config;
        document.getElementById('alta-rapida-titulo').textContent = config.titulo || 'Nuevo registro';
        document.getElementById('alta-rapida-label').textContent = (config.etiqueta || 'Nombre') + ' *';
        const input = document.getElementById('alta-rapida-input');
        input.value = '';
        input.placeholder = config.placeholder || '';
        document.getElementById('alta-rapida-error').classList.add('hidden');
        abrirModal('modal-alta-rapida');
        setTimeout(() => input.focus(), 50);
    }

    function guardarAltaRapida() {
        if (!altaRapidaConfig) return;
        const { url, campo, selectId } = altaRapidaConfig;
        const nombreCampo = campo || 'nombre';
        const input = document.getElementById('alta-rapida-input');
        const error = document.getElementById('alta-rapida-error');
        const valor = input.value.trim();

        error.classList.add('hidden');
        if (!valor) {
            error.textContent = 'Este campo es obligatorio.';
            error.classList.remove('hidden');
            return;
        }

        fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify({ [nombreCampo]: valor }),
        })
            .then(async (res) => {
                const body = await res.json();
                if (!res.ok) {
                    const primerError = body.errors ? Object.values(body.errors)[0][0] : null;
                    throw new Error(primerError ?? 'No se pudo guardar.');
                }
                return body;
            })
            .then((registro) => {
                const select = document.getElementById(selectId);
                if (select) {
                    select.add(new Option(registro[nombreCampo], registro.id, true, true));
                    select.dispatchEvent(new Event('change'));
                }
                cerrarModal('modal-alta-rapida');
                altaRapidaConfig = null;
            })
            .catch((err) => {
                error.textContent = err.message;
                error.classList.remove('hidden');
            });
    }

    // Alta rápida de Cliente (persona física o jurídica) desde cualquier <select name="cliente_id">.
    let clienteRapidoSelectId = null;

    function abrirClienteRapido(selectId) {
        clienteRapidoSelectId = selectId;
        document.getElementById('cliente-rapido-tipo').value = 'persona_fisica';
        ['cliente-rapido-dni', 'cliente-rapido-nombre', 'cliente-rapido-apellido', 'cliente-rapido-razon-social']
            .forEach((id) => { document.getElementById(id).value = ''; });
        document.getElementById('cliente-rapido-error').classList.add('hidden');
        toggleClienteRapidoTipo();
        abrirModal('modal-cliente-rapido');
    }

    function toggleClienteRapidoTipo() {
        const esJuridica = document.getElementById('cliente-rapido-tipo').value === 'persona_juridica';
        document.getElementById('cliente-rapido-juridica').classList.toggle('hidden', !esJuridica);
    }

    function guardarClienteRapido() {
        const error = document.getElementById('cliente-rapido-error');
        error.classList.add('hidden');

        const payload = {
            tipo:         document.getElementById('cliente-rapido-tipo').value,
            dni:          document.getElementById('cliente-rapido-dni').value.trim(),
            nombre:       document.getElementById('cliente-rapido-nombre').value.trim(),
            apellido:     document.getElementById('cliente-rapido-apellido').value.trim(),
            razon_social: document.getElementById('cliente-rapido-razon-social').value.trim(),
        };

        fetch('{{ route('clientes.store') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify(payload),
        })
            .then(async (res) => {
                const body = await res.json();
                if (!res.ok) {
                    const primerError = body.errors ? Object.values(body.errors)[0][0] : null;
                    throw new Error(primerError ?? 'No se pudo guardar el cliente.');
                }
                return body;
            })
            .then((cliente) => {
                const select = document.getElementById(clienteRapidoSelectId);
                if (select) {
                    const opcion = new Option(cliente.nombre_completo, cliente.id, true, true);
                    opcion.dataset.tipo = cliente.tipo;
                    select.add(opcion);
                    select.dispatchEvent(new Event('change'));
                }
                cerrarModal('modal-cliente-rapido');
            })
            .catch((err) => {
                error.textContent = err.message;
                error.classList.remove('hidden');
            });
    }

    // Sidebar off-canvas en mobile (hamburguesa).
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('-translate-x-full');
        document.getElementById('sidebar-overlay').classList.toggle('hidden');
    }

    // Grupos desplegables del sidebar (Gestión de Trámites, Parámetros, Reportes).
    function toggleGrupo(key) {
        const grupo = document.getElementById('grupo-' + key);
        const chevron = document.getElementById('chevron-' + key);
        if (!grupo) return;
        grupo.classList.toggle('hidden');
        if (chevron) chevron.classList.toggle('rotate-180');
    }

    // Sidebar colapsable en escritorio (rail de iconos). El estado se guarda en una
    // cookie (no localStorage) para que el propio servidor pueda renderizar la clase
    // correcta desde el primer HTML y no haya parpadeo al cargar la página.
    function toggleSidebarCollapse() {
        const colapsado = document.body.classList.toggle('sidebar-collapsed');
        document.cookie = 'sidebar_colapsado=' + (colapsado ? '1' : '0') + ';path=/;max-age=31536000;samesite=lax';
    }

    // Búsqueda en vivo genérica: reemplaza solo un contenedor de resultados por
    // fetch(), sin recargar la página (evita perder foco/scroll). El controlador
    // debe devolver, cuando la petición trae el header X-Requested-With, solo el
    // fragmento de resultados (misma vista parcial que usa la carga normal).
    function iniciarBusquedaEnVivo({ input, contenedor, url, delay = 300 }) {
        const inputEl = document.querySelector(input);
        const contenedorEl = document.getElementById(contenedor);
        if (!inputEl || !contenedorEl) return;

        let timeout = null;
        let controller = null;

        function cargar(destino) {
            if (controller) controller.abort();
            controller = new AbortController();
            fetch(destino, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, signal: controller.signal })
                .then(r => r.text())
                .then(html => {
                    contenedorEl.innerHTML = html;
                    history.replaceState(null, '', destino);
                    // innerHTML no ejecuta los <script> que traiga el fragmento (ej. los que
                    // inicializan el estado de cada modal por fila); hay que recrearlos a mano.
                    contenedorEl.querySelectorAll('script').forEach((scriptViejo) => {
                        const scriptNuevo = document.createElement('script');
                        scriptNuevo.textContent = scriptViejo.textContent;
                        scriptViejo.replaceWith(scriptNuevo);
                    });
                })
                .catch(err => { if (err.name !== 'AbortError') console.error(err); });
        }

        inputEl.addEventListener('input', () => {
            clearTimeout(timeout);
            timeout = setTimeout(() => {
                const params = new URLSearchParams(window.location.search);
                params.set('buscar', inputEl.value);
                params.delete('page');
                cargar(url + '?' + params.toString());
            }, delay);
        });

        // Los links de paginación (dentro de un <nav>, como los genera Laravel) se
        // cargan en vivo también, sin recargar la página.
        contenedorEl.addEventListener('click', (e) => {
            const link = e.target.closest('a');
            if (!link || !link.closest('nav')) return;
            e.preventDefault();
            cargar(link.href);
        });
    }

    // Bloqueo genérico de doble envío: al mandar cualquier formulario del sistema,
    // deshabilita el botón que lo disparó y le pone "Espere por favor..." para que un
    // doble clic (o un click mientras la página todavía está guardando) no vuelva a
    // mandar el mismo formulario dos veces. Si un onsubmit inline (ej. confirm()) ya
    // canceló el envío, e.defaultPrevented es true y no se toca el botón. Los formularios
    // que arman su propio envío por fetch()/AJAX ya hacen su propio preventDefault(), así
    // que tampoco caen acá — solo aplica a envíos reales de formulario.
    document.addEventListener('submit', (e) => {
        if (e.defaultPrevented) return;

        const boton = e.submitter;
        if (!boton || boton.disabled) return;

        boton.disabled = true;
        boton.dataset.textoOriginalEnvio = boton.innerHTML;
        boton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Espere por favor...';
    });

    // Formularios con archivos adjuntos: se envían por XHR para mostrar una barra de
    // carga con el porcentaje subido. El servidor (middleware RedireccionSubidaConProgreso)
    // contesta la redirección como JSON y acá se navega a ese destino, así los mensajes
    // flash y los errores de validación se siguen viendo igual que en un envío normal.
    // Corre después del bloqueo de doble envío, así que el botón ya quedó deshabilitado.
    const MAX_MB_ARCHIVO = 50;

    function restaurarBotonEnvio(boton) {
        if (!boton || !boton.dataset.textoOriginalEnvio) return;
        boton.disabled = false;
        boton.innerHTML = boton.dataset.textoOriginalEnvio;
        delete boton.dataset.textoOriginalEnvio;
    }

    document.addEventListener('submit', (e) => {
        if (e.defaultPrevented) return;

        const form = e.target;
        if (form.enctype !== 'multipart/form-data' || form.method.toLowerCase() !== 'post') return;

        const archivos = [...form.querySelectorAll('input[type="file"]')].flatMap((input) => [...input.files]);
        if (!archivos.length) return;

        e.preventDefault();
        const boton = e.submitter;

        const muyGrande = archivos.find((f) => f.size > MAX_MB_ARCHIVO * 1024 * 1024);
        if (muyGrande) {
            restaurarBotonEnvio(boton);
            alert(`El archivo "${muyGrande.name}" pesa ${(muyGrande.size / 1024 / 1024).toFixed(1)} MB. El máximo permitido es ${MAX_MB_ARCHIVO} MB.`);
            return;
        }

        const overlay = document.getElementById('subida-progreso');
        const barra = document.getElementById('subida-progreso-barra');
        const texto = document.getElementById('subida-progreso-texto');
        barra.style.width = '0%';
        texto.textContent = 'Subiendo archivo... 0%';
        overlay.classList.remove('hidden');

        const fallar = (mensaje) => {
            overlay.classList.add('hidden');
            restaurarBotonEnvio(boton);
            alert(mensaje);
        };

        const xhr = new XMLHttpRequest();
        xhr.open('POST', form.action);
        xhr.setRequestHeader('X-Subida-Progreso', '1');
        xhr.setRequestHeader('Accept', 'application/json, text/html');

        xhr.upload.addEventListener('progress', (ev) => {
            if (!ev.lengthComputable) return;
            const pct = Math.round((ev.loaded / ev.total) * 100);
            barra.style.width = pct + '%';
            texto.textContent = pct < 100 ? `Subiendo archivo... ${pct}%` : 'Procesando, espere por favor...';
        });

        xhr.addEventListener('load', () => {
            let destino = null;
            try { destino = JSON.parse(xhr.responseText).redirect; } catch (_) {}

            if (destino) {
                window.location.href = destino;
            } else if (xhr.status === 413) {
                fallar(`El archivo supera el tamaño máximo permitido (${MAX_MB_ARCHIVO} MB).`);
            } else if (xhr.status === 419) {
                fallar('La sesión expiró. Recargá la página e intentá de nuevo.');
            } else {
                fallar('No se pudo guardar el archivo. Intentá de nuevo.');
            }
        });

        xhr.addEventListener('error', () => fallar('Se perdió la conexión mientras se subía el archivo. Intentá de nuevo.'));

        xhr.send(new FormData(form));
    });

    // Si el navegador restaura la página desde el caché (ej. al volver con "atrás"),
    // los botones que quedaron deshabilitados por el bloqueo de arriba no se resetean
    // solos — hay que devolverles su estado normal.
    window.addEventListener('pageshow', (e) => {
        if (!e.persisted) return;
        document.querySelectorAll('[data-texto-original-envio]').forEach((boton) => {
            boton.disabled = false;
            boton.innerHTML = boton.dataset.textoOriginalEnvio;
            delete boton.dataset.textoOriginalEnvio;
        });
    });
</script>

{{-- Barra de carga para formularios con archivos (ver script de subida con progreso) --}}
<div id="subida-progreso" class="hidden fixed inset-0 z-[100] bg-black/50">
    <div class="flex min-h-full items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-lg w-full max-w-sm p-6">
            <p class="font-semibold text-gray-800 mb-3">
                <i class="fas fa-cloud-arrow-up text-brand-600 mr-2"></i> Guardando
            </p>
            <div class="w-full h-3 bg-gray-200 rounded-full overflow-hidden">
                <div id="subida-progreso-barra" class="h-full bg-brand-600 rounded-full transition-all duration-200" style="width: 0%"></div>
            </div>
            <p id="subida-progreso-texto" class="text-sm text-gray-500 mt-2">Subiendo archivo... 0%</p>
        </div>
    </div>
</div>

@stack('scripts')
</body>
</html>
