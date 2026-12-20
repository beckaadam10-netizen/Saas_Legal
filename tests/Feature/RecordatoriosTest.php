<?php

namespace Tests\Feature;

use App\Mail\RecordatorioDiario;
use App\Models\Abogado;
use App\Models\Audiencia;
use App\Models\Cliente;
use App\Models\EstadoExpediente;
use App\Models\Estudio;
use App\Models\Expediente;
use App\Models\Rol;
use App\Models\Seguimiento;
use App\Models\TipoActuacion;
use App\Models\TipoAudiencia;
use App\Models\User;
use App\Services\CrearEstudio;
use App\Support\EstudioActual;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RecordatoriosTest extends TestCase
{
    use RefreshDatabase;

    private Estudio $estudio;
    private Expediente $expediente;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->travelTo(Carbon::parse('2027-03-10 07:00')); // miércoles
        [$this->estudio, $this->expediente] = $this->estudio('uno');
    }

    private function estudio(string $slug): array
    {
        $estudio = app(CrearEstudio::class)->crear(['nombre' => "Estudio {$slug}", 'slug' => $slug],
            ['name' => 'Admin', 'email' => "admin@{$slug}.test", 'password' => 'clave-segura']);

        return [$estudio, EstudioActual::ejecutar($estudio, function () use ($slug) {
            $cliente = Cliente::create(['nombre' => 'Ana', 'apellido' => 'Suárez', 'dni' => '123', 'telefono' => '70000000', 'tipo' => 'persona_fisica', 'activo' => true]);
            $abogado = Abogado::create(['nombre' => "Abogado {$slug}", 'email' => "abogado@{$slug}.test", 'activo' => true]);

            return Expediente::create(['numero' => 'N-1', 'caratula' => "Caso {$slug}", 'cliente_id' => $cliente->id, 'abogado_id' => $abogado->id, 'tipo_causa' => 'civil',
                'estado_expediente_id' => EstadoExpediente::where('nombre', 'Activo')->value('id')]);
        })];
    }

    private function audiencia(string $titulo, string $fecha, array $datos = [], ?Expediente $expediente = null): Audiencia
    {
        $expediente ??= $this->expediente;

        return EstudioActual::ejecutar($expediente->estudio, fn () => Audiencia::create($datos + ['expediente_id' => $expediente->id, 'titulo' => $titulo, 'fecha_hora' => $fecha,
            'tipo_audiencia_id' => TipoAudiencia::value('id'), 'duracion_estimada' => 60, 'estado' => 'programada', 'modalidad' => 'presencial']));
    }

    private function plazo(string $titulo, string $vence, array $datos = []): Seguimiento
    {
        return EstudioActual::ejecutar($this->estudio, fn () => Seguimiento::create($datos + ['expediente_id' => $this->expediente->id, 'titulo' => $titulo, 'descripcion' => 'x',
            'fecha_actuacion' => '2027-03-01', 'fecha_vencimiento' => $vence, 'requiere_respuesta' => true, 'respondido' => false, 'prioridad' => 'media', 'tipo_actuacion_id' => TipoActuacion::value('id')]));
    }

    private function admin(string $slug = 'uno'): User
    {
        return User::withoutGlobalScopes()->where('email', "admin@{$slug}.test")->first();
    }

    private function usuario(string $rol): User
    {
        return EstudioActual::ejecutar($this->estudio, fn () => User::create(['name' => $rol, 'email' => strtolower($rol) . '@uno.test', 'password' => 'clave-segura', 'activo' => true,
            'role_id' => Rol::where('nombre', $rol)->value('id')]));
    }

    public function test_muestra_lo_que_viene_y_oculta_lo_que_no_corresponde(): void
    {
        $this->audiencia('AudHoy', '2027-03-10 09:30');
        $this->audiencia('AudManana', '2027-03-11 09:30');
        $this->audiencia('AudLejana', '2027-03-30 09:30');
        $this->audiencia('AudCancelada', '2027-03-11 09:30', ['estado' => 'cancelada']);
        $this->audiencia('AudPasada', '2027-03-10 06:00');
        $this->plazo('PlazoVencido', '2027-03-01');
        $this->plazo('PlazoHoy', '2027-03-10');
        $this->plazo('PlazoRespondido', '2027-03-11', ['respondido' => true]);
        $this->plazo('PlazoSinMarcar', '2027-03-12', ['requiere_respuesta' => false]);
        $this->plazo('PlazoViejoSinMarcar', '2027-03-01', ['requiere_respuesta' => false]);

        $pagina = $this->actingAs($this->admin())->get('/recordatorios')->assertOk();
        foreach (['AudHoy', 'Hoy a las 09:30', 'AudManana', 'PlazoVencido', 'Venció hace 9 días', 'PlazoHoy', 'PlazoSinMarcar', 'wa.me/59170000000'] as $texto) {
            $pagina->assertSee($texto);
        }
        foreach (['AudLejana', 'AudCancelada', 'AudPasada', 'PlazoRespondido', 'PlazoViejoSinMarcar'] as $texto) {
            $pagina->assertDontSee($texto);
        }

        $this->get('/recordatorios?dias=30')->assertSee('AudLejana');
        $this->get('/')->assertOk()->assertSee('Próximos 7 días')->assertSee('PlazoVencido');
        // Vencido + 2 de hoy + 1 de mañana.
        $this->get('/expedientes')->assertSee('title="Vencidos, de hoy o de mañana">4<', false);
    }

    public function test_un_caso_eliminado_no_avisa(): void
    {
        $this->audiencia('AudManana', '2027-03-11 09:30');
        $this->plazo('PlazoHoy', '2027-03-10');
        EstudioActual::ejecutar($this->estudio, fn () => $this->expediente->delete());

        $this->actingAs($this->admin())->get('/recordatorios')->assertOk()->assertSee('No hay audiencias ni plazos');
    }

    public function test_respeta_permisos_y_estudios(): void
    {
        [, $otro] = $this->estudio('dos');
        $this->audiencia('AudDos', '2027-03-11 09:30', [], $otro);
        $this->audiencia('AudUno', '2027-03-11 09:30');

        $this->actingAs($this->admin('dos'))->get('/recordatorios')->assertSee('AudDos')->assertDontSee('AudUno');
        $this->actingAs($this->usuario('Pasante'))->get('/recordatorios')->assertOk()->assertSee('AudUno')->assertDontSee('AudDos');
        $this->put('/recordatorios', ['recordatorios_email' => 0])->assertForbidden();

        $cliente = User::withoutGlobalScopes()->whereNotNull('cliente_id')->where('estudio_id', $this->estudio->id)->first();
        $this->actingAs($cliente)->get('/recordatorios')->assertForbidden();
        $this->get('/')->assertOk()->assertDontSee('AudUno');
    }

    public function test_el_correo_le_llega_a_cada_uno_con_lo_suyo_una_vez_por_dia(): void
    {
        $otroAbogado = EstudioActual::ejecutar($this->estudio, fn () => Abogado::create(['nombre' => 'Otra', 'email' => 'otra@uno.test', 'activo' => true]));
        $this->audiencia('AudManana', '2027-03-11 09:30', ['abogado_id' => $otroAbogado->id]);
        $this->plazo('PlazoHoy', '2027-03-10');
        [, $dos] = $this->estudio('dos');
        $this->audiencia('AudDos', '2027-03-11 09:30', [], $dos);

        $this->artisan('recordatorios:enviar')->assertSuccessful();
        $this->artisan('recordatorios:enviar')->assertSuccessful();

        Mail::assertSentCount(5);
        $titulos = fn (string $email) => Mail::sent(RecordatorioDiario::class, fn ($m) => $m->hasTo($email))->sole()->recordatorios->pluck('titulo')->all();
        $this->assertSame(['AudManana'], $titulos('otra@uno.test'));
        $this->assertSame(['PlazoHoy'], $titulos('abogado@uno.test'));
        $this->assertSame(['PlazoHoy', 'AudManana'], $titulos('admin@uno.test'));
        $this->assertSame(['AudDos'], $titulos('admin@dos.test'));

        $correo = Mail::sent(RecordatorioDiario::class, fn ($m) => $m->hasTo('admin@uno.test'))->sole();
        $correo->assertHasSubject('Recordatorio: 1 audiencia y 1 plazo');
        $correo->assertSeeInHtml('Vence hoy');
        $correo->assertSeeInHtml('Estudio uno');
    }

    public function test_solo_escribe_los_dias_que_corresponde(): void
    {
        $this->plazo('P', '2027-03-15'); // faltan 5
        $this->artisan('recordatorios:enviar');
        Mail::assertNothingSent();

        $enviadosEl = [];
        foreach (range(11, 24) as $dia) {
            $this->travelTo(Carbon::parse("2027-03-{$dia} 07:00"));
            $antes = Mail::sent(RecordatorioDiario::class)->count();
            $this->artisan('recordatorios:enviar');
            if (Mail::sent(RecordatorioDiario::class)->count() > $antes) {
                $enviadosEl[] = $dia;
            }
        }

        // 3 y 1 día antes, el mismo día, al día siguiente, y los lunes mientras siga vencido.
        $this->assertSame([12, 14, 15, 16, 22], $enviadosEl);
    }

    public function test_no_escribe_a_estudios_suspendidos_ni_si_lo_desactivaron(): void
    {
        $this->plazo('P', '2027-03-11');
        $this->actingAs($this->admin())->put('/recordatorios', ['recordatorios_email' => 0])->assertSessionHas('success');
        $this->artisan('recordatorios:enviar');

        $this->estudio->refresh()->update(['recordatorios_email' => true, 'activo' => false]);
        $this->artisan('recordatorios:enviar');
        Mail::assertNothingSent();

        $this->estudio->update(['activo' => true]);
        $this->artisan('recordatorios:enviar');
        Mail::assertSentCount(2);
    }
}
