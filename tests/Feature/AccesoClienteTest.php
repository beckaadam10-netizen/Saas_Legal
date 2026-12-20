<?php

namespace Tests\Feature;

use App\Models\Bitacora;
use App\Models\Cliente;
use App\Models\Estudio;
use App\Models\Rol;
use App\Models\TipoTramite;
use App\Models\Tramite;
use App\Models\User;
use App\Services\CrearEstudio;
use App\Support\EstudioActual;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AccesoClienteTest extends TestCase
{
    use RefreshDatabase;

    private Estudio $estudio;
    private User $admin;
    private Cliente $cliente;

    protected function setUp(): void
    {
        parent::setUp();

        $this->estudio = app(CrearEstudio::class)->crear(
            ['nombre' => 'Estudio', 'slug' => 'estudio'],
            ['name' => 'Admin', 'email' => 'admin@estudio.test', 'password' => 'clave-segura']
        );
        $this->admin = $this->estudio->usuarios()->first();
        $this->cliente = EstudioActual::ejecutar($this->estudio, function () {
            $cliente = Cliente::create(['nombre' => 'Ana', 'apellido' => 'Suárez', 'dni' => '1234567', 'telefono' => '70000000', 'tipo' => 'persona_fisica', 'activo' => true]);
            Tramite::create(['codigo' => 'T-1', 'nombre' => 'Trámite de Ana', 'cliente_id' => $cliente->id, 'tipo_tramite_id' => TipoTramite::value('id'),
                'estado' => 'iniciado', 'prioridad' => 'media', 'fecha_inicio' => today()]);

            return $cliente;
        });
    }

    private function invitar(): string
    {
        $this->actingAs($this->admin)->post("/clientes/{$this->cliente->id}/acceso")->assertSessionHasNoErrors();
        $enlace = session('enlace_acceso');
        $this->get("/clientes/{$this->cliente->id}")->assertOk()->assertSee($enlace)->assertSee('wa.me');
        $this->post('/logout');

        return $enlace;
    }

    private function entrar(string $clave, string $usuario = '1234567')
    {
        return $this->post('/estudio/estudio/login', ['email' => $usuario, 'password' => $clave]);
    }

    public function test_el_dni_ya_no_sirve_como_contrasena(): void
    {
        $this->entrar('1234567')->assertSessionHasErrors('email');
        $this->entrar('1234567', 'Ana Suárez')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_el_cliente_elige_su_contrasena_con_un_enlace_de_un_solo_uso(): void
    {
        $enlace = $this->invitar();

        $this->get($enlace)->assertOk()->assertSee('Ana Suárez');
        $this->post($enlace, ['password' => 'x1234567x', 'password_confirmation' => 'x1234567x'])->assertSessionHasErrors('password');
        $this->post($enlace, ['password' => 'corta', 'password_confirmation' => 'corta'])->assertSessionHasErrors('password');
        $this->post($enlace, ['password' => 'mi-clave-nueva', 'password_confirmation' => 'mi-clave-nueva'])->assertRedirect('/estudio/estudio/login');

        // Ya usado: ni muestra el formulario ni cambia la contraseña.
        $this->get($enlace)->assertOk()->assertSee('ya no sirve')->assertDontSee('Ana Suárez');
        $this->post($enlace, ['password' => 'otra-distinta', 'password_confirmation' => 'otra-distinta']);

        $this->entrar('otra-distinta')->assertSessionHasErrors('email');
        $this->entrar('mi-clave-nueva')->assertSessionHasNoErrors();
        $this->assertSame($this->cliente->id, Auth::user()->cliente_id);
        $this->get('/tramites')->assertOk()->assertSee('Trámite de Ana');
    }

    public function test_el_enlace_vence_y_uno_nuevo_anula_el_anterior(): void
    {
        $primero = $this->invitar();
        $segundo = $this->invitar();

        $this->get($primero)->assertSee('ya no sirve');
        $this->get($segundo)->assertSee('Ana Suárez');

        $this->travel(User::DIAS_ENLACE_ACCESO + 1)->days();
        $this->get($segundo)->assertSee('ya no sirve');
    }

    public function test_el_enlace_no_sirve_en_otro_estudio(): void
    {
        app(CrearEstudio::class)->crear(['nombre' => 'Otro', 'slug' => 'otro'], ['name' => 'B', 'email' => 'b@otro.test', 'password' => 'clave-segura']);

        $this->get(str_replace('/estudio/estudio/', '/estudio/otro/', $this->invitar()))->assertSee('ya no sirve');
    }

    public function test_editar_al_cliente_no_le_cambia_la_contrasena_y_desactivarlo_le_corta_el_acceso(): void
    {
        $enlace = $this->invitar();
        $this->post($enlace, ['password' => 'mi-clave-nueva', 'password_confirmation' => 'mi-clave-nueva']);

        $datos = ['nombre' => 'Ana María', 'apellido' => 'Suárez', 'dni' => '1234567', 'email' => 'ana@correo.test', 'tipo' => 'persona_fisica'];
        $this->actingAs($this->admin)->put("/clientes/{$this->cliente->id}", $datos + ['activo' => 1])->assertSessionHasNoErrors();
        $this->post('/logout');
        $this->entrar('mi-clave-nueva', 'ana@correo.test')->assertSessionHasNoErrors();
        $this->assertSame('Ana María Suárez', Auth::user()->name);
        $this->post('/logout');

        $this->actingAs($this->admin)->put("/clientes/{$this->cliente->id}", $datos + ['activo' => 0]);
        $this->post('/logout');
        $this->entrar('mi-clave-nueva')->assertSessionHasErrors('email');
        $this->entrar('mi-clave-nueva', 'ana@correo.test')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_la_consulta_publica_pide_el_codigo_privado(): void
    {
        $this->get('/estudio/estudio/rastreo?' . http_build_query(['nombre' => 'Ana Suárez', 'dni' => '1234567']))
            ->assertOk()->assertDontSee('Trámite de Ana')->assertSee('ya no funciona');
        $this->post('/estudio/estudio/rastreo', ['nombre' => 'Ana Suárez', 'dni' => '1234567'])->assertSessionHasErrors('codigo');
        $this->post('/estudio/estudio/rastreo', ['codigo' => 'AAAA-AAAA-AAAA'])->assertOk()->assertSee('No encontramos ese código');

        $this->get($this->cliente->codigo_consulta ? "/estudio/estudio/rastreo?codigo={$this->cliente->codigo_consulta}" : '')->assertOk()->assertSee('Trámite de Ana');
        $this->post('/estudio/estudio/rastreo', ['codigo' => strtolower($this->cliente->codigo_consulta_legible)])->assertSee('Trámite de Ana');

        $this->actingAs($this->admin)->post("/clientes/{$this->cliente->id}/codigo")->assertSessionHasNoErrors();
        $this->get("/estudio/estudio/rastreo?codigo={$this->cliente->codigo_consulta}")->assertDontSee('Trámite de Ana');
    }

    public function test_la_consulta_publica_limita_los_intentos(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->get("/estudio/estudio/rastreo?codigo=X{$i}")->assertOk();
        }
        $this->get('/estudio/estudio/rastreo?codigo=X')->assertStatus(429);
    }

    public function test_solo_quien_puede_modificar_clientes_da_accesos_y_queda_en_la_bitacora(): void
    {
        $pasante = EstudioActual::ejecutar($this->estudio, fn () => User::create(['name' => 'Pasante', 'email' => 'p@estudio.test', 'password' => 'clave-segura', 'activo' => true,
            'role_id' => Rol::where('nombre', 'Pasante')->value('id')]));

        $this->actingAs($pasante)->post("/clientes/{$this->cliente->id}/acceso")->assertForbidden();
        $this->post("/clientes/{$this->cliente->id}/codigo")->assertForbidden();
        $this->get("/clientes/{$this->cliente->id}")->assertOk()->assertDontSee($this->cliente->codigo_consulta_legible);

        $enlace = $this->invitar();
        EstudioActual::ejecutar($this->estudio, function () use ($enlace) {
            $this->assertTrue(Bitacora::where('descripcion', 'Generó un enlace de acceso para Ana Suárez')->exists());
            $registro = Bitacora::all()->toJson();
            $this->assertStringNotContainsString(basename($enlace), $registro);
            $this->assertStringNotContainsString($this->cliente->codigo_consulta, $registro);
        });
    }
}
