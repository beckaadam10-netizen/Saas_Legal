<?php

// Con qué arranca cada estudio nuevo (ver App\Services\CrearEstudio). Después cada uno lo
// edita a su gusto sin afectar a los demás. No renombrar los roles "Administrador" y "Cliente",
// el estado 'Activo' ni la actuación 'Cambio de estado': el sistema los busca por nombre.
return [

    // permisos: '*' = todos.
    'roles' => [
        [
            'nombre' => 'Administrador',
            'descripcion' => 'Acceso completo al sistema.',
            'permisos' => '*',
        ],
        [
            'nombre' => 'Abogado',
            'descripcion' => null,
            'permisos' => [
                'clientes.ver', 'clientes.crear', 'clientes.modificar',
                'abogados.ver',
                'expedientes.ver', 'expedientes.crear', 'expedientes.modificar',
                'tramites.ver', 'tramites.crear', 'tramites.modificar',
                'gastos_cobros.ver', 'gastos_cobros.crear', 'gastos_cobros.modificar',
                'seguimientos.ver', 'seguimientos.crear', 'seguimientos.modificar', 'seguimientos.revisar',
                'audiencias.ver', 'audiencias.crear', 'audiencias.modificar',
                'parametros.ver',
                'reportes.ver', 'reportes.pasantes',
                'documentos.ver', 'documentos.descargar', 'documentos.crear', 'documentos.modificar',
                'dashboard.ver',
                'actualizaciones.ver', 'actualizaciones.crear', 'actualizaciones.modificar', 'actualizaciones.eliminar',
                'historial_revision.ver',
            ],
        ],
        [
            'nombre' => 'Pasante',
            'descripcion' => null,
            'permisos' => [
                'clientes.ver', 'clientes.crear',
                'expedientes.ver', 'expedientes.crear',
                'tramites.ver', 'tramites.crear',
                'gastos_cobros.ver', 'gastos_cobros.crear',
                'seguimientos.ver', 'seguimientos.crear', 'seguimientos.modificar_fecha',
                'audiencias.ver', 'audiencias.crear',
                'parametros.ver', 'parametros.eliminar', 'parametros.crear',
                'documentos.ver', 'documentos.crear',
                'reportes.pasantes',
                'actualizaciones.ver',
            ],
        ],
        [
            'nombre' => 'Cliente',
            'descripcion' => 'Acceso del cliente para ver sus propios trámites y expedientes.',
            'permisos' => [
                'expedientes.ver',
                'tramites.ver',
                'documentos.ver',
                'dashboard.ver',
                'actualizaciones.ver',
            ],
        ],
    ],

    'catalogos' => [
        \App\Models\EstadoExpediente::class => [
            ['nombre' => 'Activo', 'color' => 'green'],
            ['nombre' => 'Suspendido', 'color' => 'yellow'],
            ['nombre' => 'Archivado', 'color' => 'gray'],
            ['nombre' => 'Cerrado', 'color' => 'gray'],
            ['nombre' => 'Ganado', 'color' => 'emerald'],
            ['nombre' => 'Perdido', 'color' => 'red'],
            ['nombre' => 'Ingreso', 'color' => 'purple'],
        ],
        \App\Models\TipoActuacion::class => [
            ['nombre' => 'Cambio de estado', 'descripcion' => 'Actuación generada automáticamente al cambiar el estado de un trámite.'],
            ['nombre' => 'Seguimiento al libro', 'descripcion' => 'Revisión del libro de causas del juzgado.'],
            ['nombre' => 'Presentación de memorial', 'descripcion' => 'Presentación de escritos ante el juzgado.'],
            ['nombre' => 'Notificación', 'descripcion' => 'Diligencia de notificación a las partes.'],
        ],
        \App\Models\TipoAudiencia::class => [
            ['nombre' => 'Civil', 'descripcion' => 'Audiencias en materia civil.'],
            ['nombre' => 'Preliminar'],
            ['nombre' => 'De vista'],
            ['nombre' => 'Oral'],
            ['nombre' => 'Conciliación'],
            ['nombre' => 'Pericial'],
            ['nombre' => 'Informativa'],
            ['nombre' => 'Sentencia'],
            ['nombre' => 'Otro'],
        ],
        \App\Models\TipoDocumento::class => [
            ['nombre' => 'Ingreso a Catastro', 'descripcion' => 'Constancia de ingreso a catastro.'],
            ['nombre' => 'Demanda', 'descripcion' => 'Memorial de demanda.'],
        ],
        \App\Models\TipoTramite::class => [
            ['nombre' => 'Inscripción Registral', 'descripcion' => 'Inscripción de documentos o actos ante un registro público.'],
            ['nombre' => 'Trámite Notarial', 'descripcion' => 'Gestiones que requieren intervención notarial.'],
            ['nombre' => 'Constitución de Empresa', 'descripcion' => 'Trámites de constitución y registro de sociedades comerciales.'],
            ['nombre' => 'Trámite Municipal', 'descripcion' => 'Gestiones ante el gobierno municipal.'],
        ],
        \App\Models\TipoGasto::class => [
            ['nombre' => 'Fotocopia legalizada', 'descripcion' => 'Copias legalizadas de documentos.'],
            ['nombre' => 'Seguimiento', 'descripcion' => 'Gastos de traslado o gestión para dar seguimiento al trámite.'],
            ['nombre' => 'Inscripción', 'descripcion' => 'Aranceles de inscripción.'],
        ],
        \App\Models\InstitucionPublica::class => [
            ['nombre' => 'SEPREC', 'descripcion' => 'Servicio de Registro de Comercio.'],
            ['nombre' => 'Palacio de Justicia', 'descripcion' => 'Sede de los tribunales de justicia.'],
            ['nombre' => 'Derechos Reales', 'descripcion' => 'Registro de la propiedad inmueble.'],
        ],
    ],

];
