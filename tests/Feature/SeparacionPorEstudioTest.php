<?php

namespace Tests\Feature;

use App\Models\Bitacora;
use App\Models\Cliente;
use App\Models\Documento;
use App\Models\EstadoExpediente;
use App\Models\Estudio;
use App\Models\Expediente;
use App\Models\Gasto;
use App\Models\Rol;
use App\Models\Scopes\EstudioScope;
use App\Models\TipoGasto;
use App\Models\TipoTramite;
use App\Models\Tramite;
use App\Models\User;
use App\Services\CrearEstudio;
use App\Support\EstudioActual;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\TestCase;

// Lo más importante del sistema: un estudio nunca puede ver ni tocar datos de otro.
class SeparacionPorEstudioTest extends TestCase
{
    use RefreshDatabase;

    private Estudio $a;
    private Estudio $b;
    private User $adminA;
    private User $adminB;

    protected function setUp(): void
    {
        parent::setUp();

        [$this->a, $this->adminA] = $this->estudio('uno');
        [$this->b, $this->adminB] = $this->estudio('dos');
    }

    private function estudio(string $slug): array
    {
        $estudio = app(CrearEstudio::class)->crear(
            ['nombre' => "Estudio {$slug}", 'slug' => $slug],
            ['name' => "Admin {$slug}", 'email' => "admin@{$slug}.test", 'password' => 'clave-segura']
        );

        return [$estudio, $estudio->usuarios()->first()];
    }

    // Mismo cliente (nombre, DNI y email) y mismos códigos en ambos estudios, a propósito.
    private function datos(Estudio $estudio): array
    {
        return EstudioActual::ejecutar($estudio, function () use ($estudio) {
            $cliente = Cliente::create(['nombre' => 'Ana', 'apellido' => 'Suárez', 'dni' => '1234567', 'email' => 'ana@correo.test', 'tipo' => 'persona_fisica', 'activo' => true]);
            $expediente = Expediente::create(['numero' => 'N-1', 'caratula' => "Caso de {$estudio->slug}", 'cliente_id' => $cliente->id, 'tipo_causa' => 'civil',
                'estado_expediente_id' => EstadoExpediente::where('nombre', 'Activo')->value('id')]);
            $tramite = Tramite::create(['codigo' => Tramite::generarCodigo(), 'nombre' => "Tramite de {$estudio->slug}", 'cliente_id' => $cliente->id,
                'tipo_tramite_id' => TipoTramite::value('id'), 'estado' => 'iniciado', 'prioridad' => 'media', 'fecha_inicio' => today()->toDateString()]);
            $gasto = Gasto::create(['tramite_id' => $tramite->id, 'tipo_gasto_id' => TipoGasto::value('id'), 'concepto' => "Gasto de {$estudio->slug}", 'monto' => 100, 'fecha' => today()]);
            $documento = Documento::create(['expediente_id' => $expediente->id, 'titulo' => "Doc de {$estudio->slug}", 'archivo' => 'x.pdf']);

            return compact('cliente', 'expediente', 'tramite', 'gasto', 'documento');
        });
    }

    public function test_dos_estudios_pueden_repetir_dni_numero_y_codigo(): void
    {
        $a = $this->datos($this->a);
        $b = $this->datos($this->b);

        $this->assertSame($a['tramite']->codigo, $b['tramite']->codigo);
        $this->assertNotSame($a['cliente']->id, $b['cliente']->id);

        // El cliente comparte email: cada estudio igual le crea su propio acceso.
        $this->assertSame(2, User::withoutGlobalScope(EstudioScope::class)->whereNotNull('cliente_id')->count());
    }

