<?php

namespace Tests\Feature;

use App\Models\DatosCobro;
use App\Models\Estudio;
use App\Models\NotificacionPago;
use App\Models\PagoEstudio;
use App\Models\Rol;
use App\Models\User;
use App\Services\CrearEstudio;
use App\Support\EstudioActual;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MensualidadTest extends TestCase
{
    use RefreshDatabase;

    private Estudio $estudio;
    private User $super;

    protected function setUp(): void
    {
        parent::setUp();

        $this->estudio = app(CrearEstudio::class)->crear(
            ['nombre' => 'Estudio', 'slug' => 'estudio', 'mensualidad' => 150],
            ['name' => 'Admin', 'email' => 'admin@estudio.test', 'password' => 'clave-segura']
        );
        $this->super = new User(['name' => 'Dueño', 'email' => 'dueno@plataforma.test', 'password' => 'clave-segura', 'activo' => true]);
        $this->super->es_superadmin = true;
        $this->super->save();
    }

    private function vence(string $fecha): void
    {
        $this->estudio->refresh();
        $this->estudio->fijarVencimiento(Carbon::parse($fecha));
        $this->estudio->save();
    }

    private function hoy(string $fecha): void
    {
        $this->travelTo(Carbon::parse("{$fecha} 10:00"));
    }

    private function pagar(string $fecha, int $meses = 1)
    {
        return $this->actingAs($this->super)->post("/plataforma/estudios/{$this->estudio->id}/pagos",
            ['fecha' => $fecha, 'meses' => $meses, 'monto' => 150 * $meses, 'metodo' => 'qr']);
    }

    private function assertVence(?string $fecha): void
    {
        $this->assertSame($fecha, $this->estudio->fresh()->vence_el?->toDateString());
    }

    private function admin(): User
    {
        return User::withoutGlobalScopes()->where('email', 'admin@estudio.test')->first();
    }

    public function test_avisa_tolera_y_suspende_segun_la_fecha(): void
    {
        $this->vence('2027-03-15');
        $aviso = 'La mensualidad de tu estudio';

        $this->hoy('2027-03-07');
        $this->actingAs($this->admin())->get('/expedientes')->assertOk()->assertDontSee($aviso);
        $this->hoy('2027-03-08');
        $this->actingAs($this->admin())->get('/expedientes')->assertOk()->assertSee('vence en 7 días')->assertSee('Bs 150.00');
        $this->hoy('2027-03-15');
        $this->actingAs($this->admin())->get('/expedientes')->assertOk()->assertSee('vence hoy')->assertSee('20/03/2027');
        $this->hoy('2027-03-19');
        $this->actingAs($this->admin())->get('/expedientes')->assertOk()->assertSee('venció el 15/03/2027');
        $this->get('/estudio/estudio/rastreo')->assertOk();

        $this->hoy('2027-03-20');
        $this->actingAs($this->admin())->get('/expedientes')->assertRedirect('/login');
        $this->assertGuest();
        $this->post('/login', ['email' => 'admin@estudio.test', 'password' => 'clave-segura'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->get('/estudio/estudio/login')->assertNotFound();
        $this->get('/estudio/estudio/rastreo')->assertNotFound();

        // Al registrar el pago vuelve al instante.
        $this->pagar('2027-03-20')->assertSessionHasNoErrors();
        $this->actingAs($this->admin())->get('/expedientes')->assertOk()->assertDontSee($aviso);
    }

    public function test_el_aviso_es_solo_para_el_administrador(): void
    {
        $this->vence('2027-03-15');
        $this->hoy('2027-03-14');
        $pasante = EstudioActual::ejecutar($this->estudio, fn () => User::create(['name' => 'P', 'email' => 'p@estudio.test', 'password' => 'clave-segura', 'activo' => true,
            'role_id' => Rol::where('nombre', 'Pasante')->value('id')]));

        $this->actingAs($pasante)->get('/expedientes')->assertOk()->assertDontSee('La mensualidad de tu estudio');
        $this->actingAs($this->admin())->get('/expedientes')->assertSee('vence mañana');
    }

    public function test_pagar_antes_o_un_poco_tarde_no_corre_la_fecha(): void
    {
        $this->vence('2027-03-15');
        $this->hoy('2027-03-10');
        $this->pagar('2027-03-10');
        $this->assertVence('2027-04-15');

        $this->hoy('2027-04-25');
        $this->pagar('2027-04-18'); // pagó dentro de la tolerancia, aunque se registró después
        $this->assertVence('2027-05-15');
    }

    public function test_si_estaba_suspendido_cuenta_desde_el_dia_del_pago(): void
    {
        $this->vence('2027-03-15');
        $this->hoy('2027-05-02');
        $this->pagar('2027-05-02', 3);
        $this->assertVence('2027-08-02');
    }

    public function test_el_dia_31_se_ajusta_al_mes_corto_y_despues_vuelve(): void
    {
        $this->vence('2027-01-31');
        $this->hoy('2027-01-30');
        $this->pagar('2027-01-30');
        $this->assertVence('2027-02-28');

        // Guardar la ficha sin tocar la fecha no pierde el día original.
        $this->put("/plataforma/estudios/{$this->estudio->id}", ['nombre' => 'Estudio', 'slug' => 'estudio', 'activo' => 1, 'mensualidad' => 200, 'vence_el' => '2027-02-28'])->assertSessionHasNoErrors();

        $this->pagar('2027-01-30');
        $this->assertVence('2027-03-31');
        $this->pagar('2027-01-30', 11);
        $this->assertVence('2028-02-29');
    }

    public function test_sin_vencimiento_no_se_suspende_y_el_primer_pago_lo_inicia(): void
    {
        $this->hoy('2035-01-10');
        $this->actingAs($this->admin())->get('/expedientes')->assertOk();
        $this->pagar('2035-01-10');
        $this->assertVence('2035-02-10');
    }

    public function test_solo_se_anula_el_ultimo_pago(): void
    {
        $this->vence('2027-03-15');
        $this->hoy('2027-03-10');
        $this->pagar('2027-03-10');
        $this->pagar('2027-03-10', 2);
        $this->assertVence('2027-06-15');
        [$ultimo, $primero] = PagoEstudio::orderByDesc('id')->get()->all();
        $url = "/plataforma/estudios/{$this->estudio->id}/pagos";

        $this->delete("{$url}/{$primero->id}")->assertSessionHas('error');
        $this->assertVence('2027-06-15');
        $this->delete("{$url}/{$ultimo->id}")->assertSessionHas('success');
        $this->assertVence('2027-04-15');

        $this->vence('2027-12-01');
        $this->delete("{$url}/{$primero->id}")->assertSessionHas('error');
        $this->assertVence('2027-12-01');
    }

    public function test_pantallas_validacion_y_permisos(): void
    {
        $this->vence('2027-03-15');
        $this->hoy('2027-03-16');
        $url = "/plataforma/estudios/{$this->estudio->id}/pagos";

        $this->pagar('2027-03-17')->assertSessionHasErrors('fecha');
        $this->pagar('2027-03-16', 0)->assertSessionHasErrors('meses');
        $this->get('/plataforma/estudios')->assertOk()->assertSee('Vencido')->assertSee('15/03/2027')->assertSee('Bs 150.00');
        $this->get($url)->assertOk()->assertSee('Venció hace 1 día');
        $this->pagar('2027-03-16');
        $this->get($url)->assertOk()->assertSee('15/04/2027')->assertSee('Anular');

        $this->actingAs($this->admin())->get($url)->assertForbidden();
        $this->post($url, [])->assertForbidden();
        $this->delete("{$url}/" . PagoEstudio::value('id'))->assertForbidden();

        $this->actingAs($this->super)->post('/plataforma/estudios', ['nombre' => 'Nuevo', 'slug' => 'nuevo', 'mensualidad' => 99.5, 'vence_el' => '2027-03-31',
            'admin_name' => 'N', 'admin_email' => 'n@nuevo.test', 'admin_password' => 'clave-segura', 'admin_password_confirmation' => 'clave-segura'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('estudios', ['slug' => 'nuevo', 'dia_vencimiento' => 31, 'mensualidad' => 99.5]);
    }

    private function cargarQr(array $datos = [])
    {
        return $this->actingAs($this->super)->put('/plataforma/cobro', $datos + [
            'qr' => UploadedFile::fake()->image('qr.png', 300, 300), 'instrucciones' => 'Cuenta 123-456', 'whatsapp' => '70000000',
        ]);
    }

    public function test_el_superadmin_carga_cambia_y_quita_el_qr(): void
    {
        Storage::fake('local');
        $this->cargarQr()->assertSessionHasNoErrors();
        $primero = DatosCobro::actual()->qr;
        Storage::disk('local')->assertExists($primero);
        $this->get('/plataforma/cobro')->assertOk()->assertSee('Cambiar imagen');
        $url = DatosCobro::actual()->qr_url;
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get('/mensualidad/qr')->assertForbidden(); // sin firma

        // Guardar sin elegir archivo conserva el QR; subir otro reemplaza al anterior.
        $this->put('/plataforma/cobro', ['instrucciones' => 'Otra'])->assertSessionHasNoErrors();
        $this->assertSame($primero, DatosCobro::actual()->qr);
        $this->cargarQr();
        Storage::disk('local')->assertMissing($primero);
        $this->assertNotSame($url, DatosCobro::actual()->qr_url);
        $this->put('/plataforma/cobro', ['quitar_qr' => 1])->assertSessionHasNoErrors();
        $this->assertNull(DatosCobro::actual()->qr);
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertSame(1, DatosCobro::count());

        $this->cargarQr(['qr' => UploadedFile::fake()->create('virus.svg', 10, 'image/svg+xml')])->assertSessionHasErrors('qr');
        $this->cargarQr(['whatsapp' => 'abc'])->assertSessionHasErrors('whatsapp');
        $this->actingAs($this->admin())->get('/plataforma/cobro')->assertForbidden();
        $this->put('/plataforma/cobro', ['instrucciones' => 'Mi cuenta'])->assertForbidden();
    }

    public function test_el_administrador_ve_como_pagar(): void
    {
        Storage::fake('local');
        $this->vence('2027-03-15');
        $this->hoy('2027-03-10');
        $this->actingAs($this->admin())->get('/expedientes')->assertOk()->assertSee('Comunicate con Metaline Legal');

        $this->cargarQr();
        $this->actingAs($this->admin())->get('/expedientes')->assertSee('Pagar ahora')->assertSee('ventana-pago')->assertSee('mensualidad/qr?')->assertSee('Cuenta 123-456')->assertSee('wa.me/59170000000')->assertSee('Bs 150.00');

        $pasante = EstudioActual::ejecutar($this->estudio, fn () => User::create(['name' => 'P', 'email' => 'p@estudio.test', 'password' => 'clave-segura', 'activo' => true,
            'role_id' => Rol::where('nombre', 'Pasante')->value('id')]));
        $this->actingAs($pasante)->get('/expedientes')->assertOk()->assertDontSee('ventana-pago')->assertDontSee('Cuenta 123-456');
    }

    public function test_el_administrador_suspendido_ve_el_qr_en_el_login(): void
    {
        Storage::fake('local');
        $this->cargarQr();
        $this->post('/logout');
        EstudioActual::ejecutar($this->estudio, fn () => User::create(['name' => 'P', 'email' => 'p@estudio.test', 'password' => 'clave-segura', 'activo' => true,
            'role_id' => Rol::where('nombre', 'Pasante')->value('id')]));
        $this->vence('2027-03-15');
        $this->hoy('2027-03-25');
        $entrar = fn (string $email, string $clave) => $this->from('/login')->followingRedirects()->post('/login', ['email' => $email, 'password' => $clave]);

        $entrar('admin@estudio.test', 'mala')->assertOk()->assertDontSee('Cuenta 123-456');
        $entrar('p@estudio.test', 'clave-segura')->assertOk()->assertSee('suspendida')->assertDontSee('Cuenta 123-456');
        $entrar('admin@estudio.test', 'clave-segura')->assertOk()->assertSee('Cuenta 123-456')->assertSee('mensualidad/qr?');
        $this->assertGuest();
        $this->get('/login')->assertDontSee('Cuenta 123-456');

        // También si la suspensión lo agarra con la sesión abierta.
        $this->actingAs($this->admin())->followingRedirects()->get('/expedientes')->assertSee('Cuenta 123-456');
        $this->assertGuest();

        // Suspendido a mano: no se le ofrece pagar.
        $this->estudio->refresh()->update(['activo' => false]);
        $entrar('admin@estudio.test', 'clave-segura')->assertSee('suspendida')->assertDontSee('Cuenta 123-456');
    }

    private function notificar(array $datos = [], ?string $url = null)
    {
        return $this->from('/expedientes')->post($url ?? DatosCobro::urlNotificar($this->estudio), $datos);
    }

    public function test_el_estudio_notifica_el_pago_y_el_superadmin_lo_confirma(): void
    {
        Storage::fake('local');
        $this->vence('2027-03-15');
        $this->hoy('2027-03-14');

        $this->actingAs($this->admin());
        $this->notificar(['comprobante' => UploadedFile::fake()->image('c.png')])->assertRedirect('/expedientes')->assertSessionHas('success');
        $this->notificar()->assertRedirect(); // doble clic: sigue habiendo uno, con su comprobante
        $aviso = NotificacionPago::sole();
        $this->assertNotNull($aviso->comprobante);
        $this->get('/expedientes')->assertSee('Ya avisaste tu pago')->assertDontSee('Pagar ahora');
        $this->assertVence('2027-03-15'); // avisar no acredita nada

        $comprobante = "/plataforma/avisos-de-pago/{$aviso->id}/comprobante";
        $this->get($comprobante)->assertForbidden();
        $this->patch("/plataforma/avisos-de-pago/{$aviso->id}/rechazar")->assertForbidden();

        $this->actingAs($this->super)->get('/plataforma/estudios')->assertSee('Pagos por confirmar (1)')->assertSee($comprobante);
        $this->get($comprobante)->assertOk();
        $this->get('/plataforma/ingresos')->assertSee('Pagos por confirmar (1)');
        $this->pagar('2027-03-14')->assertSessionHasNoErrors();
        $this->assertSame('confirmada', $aviso->fresh()->estado);
        $this->assertSame(PagoEstudio::value('id'), $aviso->fresh()->pago_id);
        $this->get('/plataforma/estudios')->assertDontSee('Pagos por confirmar');
    }

    public function test_si_el_pago_no_llego_el_administrador_se_entera(): void
    {
        $this->vence('2027-03-15');
        $this->hoy('2027-03-14');
        $this->actingAs($this->admin());
        $this->notificar();
        $this->actingAs($this->super)->patch('/plataforma/avisos-de-pago/' . NotificacionPago::value('id') . '/rechazar')->assertSessionHas('success');

        $this->actingAs($this->admin())->get('/expedientes')->assertSee('No encontramos el pago')->assertSee('Pagar ahora');
        $this->notificar();
        $this->get('/expedientes')->assertDontSee('No encontramos el pago')->assertSee('lo estamos revisando');
        $this->assertSame(2, NotificacionPago::count());

        // Si después se registra el pago, el rechazo viejo ya no se muestra.
        NotificacionPago::query()->update(['estado' => 'rechazada', 'atendida_at' => now()]);
        $this->pagar('2027-03-14');
        $this->actingAs($this->admin())->get('/expedientes')->assertDontSee('No encontramos el pago');
    }

    public function test_un_estudio_suspendido_notifica_desde_el_login(): void
    {
        $this->vence('2027-03-15');
        $this->hoy('2027-03-25');
        $this->from('/login')->followingRedirects()->post('/login', ['email' => 'admin@estudio.test', 'password' => 'clave-segura'])
            ->assertSee('Notificar pago')->assertSee('/notificar?expires=');
        $this->from('/login')->followingRedirects()->post(DatosCobro::urlNotificar($this->estudio))
            ->assertOk()->assertSee('Gracias, recibimos tu aviso')->assertSee('Ya avisaste tu pago');
        $this->assertGuest();
        $this->assertSame(1, NotificacionPago::pendientes()->count());
    }

    public function test_notificar_exige_el_enlace_firmado_y_un_archivo_valido(): void
    {
        $this->actingAs($this->admin());
        $this->notificar([], "/mensualidad/{$this->estudio->id}/notificar")->assertForbidden();
        $otro = Estudio::factory()->create();
        $this->notificar([], str_replace("/{$this->estudio->id}/", "/{$otro->id}/", DatosCobro::urlNotificar($this->estudio)))->assertForbidden();
        $this->notificar(['comprobante' => UploadedFile::fake()->create('x.html', 5, 'text/html')])->assertSessionHasErrors('comprobante');
        $this->assertSame(0, NotificacionPago::count());

        $url = DatosCobro::urlNotificar($this->estudio);
        $this->travel(2)->days();
        $this->notificar([], $url)->assertForbidden();
    }

    public function test_un_pago_no_reactiva_lo_que_se_suspendio_a_mano(): void
    {
        $this->estudio->update(['activo' => false]);
        $this->pagar(today()->toDateString())->assertSessionHas('success', fn ($m) => str_contains($m, 'sigue suspendido'));
        $this->actingAs($this->admin())->get('/expedientes')->assertRedirect('/login');
    }
}
