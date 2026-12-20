<?php

use App\Http\Controllers\AbogadoController;
use App\Http\Controllers\AccesoClienteController;
use App\Http\Controllers\ActualizacionExpedienteController;
use App\Http\Controllers\AdministracionController;
use App\Http\Controllers\AudienciaController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\BitacoraController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\CobroController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpedienteController;
use App\Http\Controllers\GastoController;
use App\Http\Controllers\GastoCobroController;
use App\Http\Controllers\ParametroController;
use App\Http\Controllers\Plataforma\AccesoAdministradorController;
use App\Http\Controllers\Plataforma\DatosCobroController;
use App\Http\Controllers\Plataforma\EstudioController;
use App\Http\Controllers\Plataforma\IngresoController;
use App\Http\Controllers\Plataforma\NotificacionPagoController;
use App\Http\Controllers\Plataforma\PagoEstudioController;
use App\Http\Controllers\Plataforma\PlanController;
use App\Http\Controllers\Plataforma\RegistroController;
use App\Http\Controllers\Plataforma\SeguridadController;
use App\Http\Controllers\RastreoController;
use App\Http\Controllers\RecordatorioController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\RespaldoController;
use App\Http\Controllers\RolController;
use App\Http\Controllers\InstitucionPublicaController;
use App\Http\Controllers\DocumentoController;
use App\Http\Controllers\EstadoExpedienteController;
use App\Http\Controllers\SeguimientoController;
use App\Http\Controllers\TipoActuacionController;
use App\Http\Controllers\TipoAudienciaController;
use App\Http\Controllers\TipoDocumentoController;
use App\Http\Controllers\TipoGastoController;
use App\Http\Controllers\TipoTramiteController;
use App\Http\Controllers\TramiteController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

// Registra un recurso partido en 3 niveles de permiso, respetando el orden
// index → create/store → show → edit/update → destroy para que "create" no
// quede atrapado por el wildcard {id} de "show" (ambos son /recurso/{segmento}).
//
// Envuelta en function_exists() porque "route:cache" vuelve a requerir este
// archivo una segunda vez dentro del mismo proceso para obtener rutas
// "frescas"; sin el guard, PHP tira "Cannot redeclare" en producción.
if (! function_exists('recursoConPermisos')) {
    function recursoConPermisos(string $uri, string $controller, string $modulo, array $parametros = []): void
    {
        Route::resource($uri, $controller)->only(['index'])->parameters($parametros)->middleware("permission:{$modulo}.ver");
        Route::resource($uri, $controller)->only(['create', 'store'])->parameters($parametros)->middleware("permission:{$modulo}.crear");
        Route::resource($uri, $controller)->only(['edit', 'update'])->parameters($parametros)->middleware("permission:{$modulo}.modificar");
        Route::resource($uri, $controller)->only(['show'])->parameters($parametros)->middleware("permission:{$modulo}.ver");
        Route::resource($uri, $controller)->only(['destroy'])->parameters($parametros)->middleware("permission:{$modulo}.eliminar");
    }
}

// ── Rastreo público (sin login): estado del trámite por código ────────────
// Cada estudio tiene sus páginas públicas en /estudio/{estudio}/...: los clientes solo se buscan
// dentro de ese estudio.
Route::get('/rastreo', [RastreoController::class, 'elegirEstudio'])->name('rastreo.elegir');

Route::prefix('estudio/{estudio}')->middleware('portal')->group(function () {
    Route::get('/', fn () => redirect()->route('portal.login'));

    Route::get('rastreo', [RastreoController::class, 'index'])
        ->middleware('throttle:30,1')
        ->name('rastreo.index');
    Route::post('rastreo', [RastreoController::class, 'buscar'])
        ->middleware('throttle:10,1')
        ->name('rastreo.buscar');

    Route::middleware('guest')->group(function () {
        Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('portal.login');
        Route::post('login', [AuthenticatedSessionController::class, 'store']);
    });

    // Enlace de un solo uso con el que el cliente elige su contraseña.
    Route::middleware('throttle:20,1')->group(function () {
        Route::get('acceso/{token}', [AccesoClienteController::class, 'elegir'])->name('portal.acceso');
        Route::post('acceso/{token}', [AccesoClienteController::class, 'guardar']);
    });
});