    public function test_los_listados_solo_muestran_lo_propio(): void
    {
        $this->datos($this->a);
        $this->datos($this->b);

        foreach (['/', '/expedientes', '/tramites', '/gastos-cobros', '/documentos', '/reportes/expedientes', '/reportes/tramites', '/bitacora', '/administracion'] as $url) {
            $this->actingAs($this->adminA)->get($url)
                ->assertOk()
                ->assertDontSee('Caso de dos')
                ->assertDontSee('Tramite de dos')
                ->assertDontSee('Admin dos');
        }

        $this->actingAs($this->adminA)->get('/expedientes')->assertSee('Caso de uno');
        $this->actingAs($this->adminB)->get('/expedientes')->assertSee('Caso de dos')->assertDontSee('Caso de uno');
    }

    // Recorre todas las rutas con un modelo en la URL: cualquier ruta nueva queda cubierta.
    public function test_ninguna_ruta_acepta_el_id_de_otro_estudio(): void
    {
        $b = $this->datos($this->b);
        $rolB = EstudioActual::ejecutar($this->b, fn () => Rol::first());

        $ids = [
            'cliente' => $b['cliente']->id, 'expediente' => $b['expediente']->id, 'tramite' => $b['tramite']->id,
            'gasto' => $b['gasto']->id, 'documento' => $b['documento']->id,
            'usuario' => $this->adminB->id, 'rol' => $rolB->id,
        ];

        $probadas = 0;
        foreach (Route::getRoutes() as $ruta) {
            $parametros = $ruta->parameterNames();
            if (count($parametros) !== 1 || ! isset($ids[$parametros[0]])) {
                continue;
            }

            $url = '/' . str_replace('{' . $parametros[0] . '}', (string) $ids[$parametros[0]], $ruta->uri());
            foreach (array_diff($ruta->methods(), ['HEAD']) as $metodo) {
                $estado = $this->actingAs($this->adminA)->call($metodo, $url)->getStatusCode();
                $this->assertSame(404, $estado, "{$metodo} {$url} devolvió {$estado}");
                $probadas++;
            }
        }

        $this->assertGreaterThan(30, $probadas);
        $this->assertNotNull(DB::table('clientes')->where('id', $b['cliente']->id)->whereNull('deleted_at')->first());
        $this->assertNotNull(DB::table('users')->find($this->adminB->id));
    }

    public function test_los_formularios_rechazan_ids_de_otro_estudio(): void
    {
        $a = $this->datos($this->a);
        $b = $this->datos($this->b);
        $rolB = EstudioActual::ejecutar($this->b, fn () => Rol::where('nombre', 'Administrador')->first());

        $this->actingAs($this->adminA)
            ->post('/tramites', ['nombre' => 'X', 'cliente_id' => $b['cliente']->id, 'tipo_tramite_id' => $a['tramite']->tipo_tramite_id, 'estado' => 'iniciado', 'prioridad' => 'media', 'fecha_inicio' => today()->toDateString()])
            ->assertSessionHasErrors('cliente_id');

        $this->actingAs($this->adminA)
            ->post('/administracion/usuarios', ['name' => 'X', 'email' => 'x@x.test', 'password' => 'clave-segura', 'password_confirmation' => 'clave-segura', 'role_id' => $rolB->id])
            ->assertSessionHasErrors('role_id');

        // El DNI repetido en otro estudio no molesta; en el propio, sí.
        EstudioActual::ejecutar($this->b, fn () => Cliente::create(['nombre' => 'Otro', 'dni' => '777', 'tipo' => 'persona_fisica', 'activo' => true]));
        $nuevo = ['nombre' => 'Luis', 'apellido' => 'Paz', 'tipo' => 'persona_fisica', 'activo' => 1];
        $this->actingAs($this->adminA)->post('/clientes', $nuevo + ['dni' => '777'])->assertSessionHasNoErrors();
        $this->actingAs($this->adminA)->post('/clientes', $nuevo + ['dni' => '777'])->assertSessionHasErrors('dni');
        $this->assertSame($this->a->id, (int) DB::table('clientes')->where('dni', '777')->where('nombre', 'Luis')->value('estudio_id'));
    }

