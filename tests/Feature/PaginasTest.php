<?php

namespace Tests\Feature;

use App\Models\Audiencia;
use App\Models\Cliente;
use App\Models\Cobro;
use App\Models\EstadoExpediente;
use App\Models\Expediente;
use App\Models\Gasto;
use App\Models\Rol;
use App\Models\TipoAudiencia;
use App\Models\TipoActuacion;
use App\Models\TipoGasto;
use App\Models\TipoTramite;
use App\Models\Tramite;
use App\Models\User;
use App\Services\CrearEstudio;
use App\Support\EstudioActual;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PaginasTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private array $datos;

    protected function setUp(): void
    {
        parent::setUp();

        $estudio = app(CrearEstudio::class)->crear(
            ['nombre' => 'Estudio', 'slug' => 'estudio'],
            ['name' => 'Admin', 'email' => 'admin@estudio.test', 'password' => 'clave-segura']
        );
        $this->admin = $estudio->usuarios()->first();

        $this->datos = EstudioActual::ejecutar($estudio, function () {
            $cliente = Cliente::create(['nombre' => 'Ana', 'apellido' => 'Suárez', 'dni' => '123', 'tipo' => 'persona_fisica', 'activo' => true]);
            $expediente = Expediente::create(['numero' => 'N-1', 'caratula' => 'Caso', 'cliente_id' => $cliente->id, 'tipo_causa' => 'civil',
                'estado_expediente_id' => EstadoExpediente::where('nombre', 'Activo')->value('id')]);
            $tramite = Tramite::create(['codigo' => 'T-1', 'nombre' => 'Trámite', 'cliente_id' => $cliente->id, 'tipo_tramite_id' => TipoTramite::value('id'),
                'estado' => 'iniciado', 'prioridad' => 'media', 'fecha_inicio' => today()]);
            $seguimiento = $expediente->seguimientos()->create(['titulo' => 'Actuación', 'descripcion' => 'x', 'fecha_actuacion' => today(),
                'tipo_actuacion_id' => TipoActuacion::value('id'), 'usuario_id' => $this->admin->id]);
            $audiencia = Audiencia::create(['expediente_id' => $expediente->id, 'titulo' => 'Audiencia', 'tipo_audiencia_id' => TipoAudiencia::value('id'),
                'fecha_hora' => now()->addDay(), 'duracion_estimada' => 60, 'estado' => 'programada', 'modalidad' => 'presencial']);

            // Un gasto con su cobro en un expediente y otro en un trámite.
            foreach (['expediente' => $expediente, 'tramite' => $tramite] as $tipo => $caso) {
                $gastos[$tipo] = Gasto::create(["{$tipo}_id" => $caso->id, 'tipo_gasto_id' => TipoGasto::value('id'), 'concepto' => 'Copias', 'monto' => 100, 'fecha' => today()]);
                $cobros[$tipo] = Cobro::create(["{$tipo}_id" => $caso->id, 'gasto_id' => $gastos[$tipo]->id, 'monto' => 40, 'fecha' => today(), 'metodo_pago' => 'efectivo']);
            }

            return compact('cliente', 'expediente', 'tramite', 'seguimiento', 'audiencia', 'gastos', 'cobros') + ['rol' => Rol::first(), 'usuario' => $this->admin];
        });
    }

    // Abre cada página del sistema con datos reales: ninguna puede dar error del servidor.
    public function test_ninguna_pagina_da_error_500(): void
    {
        $ids = collect($this->datos)->reject(fn ($d) => is_array($d))->map->id;
        $abiertas = 0;

        foreach (Route::getRoutes() as $ruta) {
            $parametros = $ruta->parameterNames();
            if (! in_array('GET', $ruta->methods(), true) || ! in_array('auth', $ruta->gatherMiddleware(), true) || array_diff($parametros, $ids->keys()->all())) {
                continue;
            }

            $url = '/' . ltrim(preg_replace_callback('/\{(\w+)\}/', fn ($m) => $ids[$m[1]], $ruta->uri()), '/');
            $respuesta = $this->actingAs($this->admin)->get($url);
            $this->assertLessThan(500, $respuesta->getStatusCode(), "{$url}: " . $respuesta->exception?->getMessage());
            $abiertas++;
        }

        $this->assertGreaterThan(50, $abiertas);
    }

    public function test_se_editan_gastos_y_cobros_de_expedientes_y_de_tramites(): void
    {
        foreach (['expediente', 'tramite'] as $tipo) {
            $gasto = $this->datos['gastos'][$tipo];
            $cobro = $this->datos['cobros'][$tipo];

            $this->actingAs($this->admin)->get("/{$tipo}s/{$this->datos[$tipo]->id}")->assertOk()
                ->assertSee(route('gastos.update', $gasto))->assertSee(route('cobros.update', $cobro));

            $this->put("/gastos/{$gasto->id}", ['tipo_gasto_id' => $gasto->tipo_gasto_id, 'concepto' => 'Corregido', 'monto' => 120, 'fecha' => today()->toDateString()])->assertSessionHasNoErrors();
            $this->put("/cobros/{$cobro->id}", ['gasto_id' => $gasto->id, 'monto' => 50, 'fecha' => today()->toDateString(), 'metodo_pago' => 'qr'])->assertSessionHasNoErrors();

            $this->assertDatabaseHas('gastos', ['id' => $gasto->id, 'concepto' => 'Corregido', 'monto' => 120]);
            $this->assertDatabaseHas('cobros', ['id' => $cobro->id, 'monto' => 50, 'metodo_pago' => 'qr']);
        }
    }
}
