<?php

namespace Tests\Feature;

use App\Models\Bitacora;
use App\Models\Estudio;
use App\Models\RegistroPlataforma;
use App\Models\Scopes\EstudioScope;
use App\Models\User;
use App\Services\CrearEstudio;
use App\Support\CodigoTemporal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

class SeguridadSuperadminTest extends TestCase
{
    use RefreshDatabase;

    private User $super;
    private Estudio $estudio;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2027-03-10 10:00:00'));
        $this->super = new User(['name' => 'Dueño', 'email' => 'dueno@plataforma.test', 'password' => 'clave-segura', 'activo' => true]);
        $this->super->es_superadmin = true;
        $this->super->save();
        $this->estudio = app(CrearEstudio::class)->crear(['nombre' => 'Estudio', 'slug' => 'estudio', 'telefono' => '70000000'],
            ['name' => "Ana O'Brien", 'email' => 'admin@estudio.test', 'password' => 'clave-vieja']);
        $this->admin = $this->estudio->usuarios()->first();
    }

    private function entrar(string $email = 'dueno@plataforma.test', string $clave = 'clave-segura')
    {
        return $this->post('/login', ['email' => $email, 'password' => $clave]);
    }

    // Activa y devuelve [secreto, códigos de recuperación], ya sin sesión.
    private function activar(): array
    {
        $this->entrar();
        $this->get('/plataforma/seguridad')->assertOk()->assertSee('data:image/svg+xml;base64,', false);
        $secreto = session('dos_pasos_nuevo');
        $this->post('/plataforma/seguridad', ['clave' => 'clave-segura', 'codigo' => CodigoTemporal::codigo($secreto, CodigoTemporal::intervalo())])->assertSessionHasNoErrors();
        $codigos = session('codigos');
        $this->get('/plataforma/seguridad')->assertSee($codigos[0]);
        $this->get('/plataforma/seguridad')->assertDontSee($codigos[0]);
        $this->post('/logout');
        $this->travel(2)->minutes();

        return [$secreto, $codigos];
    }

    public function test_los_codigos_cumplen_el_estandar(): void
    {
        // Valores de prueba de la RFC 6238 (SHA-1, últimos 6 dígitos).
        $secreto = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';
        foreach ([59 => '287082', 1111111109 => '081804', 1111111111 => '050471', 1234567890 => '005924', 2000000000 => '279037'] as $momento => $codigo) {
            $this->assertSame($codigo, CodigoTemporal::codigo($secreto, CodigoTemporal::intervalo($momento)));
        }
    }

    public function test_activar_exige_contrasena_y_un_codigo_correcto(): void
    {
        $this->entrar();
        $this->get('/plataforma/seguridad');
        $codigo = CodigoTemporal::codigo(session('dos_pasos_nuevo'), CodigoTemporal::intervalo());

        $this->post('/plataforma/seguridad', ['clave' => 'mala', 'codigo' => $codigo])->assertSessionHasErrors('clave');
        $this->post('/plataforma/seguridad', ['clave' => 'clave-segura', 'codigo' => '000000'])->assertSessionHasErrors('codigo');
        $this->assertFalse($this->super->fresh()->tieneDosPasos());
    }

    public function test_con_la_contrasena_sola_no_se_puede_hacer_nada(): void
    {
        [$secreto] = $this->activar();
        $this->assertStringNotContainsString($secreto, DB::table('users')->where('id', $this->super->id)->value('dos_pasos_secreto'));

        $this->entrar();
        foreach (['/plataforma/estudios', '/plataforma/ingresos', '/respaldos', '/plataforma/seguridad', '/'] as $url) {
            $this->get($url)->assertRedirect('/verificacion');
        }
        $this->post('/respaldos')->assertRedirect('/verificacion');
        $this->put('/password', ['current_password' => 'clave-segura', 'password' => 'otra-clave-1', 'password_confirmation' => 'otra-clave-1'])->assertRedirect('/verificacion');
        $this->delete('/plataforma/seguridad', ['clave' => 'clave-segura', 'codigo' => '1'])->assertRedirect('/verificacion');

        $this->get('/verificacion')->assertOk();
        $codigo = CodigoTemporal::codigo($secreto, CodigoTemporal::intervalo());
        $this->post('/verificacion', ['codigo' => $codigo])->assertRedirect('/plataforma/estudios');
        $this->get('/plataforma/estudios')->assertOk();

        // El mismo código no sirve otra vez.
        $this->post('/logout');
        $this->entrar();
        $this->post('/verificacion', ['codigo' => $codigo])->assertSessionHasErrors('codigo');
        $this->get('/plataforma/estudios')->assertRedirect('/verificacion');
    }

    public function test_codigos_de_recuperacion_y_limite_de_intentos(): void
    {
        [$secreto, $codigos] = $this->activar();
        $this->entrar();
        $this->post('/verificacion', ['codigo' => strtoupper($codigos[0])])->assertSessionHasNoErrors();
        $this->assertCount(7, $this->super->fresh()->dos_pasos_codigos);
        $this->post('/logout');

        $this->entrar();
        $this->post('/verificacion', ['codigo' => $codigos[0]])->assertSessionHasErrors('codigo');
        for ($i = 0; $i < 4; $i++) {
            $this->post('/verificacion', ['codigo' => '000000']);
        }
        // Bloqueado aunque ahora el código sea correcto.
        $this->post('/verificacion', ['codigo' => CodigoTemporal::codigo($secreto, CodigoTemporal::intervalo())])->assertSessionHasErrors('codigo');
        $this->travel(6)->minutes();
        $this->post('/verificacion', ['codigo' => CodigoTemporal::codigo($secreto, CodigoTemporal::intervalo())])->assertSessionHasNoErrors();

        $this->travel(1)->minutes();
        $this->delete('/plataforma/seguridad', ['clave' => 'clave-segura', 'codigo' => CodigoTemporal::codigo($secreto, CodigoTemporal::intervalo())])->assertSessionHasNoErrors();
        $this->assertFalse($this->super->fresh()->tieneDosPasos());
    }

    public function test_salida_de_emergencia_por_consola(): void
    {
        $this->activar();
        $this->artisan('plataforma:quitar-dos-pasos', ['email' => 'admin@estudio.test'])->assertFailed();
        $this->artisan('plataforma:quitar-dos-pasos', ['email' => 'dueno@plataforma.test'])->assertSuccessful();
        $this->entrar()->assertRedirect('/plataforma/estudios');
        $this->get('/plataforma/estudios')->assertOk();
    }

    public function test_enlace_para_el_administrador_que_no_puede_entrar(): void
    {
        $url = "/plataforma/estudios/{$this->estudio->id}/administradores/{$this->admin->id}/acceso";
        $this->actingAs($this->admin)->post($url)->assertForbidden();

        $this->actingAs($this->super)->get("/plataforma/estudios/{$this->estudio->id}/edit")->assertOk()->assertSee('admin@estudio.test');
        $this->post($url)->assertSessionHasNoErrors();
        $enlace = session('enlace_admin')['url'];
        $this->get("/plataforma/estudios/{$this->estudio->id}/edit")->assertSee($enlace)->assertSee('wa.me/59170000000');
        $this->post('/logout');

        $this->get($enlace)->assertOk()->assertSee("Ana O'Brien");
        $this->get(str_replace('/acceso/', '/estudio/estudio/acceso/', $enlace))->assertSee('ya no sirve'); // no es el de clientes
        $this->post($enlace, ['password' => 'clave-nueva-1', 'password_confirmation' => 'clave-nueva-1'])->assertRedirect('/login');
        $this->get($enlace)->assertSee('ya no sirve');
        $this->entrar('admin@estudio.test', 'clave-vieja')->assertSessionHasErrors('email');
        $this->entrar('admin@estudio.test', 'clave-nueva-1')->assertSessionHasNoErrors();

        // El estudio puede ver que hubo intervención, sin el enlace.
        $this->get('/bitacora')->assertOk()->assertSee('Soporte de la plataforma creó un enlace de acceso');
        $this->assertStringNotContainsString(basename($enlace), RegistroPlataforma::all()->toJson() . Bitacora::withoutGlobalScope(EstudioScope::class)->get()->toJson());
    }

    public function test_el_enlace_del_administrador_vence_y_no_sirve_para_otros_usuarios(): void
    {
        [$otro] = [app(CrearEstudio::class)->crear(['nombre' => 'Otro', 'slug' => 'otro'], ['name' => 'B', 'email' => 'b@otro.test', 'password' => 'clave-segura'])];
        $this->actingAs($this->super);
        $this->post("/plataforma/estudios/{$otro->id}/administradores/{$this->admin->id}/acceso")->assertNotFound();
        $this->post("/plataforma/estudios/{$this->estudio->id}/administradores/{$this->super->id}/acceso")->assertNotFound();

        $this->post("/plataforma/estudios/{$this->estudio->id}/administradores/{$this->admin->id}/acceso");
        $enlace = session('enlace_admin')['url'];
        $this->travel(25)->hours();
        $this->get($enlace)->assertSee('ya no sirve');
    }

    public function test_el_registro_guarda_lo_que_se_hizo_y_no_se_puede_alterar(): void
    {
        $this->entrar();
        $datos = ['nombre' => 'Estudio', 'slug' => 'estudio', 'telefono' => '70000000', 'mensualidad' => 200, 'vence_el' => '2027-04-01'];
        $this->put("/plataforma/estudios/{$this->estudio->id}", $datos + ['activo' => 1]);
        $this->put("/plataforma/estudios/{$this->estudio->id}", $datos + ['activo' => 1]); // sin cambios: no se anota
        $this->put("/plataforma/estudios/{$this->estudio->id}", $datos + ['activo' => 0]);
        $this->post("/plataforma/estudios/{$this->estudio->id}/pagos", ['fecha' => '2027-03-10', 'meses' => 1, 'monto' => 200, 'metodo' => 'qr']);
        $this->get('/respaldos/respaldo-2026-01-01_000000.zip')->assertNotFound();

        $this->assertSame(['Inició sesión', 'Editó el estudio', 'Suspendió el estudio', 'Registró un pago de Bs 200.00 por 1 mes(es)'], RegistroPlataforma::orderBy('id')->pluck('descripcion')->all());
        $this->assertSame(['Mensualidad' => [null, '200.00'], 'Vence' => [null, '01/04/2027']], RegistroPlataforma::where('descripcion', 'Editó el estudio')->sole()->cambios);
        $this->get("/plataforma/registro?estudio={$this->estudio->id}")->assertOk()->assertSee('01/05/2027')->assertDontSee('Inició sesión');

        $this->estudio->refresh()->update(['activo' => true]);
        $this->actingAs($this->admin->fresh())->get('/plataforma/registro')->assertForbidden();
        $this->expectException(LogicException::class);
        RegistroPlataforma::first()->delete();
    }
}