    public function test_sin_estudio_activo_no_se_ve_ni_se_crea_nada(): void
    {
        $this->datos($this->a);

        $this->assertNull(EstudioActual::id());
        $this->assertSame(0, Cliente::count());
        $this->assertSame(0, Expediente::withTrashed()->count());

        $this->expectException(LogicException::class);
        Cliente::create(['nombre' => 'X', 'dni' => '1', 'tipo' => 'persona_fisica']);
    }

    public function test_cada_cliente_entra_solo_por_la_pagina_de_su_estudio(): void
    {
        foreach ([$this->a, $this->b] as $estudio) {
            $cliente = $this->datos($estudio)['cliente'];
            EstudioActual::ejecutar($estudio, fn () => $cliente->usuario->update(['password' => "clave-en-{$estudio->slug}"]));
        }

        $this->post('/login', ['email' => '1234567', 'password' => 'clave-en-uno'])->assertSessionHasErrors('email');
        $this->assertGuest();

        foreach ([[$this->a, 'uno', 'dos'], [$this->b, 'dos', 'uno']] as [$estudio, $propio, $ajeno]) {
            $this->post("/estudio/{$estudio->slug}/login", ['email' => '1234567', 'password' => "clave-en-{$ajeno}"])->assertSessionHasErrors('email');
            $this->post("/estudio/{$estudio->slug}/login", ['email' => '1234567', 'password' => "clave-en-{$propio}"])->assertSessionHasNoErrors();
            $this->assertSame($estudio->id, Auth::user()->estudio_id);
            $this->get('/expedientes')->assertSee("Caso de {$propio}")->assertDontSee("Caso de {$ajeno}");
            $this->post('/logout')->assertRedirect("/estudio/{$estudio->slug}/login");
            $this->assertGuest();
        }

        // El personal de un estudio no entra por la página de otro.
        $this->post('/estudio/dos/login', ['email' => 'admin@uno.test', 'password' => 'clave-segura'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_el_rastreo_publico_solo_busca_en_su_estudio(): void
    {
        $datos = ['codigo' => $this->datos($this->a)['cliente']->codigo_consulta];

        $this->get('/estudio/uno/rastreo?' . http_build_query($datos))->assertOk()->assertSee('Tramite de uno');
        $this->post('/estudio/dos/rastreo', $datos)->assertOk()->assertDontSee('Tramite de uno')->assertSee('No encontramos');
        $this->get('/estudio/no-existe/rastreo')->assertNotFound();
        $this->get('/rastreo')->assertOk();
        $this->get('/rastreo?estudio=uno')->assertRedirect('/estudio/uno/rastreo');
        $this->get('/rastreo?estudio=nada')->assertOk()->assertSee('No encontramos un estudio');
    }

    public function test_un_estudio_suspendido_no_puede_entrar(): void
    {
        $this->actingAs($this->adminA)->get('/expedientes')->assertOk();
        $this->a->update(['activo' => false]);

        $this->actingAs($this->adminA->fresh())->get('/expedientes')->assertRedirect('/login');
        $this->assertGuest();
        $this->post('/login', ['email' => 'admin@uno.test', 'password' => 'clave-segura'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->get('/estudio/uno/login')->assertNotFound();
        $this->actingAs($this->adminB)->get('/expedientes')->assertOk();
    }

    public function test_los_respaldos_y_la_plataforma_son_solo_del_superadmin(): void
    {
        foreach (['/respaldos', '/respaldos/respaldo-2026-01-01_000000.zip', '/plataforma/estudios', "/plataforma/estudios/{$this->b->id}/edit"] as $url) {
            $this->actingAs($this->adminA)->get($url)->assertForbidden();
        }
        $this->actingAs($this->adminA)->post('/respaldos')->assertForbidden();
        $this->actingAs($this->adminA)->post('/plataforma/estudios', [])->assertForbidden();
    }

    public function test_el_superadmin_administra_estudios_pero_no_ve_sus_datos(): void
    {
        $this->datos($this->a);
        $super = new User(['name' => 'Dueño', 'email' => 'dueno@plataforma.test', 'password' => 'clave-segura', 'activo' => true]);
        $super->es_superadmin = true;
        $super->save();

        $this->post('/login', ['email' => 'dueno@plataforma.test', 'password' => 'clave-segura'])->assertRedirect('/plataforma/estudios');
        $this->get('/plataforma/estudios')->assertOk()->assertSee('Estudio uno')->assertSee('/estudio/dos/login');
        $this->get('/expedientes')->assertRedirect('/plataforma/estudios');
        $this->get('/plataforma/estudios/create')->assertOk();
        $this->get('/respaldos')->assertOk();

        $nuevo = ['nombre' => 'Estudio tres', 'slug' => 'tres', 'admin_name' => 'Admin tres', 'admin_email' => 'admin@tres.test', 'admin_password' => 'clave-segura', 'admin_password_confirmation' => 'clave-segura'];
        $this->post('/plataforma/estudios', ['slug' => 'uno'] + $nuevo)->assertSessionHasErrors('slug');
        $this->post('/plataforma/estudios', ['admin_email' => 'admin@uno.test'] + $nuevo)->assertSessionHasErrors('admin_email');
        $this->post('/plataforma/estudios', $nuevo)->assertSessionHasNoErrors()->assertRedirect('/plataforma/estudios');

        $tres = Estudio::where('slug', 'tres')->firstOrFail();
        $this->get("/plataforma/estudios/{$tres->id}/edit")->assertOk();
        $this->put("/plataforma/estudios/{$tres->id}", ['nombre' => 'Estudio 3', 'slug' => 'tres', 'activo' => 1])->assertSessionHasNoErrors();
        $this->post('/logout');

        $this->post('/login', ['email' => 'admin@tres.test', 'password' => 'clave-segura'])->assertRedirect('/');
        foreach (['/', '/clientes', '/expedientes', '/tramites', '/parametros', '/administracion'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->assertSame($tres->id, Bitacora::withoutGlobalScope(EstudioScope::class)->where('usuario_id', Auth::id())->value('estudio_id'));
    }

    public function test_el_superadmin_se_crea_desde_la_consola(): void
    {
        $this->artisan('plataforma:crear-superadmin')
            ->expectsQuestion('Nombre', 'Dueño')
            ->expectsQuestion('Email', 'dueno@plataforma.test')
            ->expectsQuestion('Contraseña (mínimo 8 caracteres; no se muestra al escribir)', 'clave-segura')
            ->assertSuccessful();

        $this->post('/login', ['email' => 'dueno@plataforma.test', 'password' => 'clave-segura'])->assertRedirect('/plataforma/estudios');
    }

    // Si alguien agrega una tabla con estudio_id y se olvida de la validación o del modelo,
    // esto falla.
    public function test_todas_las_tablas_con_estudio_estan_registradas(): void
    {
        $conColumna = collect(Schema::getTables(DB::getDatabaseName()))
            ->pluck('name')
            ->filter(fn ($tabla) => Schema::hasColumn($tabla, 'estudio_id'))
            ->sort()->values()->all();

        $conColumna = array_values(array_diff($conColumna, Estudio::TABLAS_PLATAFORMA));
        $this->assertSame(collect(Estudio::TABLAS)->sort()->values()->all(), $conColumna);

        $filtradas = collect(glob(app_path('Models/*.php')))
            ->map(fn ($archivo) => 'App\\Models\\' . basename($archivo, '.php'))
            ->filter(fn ($clase) => isset((new $clase())->getGlobalScopes()[EstudioScope::class]))
            ->map(fn ($clase) => (new $clase())->getTable())
            ->sort()->values()->all();

        $this->assertSame($conColumna, $filtradas);
    }
}