// ── Pago de la mensualidad ────────────────────────────────────────────────
// Firmadas en vez de con login: un estudio suspendido por falta de pago no puede entrar, y
// su administrador igual tiene que poder ver el QR y avisar que pagó.
Route::middleware('signed')->group(function () {
    Route::get('mensualidad/qr', [DatosCobroController::class, 'qr'])->name('mensualidad.qr');
    Route::post('mensualidad/{registro}/notificar', [NotificacionPagoController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('mensualidad.notificar');
});

// Enlace de un solo uso con el que el administrador de un estudio elige otra contraseña.
Route::middleware('throttle:20,1')->group(function () {
    Route::get('acceso/{token}', [AccesoAdministradorController::class, 'elegir'])->name('acceso-personal');
    Route::post('acceso/{token}', [AccesoAdministradorController::class, 'guardar']);
});

// Segundo paso del inicio de sesión del superadmin.
Route::middleware('auth')->group(function () {
    Route::get('verificacion', [SeguridadController::class, 'desafio'])->name('dos-pasos');
    Route::post('verificacion', [SeguridadController::class, 'completar'])->name('dos-pasos.completar');
});

// ── Plataforma: solo superadmin (no pertenece a ningún estudio) ───────────
Route::middleware(['auth', 'superadmin'])->group(function () {
    Route::prefix('plataforma')->name('plataforma.')->group(function () {
        Route::resource('estudios', EstudioController::class)
            ->parameters(['estudios' => 'registro'])
            ->only(['index', 'create', 'store', 'edit', 'update']);

        Route::post('estudios/{registro}/administradores/{usuario}/acceso', [AccesoAdministradorController::class, 'crear'])->name('estudios.administradores.acceso');

        Route::get('registro', [RegistroController::class, 'index'])->name('registro');
        Route::get('seguridad', [SeguridadController::class, 'index'])->name('seguridad');
        Route::post('seguridad', [SeguridadController::class, 'activar'])->name('seguridad.activar');
        Route::delete('seguridad', [SeguridadController::class, 'desactivar'])->name('seguridad.desactivar');

        Route::get('avisos-de-pago/{notificacion}/comprobante', [NotificacionPagoController::class, 'comprobante'])->name('avisos.comprobante');
        Route::patch('avisos-de-pago/{notificacion}/rechazar', [NotificacionPagoController::class, 'rechazar'])->name('avisos.rechazar');

        Route::get('ingresos', [IngresoController::class, 'index'])->name('ingresos');
        Route::get('cobro', [DatosCobroController::class, 'edit'])->name('cobro.edit');
        Route::put('cobro', [DatosCobroController::class, 'update'])->name('cobro.update');

        Route::resource('planes', PlanController::class)
            ->parameters(['planes' => 'plan'])
            ->only(['index', 'create', 'store', 'edit', 'update']);

        Route::get('estudios/{registro}/pagos', [PagoEstudioController::class, 'index'])->name('estudios.pagos.index');
        Route::post('estudios/{registro}/pagos', [PagoEstudioController::class, 'store'])->name('estudios.pagos.store');
        Route::delete('estudios/{registro}/pagos/{pago}', [PagoEstudioController::class, 'destroy'])->name('estudios.pagos.destroy');
    });

    // Un respaldo contiene los datos de todos los estudios.
    Route::get('respaldos', [RespaldoController::class, 'index'])->name('respaldos.index');
    Route::post('respaldos', [RespaldoController::class, 'crear'])->name('respaldos.crear');
    Route::post('respaldos/google-drive/probar', [RespaldoController::class, 'probarDrive'])->name('respaldos.drive.probar');
    Route::post('respaldos/{archivo}/google-drive', [RespaldoController::class, 'subirADrive'])->name('respaldos.drive.subir');
    Route::get('respaldos/{archivo}', [RespaldoController::class, 'descargar'])->name('respaldos.descargar');
});

Route::middleware(['auth', 'cliente.verificado'])->group(function () {

    // ── Dashboard ─────────────────────────────────────────────────────
    Route::get('/', [DashboardController::class, 'index'])
         ->middleware('permission:dashboard.ver')
         ->name('dashboard');

    // Audiencias y plazos próximos (cada uno ve según sus permisos; se controla adentro).
    Route::get('recordatorios', [RecordatorioController::class, 'index'])->name('recordatorios.index');
    Route::put('recordatorios', [RecordatorioController::class, 'configurar'])->name('recordatorios.configurar');

    // ── Módulos ────────────────────────────────────────────────────────
    // Clientes
    recursoConPermisos('clientes', ClienteController::class, 'clientes');

    Route::get('clientes/{cliente}/estado-cuenta/pdf', [ClienteController::class, 'estadoCuentaPdf'])
         ->middleware('permission:gastos_cobros.ver')
         ->name('clientes.estado-cuenta.pdf');

    Route::post('clientes/{cliente}/acceso', [AccesoClienteController::class, 'invitar'])
         ->middleware('permission:clientes.modificar')
         ->name('clientes.acceso');
    Route::post('clientes/{cliente}/codigo', [AccesoClienteController::class, 'cambiarCodigo'])
         ->middleware('permission:clientes.modificar')
         ->name('clientes.codigo');

    // Abogados
    recursoConPermisos('abogados', AbogadoController::class, 'abogados');

    // Expedientes
    recursoConPermisos('expedientes', ExpedienteController::class, 'expedientes');

    Route::middleware('permission:expedientes.ver')->group(function () {
        Route::get('expedientes/{expediente}/reporte', [ExpedienteController::class, 'reporte'])
             ->name('expedientes.reporte');
        Route::get('expedientes/{expediente}/reporte/pdf', [ExpedienteController::class, 'reportePdf'])
             ->name('expedientes.reporte.pdf');
    });
    Route::patch('expedientes/{expediente}/estado', [ExpedienteController::class, 'cambiarEstado'])
         ->middleware('permission:expedientes.modificar')
         ->name('expedientes.cambiar-estado');
    Route::get('expedientes/{expediente}/items-cobro/pdf', [ExpedienteController::class, 'itemsCobroPdf'])
         ->middleware('permission:gastos_cobros.ver')
         ->name('expedientes.items-cobro.pdf');
    Route::get('expedientes/{expediente}/cobros/pdf', [ExpedienteController::class, 'cobrosPdf'])
         ->middleware('permission:gastos_cobros.ver')
         ->name('expedientes.cobros.pdf');
    Route::get('expedientes/{expediente}/documentos/zip', [ExpedienteController::class, 'documentosZip'])
         ->middleware(['permission:expedientes.ver', 'permission:documentos.descargar'])
         ->name('expedientes.documentos.zip');
    Route::get('expedientes/{expediente}/documentos/pdf', [ExpedienteController::class, 'documentosPdf'])
         ->middleware(['permission:expedientes.ver', 'permission:documentos.descargar'])
         ->name('expedientes.documentos.pdf');
    Route::get('expedientes/{expediente}/actualizaciones', [ActualizacionExpedienteController::class, 'index'])
         ->middleware('permission:actualizaciones.ver')
         ->name('expedientes.actualizaciones.index');
    Route::post('expedientes/{expediente}/actualizaciones', [ActualizacionExpedienteController::class, 'store'])
         ->middleware('permission:actualizaciones.crear')
         ->name('expedientes.actualizaciones.store');
    Route::put('actualizaciones/{actualizacion}', [ActualizacionExpedienteController::class, 'update'])
         ->middleware('permission:actualizaciones.modificar')
         ->name('actualizaciones.update');
    Route::delete('actualizaciones/{actualizacion}', [ActualizacionExpedienteController::class, 'destroy'])
         ->middleware('permission:actualizaciones.eliminar')
         ->name('actualizaciones.destroy');

    // Trámites
    recursoConPermisos('tramites', TramiteController::class, 'tramites');

    Route::patch('tramites/{tramite}/estado', [TramiteController::class, 'cambiarEstado'])
         ->middleware('permission:tramites.modificar')
         ->name('tramites.cambiar-estado');
    Route::middleware('permission:tramites.ver')->group(function () {
        Route::get('tramites/{tramite}/reporte', [TramiteController::class, 'reporte'])
             ->name('tramites.reporte');
        Route::get('tramites/{tramite}/reporte/pdf', [TramiteController::class, 'reportePdf'])
             ->name('tramites.reporte.pdf');
    });
    Route::get('tramites/{tramite}/items-cobro/pdf', [TramiteController::class, 'itemsCobroPdf'])
         ->middleware('permission:gastos_cobros.ver')
         ->name('tramites.items-cobro.pdf');
    Route::get('tramites/{tramite}/cobros/pdf', [TramiteController::class, 'cobrosPdf'])
         ->middleware('permission:gastos_cobros.ver')
         ->name('tramites.cobros.pdf');
    Route::get('tramites/{tramite}/documentos/zip', [TramiteController::class, 'documentosZip'])
         ->middleware(['permission:tramites.ver', 'permission:documentos.descargar'])
         ->name('tramites.documentos.zip');
    Route::get('tramites/{tramite}/documentos/pdf', [TramiteController::class, 'documentosPdf'])
         ->middleware(['permission:tramites.ver', 'permission:documentos.descargar'])
         ->name('tramites.documentos.pdf');

    // Gastos y Cobros (registro rápido, eligiendo el trámite desde acá)
    Route::get('gastos-cobros', [GastoCobroController::class, 'index'])
         ->middleware('permission:gastos_cobros.ver')
         ->name('gastos-cobros.index');
    Route::get('gastos-cobros/pdf', [GastoCobroController::class, 'pdf'])
         ->middleware('permission:gastos_cobros.ver')
         ->name('gastos-cobros.pdf');

    // Gastos (se cargan y editan en modales del trámite/expediente, sin páginas propias)
    Route::resource('gastos', GastoController::class)->only(['store'])->middleware('permission:gastos_cobros.crear');
    Route::resource('gastos', GastoController::class)->only(['update'])->middleware('permission:gastos_cobros.modificar');
    Route::resource('gastos', GastoController::class)->only(['destroy'])->middleware('permission:gastos_cobros.eliminar');

    // Cobros al cliente (también en modales, sin páginas propias)
    Route::resource('cobros', CobroController::class)->only(['store', 'update'])->middleware('permission:gastos_cobros.cobrar');
    Route::resource('cobros', CobroController::class)->only(['destroy'])->middleware('permission:gastos_cobros.eliminar');

    // Seguimientos / Actuaciones
    recursoConPermisos('seguimientos', SeguimientoController::class, 'seguimientos');
    Route::patch('seguimientos/{seguimiento}/responder', [SeguimientoController::class, 'marcarRespondido'])
         ->middleware('permission:seguimientos.modificar')
         ->name('seguimientos.responder');
    Route::get('expedientes/{expediente}/seguimientos/historial', [SeguimientoController::class, 'historial'])
         ->middleware('permission:seguimientos.ver')
         ->name('seguimientos.historial');
    Route::patch('seguimientos/{seguimiento}/revisado', [SeguimientoController::class, 'marcarRevisado'])
         ->middleware('permission:seguimientos.revisar')
         ->name('seguimientos.revisado');
    Route::get('historial-revision', [SeguimientoController::class, 'historialGlobal'])
         ->middleware('permission:historial_revision.ver')
         ->name('historial-revision.index');

    // Documentos: listado (archivos adjuntos de actuaciones + documentos sueltos por expediente)
    Route::get('documentos', [DocumentoController::class, 'index'])
         ->middleware('permission:seguimientos.ver')
         ->name('documentos.index');
    Route::get('documentos/{seguimiento}/ver', [DocumentoController::class, 'ver'])
         ->middleware('permission:documentos.ver')
         ->name('documentos.ver');
    Route::get('documentos/{seguimiento}/descargar', [DocumentoController::class, 'descargar'])
         ->middleware('permission:documentos.descargar')
         ->name('documentos.descargar');

    // Documentos sueltos, cargados directo contra un expediente (sin pasar por un seguimiento).
    Route::post('documentos', [DocumentoController::class, 'store'])
         ->middleware('permission:documentos.crear')
         ->name('documentos.store');
    Route::get('documentos/archivo/{documento}/ver', [DocumentoController::class, 'verDocumento'])
         ->middleware('permission:documentos.ver')
         ->name('documentos.archivo.ver');
    Route::get('documentos/archivo/{documento}/descargar', [DocumentoController::class, 'descargarDocumento'])
         ->middleware('permission:documentos.descargar')
         ->name('documentos.archivo.descargar');
    Route::delete('documentos/archivo/{documento}', [DocumentoController::class, 'eliminarDocumento'])
         ->middleware('permission:documentos.eliminar')
         ->name('documentos.archivo.eliminar');

    // Audiencias
    Route::resource('audiencias', AudienciaController::class)->only(['index'])->middleware('permission:audiencias.ver');
    Route::resource('audiencias', AudienciaController::class)->only(['create', 'store'])->middleware('permission:audiencias.crear');
    Route::resource('audiencias', AudienciaController::class)->only(['edit', 'update'])->middleware('permission:audiencias.modificar');
    Route::resource('audiencias', AudienciaController::class)->only(['destroy'])->middleware('permission:audiencias.eliminar');
    Route::patch('audiencias/{audiencia}/finalizar', [AudienciaController::class, 'marcarRealizada'])
         ->middleware('permission:audiencias.modificar')
         ->name('audiencias.finalizar');

    // Parámetros (catálogos sin acción "show", no hay riesgo de colisión con "create")
    Route::prefix('parametros')->name('parametros.')->group(function () {
        Route::get('/', [ParametroController::class, 'index'])->middleware('permission:parametros.ver')->name('index');

        $tiposParametros = [
            'tipos-audiencia'         => [TipoAudienciaController::class, 'tipo_audiencia'],
            'tipos-documento'         => [TipoDocumentoController::class, 'tipo_documento'],
            'tipos-actuacion'         => [TipoActuacionController::class, 'tipo_actuacion'],
            'tipos-tramite'           => [TipoTramiteController::class, 'tipo_tramite'],
            'instituciones-publicas'  => [InstitucionPublicaController::class, 'institucion_publica'],
            'tipos-gasto'             => [TipoGastoController::class, 'tipo_gasto'],
            'estados-expediente'      => [EstadoExpedienteController::class, 'estado_expediente'],
        ];

        foreach ($tiposParametros as $uri => [$controller, $parametro]) {
            // Todos se listan en /parametros; solo algunos tienen además su propio listado.
            if (method_exists($controller, 'index')) {
                Route::resource($uri, $controller)
                    ->only(['index'])
                    ->parameters([$uri => $parametro])
                    ->middleware('permission:parametros.ver');
            }

            Route::resource($uri, $controller)
                ->only(['create', 'store'])
                ->parameters([$uri => $parametro])
                ->middleware('permission:parametros.crear');

            Route::resource($uri, $controller)
                ->only(['edit', 'update'])
                ->parameters([$uri => $parametro])
                ->middleware('permission:parametros.modificar');

            Route::resource($uri, $controller)
                ->only(['destroy'])
                ->parameters([$uri => $parametro])
                ->middleware('permission:parametros.eliminar');
        }
    });

    // Administración (usuarios/roles sin index/show propios: se listan dentro de administracion.index)
    Route::prefix('administracion')->name('administracion.')->group(function () {
        Route::get('/', [AdministracionController::class, 'index'])->middleware('permission:administracion.ver')->name('index');

        Route::resource('usuarios', UsuarioController::class)
            ->only(['create', 'store'])
            ->parameters(['usuarios' => 'usuario'])
            ->middleware('permission:administracion.crear');
        Route::resource('usuarios', UsuarioController::class)
            ->only(['edit', 'update'])
            ->parameters(['usuarios' => 'usuario'])
            ->middleware('permission:administracion.modificar');
        Route::resource('usuarios', UsuarioController::class)
            ->only(['destroy'])
            ->parameters(['usuarios' => 'usuario'])
            ->middleware('permission:administracion.eliminar');

        Route::resource('roles', RolController::class)
            ->only(['create', 'store'])
            ->parameters(['roles' => 'rol'])
            ->middleware('permission:administracion.crear');
        Route::resource('roles', RolController::class)
            ->only(['edit', 'update'])
            ->parameters(['roles' => 'rol'])
            ->middleware('permission:administracion.modificar');
        Route::resource('roles', RolController::class)
            ->only(['destroy'])
            ->parameters(['roles' => 'rol'])
            ->middleware('permission:administracion.eliminar');
    });

    // Bitácora (auditoría): solo lectura, salvo la limpieza manual de registros viejos.
    Route::get('bitacora', [BitacoraController::class, 'index'])
         ->middleware('permission:bitacora.ver')
         ->name('bitacora.index');
    Route::delete('bitacora/limpiar', [BitacoraController::class, 'limpiar'])
         ->middleware('permission:bitacora.eliminar')
         ->name('bitacora.limpiar');
    Route::get('bitacora/recuperar-gastos', [BitacoraController::class, 'recuperarGastos'])
         ->middleware('permission:bitacora.ver')
         ->name('bitacora.recuperar-gastos');
    Route::post('bitacora/recuperar-gastos', [BitacoraController::class, 'recuperarGastosAplicar'])
         ->middleware('permission:bitacora.ver')
         ->name('bitacora.recuperar-gastos.aplicar');
    Route::post('bitacora/recuperar-gastos/manual', [BitacoraController::class, 'recuperarGastosManual'])
         ->middleware('permission:bitacora.ver')
         ->name('bitacora.recuperar-gastos.manual');

    // Reportes
    Route::prefix('reportes')->name('reportes.')->middleware('permission:reportes.ver')->group(function () {
        Route::get('/', [ReporteController::class, 'index'])->name('index');
        Route::get('/clientes', [ReporteController::class, 'clientes'])->name('clientes');
        Route::get('/clientes/pdf', [ReporteController::class, 'clientesPdf'])->name('clientes.pdf');
        Route::get('/expedientes', [ReporteController::class, 'expedientes'])->name('expedientes');
        Route::get('/expedientes/pdf', [ReporteController::class, 'expedientesPdf'])->name('expedientes.pdf');
        Route::get('/tramites', [ReporteController::class, 'tramites'])->name('tramites');
        Route::get('/tramites/pdf', [ReporteController::class, 'tramitesPdf'])->name('tramites.pdf');
        Route::get('/gastos-cobros', [ReporteController::class, 'gastosCobros'])->name('gastos-cobros');
        Route::get('/gastos-cobros/pdf', [ReporteController::class, 'gastosCobrosPdf'])->name('gastos-cobros.pdf');

        // Reporte Pasantes: permiso propio, independiente de "reportes.ver", para poder
        // dárselo a un rol (ej. Pasante) sin abrirle el resto de los reportes.
        Route::get('/pasantes', [ReporteController::class, 'pasantes'])
             ->withoutMiddleware('permission:reportes.ver')
             ->middleware('permission:reportes.pasantes')
             ->name('pasantes');
        Route::get('/pasantes/pdf', [ReporteController::class, 'pasantesPdf'])
             ->withoutMiddleware('permission:reportes.ver')
             ->middleware('permission:reportes.pasantes')
             ->name('pasantes.pdf');
        Route::get('/pasantes/{reportePasanteGenerado}/ver', [ReporteController::class, 'pasantesVerPdf'])
             ->withoutMiddleware('permission:reportes.ver')
             ->middleware('permission:reportes.pasantes')
             ->name('pasantes.ver');
        Route::get('/pasantes/{reportePasanteGenerado}/ver-cliente', [ReporteController::class, 'pasantesVerPdfCliente'])
             ->withoutMiddleware('permission:reportes.ver')
             ->middleware('permission:reportes.pasantes')
             ->name('pasantes.ver-cliente');
        Route::get('/pasantes/ver-cliente-combinado', [ReporteController::class, 'pasantesVerPdfClienteCombinado'])
             ->withoutMiddleware('permission:reportes.ver')
             ->middleware('permission:reportes.pasantes')
             ->name('pasantes.ver-cliente-combinado');
        Route::get('/pasantes/ver-combinado', [ReporteController::class, 'pasantesVerPdfCombinado'])
             ->withoutMiddleware('permission:reportes.ver')
             ->middleware('permission:reportes.pasantes')
             ->name('pasantes.ver-combinado');
        Route::patch('/pasantes/{reportePasanteGenerado}/conceptos', [ReporteController::class, 'pasantesEditarConceptos'])
             ->withoutMiddleware('permission:reportes.ver')
             ->middleware('permission:reportes.pasantes')
             ->name('pasantes.editar-conceptos');
        Route::patch('/pasantes/{reportePasanteGenerado}/periodo', [ReporteController::class, 'pasantesCorregirPeriodo'])
             ->withoutMiddleware('permission:reportes.ver')
             ->middleware('permission:reportes.pasantes')
             ->name('pasantes.corregir-periodo');
        Route::patch('/pasantes/{reportePasanteGenerado}/revisado', [ReporteController::class, 'pasantesMarcarRevisado'])
             ->withoutMiddleware('permission:reportes.ver')
             ->middleware('permission:reportes.pasantes')
             ->name('pasantes.revisado');
        Route::delete('/pasantes/{reportePasanteGenerado}', [ReporteController::class, 'pasantesDestroy'])
             ->withoutMiddleware('permission:reportes.ver')
             ->middleware('permission:reportes.pasantes')
             ->name('pasantes.destroy');
    });

});

// Autenticación (usa el scaffolding de Laravel Breeze o similar)
require __DIR__ . '/auth.php';
