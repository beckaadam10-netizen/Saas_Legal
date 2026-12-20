<?php

namespace Tests\Feature;

use App\Models\Estudio;
use App\Models\Plan;
use App\Models\RegistroPlataforma;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlanesTest extends TestCase
{
    use RefreshDatabase;

    private Plan $plan;

    protected function setUp(): void
    {
        parent::setUp();
        $super = new User(['name' => 'Dueño', 'email' => 'dueno@plataforma.test', 'password' => 'clave-segura', 'activo' => true]);
        $super->es_superadmin = true;
        $super->save();
        $this->actingAs($super);
        $this->plan = Plan::create(['nombre' => 'Básico', 'mensualidad' => 150, 'max_usuarios' => 3, 'activo' => true]);
    }

    private function estudio(string $slug, float $mensualidad = 150, ?int $usuarios = 3): Estudio
    {
        return Estudio::factory()->create(['slug' => $slug, 'plan_id' => $this->plan->id, 'mensualidad' => $mensualidad, 'max_usuarios' => $usuarios]);
    }

    private function editar(array $datos)
    {
        return $this->put("/plataforma/planes/{$this->plan->id}", $datos + ['nombre' => 'Básico', 'mensualidad' => 150, 'max_usuarios' => 3, 'activo' => 1]);
    }

    public function test_crear_validar_y_listar(): void
    {
        $this->get('/plataforma/planes/create')->assertOk();
        $this->post('/plataforma/planes', ['nombre' => 'Ilimitado', 'mensualidad' => 400, 'max_usuarios' => '', 'activo' => 1])->assertSessionHasNoErrors();
        $this->post('/plataforma/planes', ['nombre' => 'Básico', 'mensualidad' => 1])->assertSessionHasErrors('nombre');
        $this->post('/plataforma/planes', ['nombre' => 'X'])->assertSessionHasErrors('mensualidad');
        $this->get('/plataforma/planes')->assertOk()->assertSee('Usuarios sin límite')->assertSee('Hasta 3 usuario(s)');

        $this->actingAs(User::factory()->create())->get('/plataforma/planes')->assertForbidden();
    }

    public function test_un_estudio_nuevo_toma_el_plan_o_una_condicion_especial(): void
    {
        $this->get('/plataforma/estudios/create')->assertOk()->assertSee('Básico');
        $datos = ['nombre' => 'Uno', 'slug' => 'uno', 'plan_id' => $this->plan->id, 'mensualidad' => 150, 'max_usuarios' => 3,
            'admin_name' => 'A', 'admin_email' => 'a@uno.test', 'admin_password' => 'clave-segura', 'admin_password_confirmation' => 'clave-segura'];
        $this->post('/plataforma/estudios', $datos)->assertSessionHasNoErrors();
        $uno = Estudio::where('slug', 'uno')->sole();
        $this->assertFalse($uno->condicionesEspeciales());
        $this->get('/plataforma/estudios')->assertSee('Plan Básico')->assertDontSee('condición especial');

        $this->put("/plataforma/estudios/{$uno->id}", ['nombre' => 'Uno', 'slug' => 'uno', 'plan_id' => $this->plan->id, 'mensualidad' => 100, 'max_usuarios' => 3, 'activo' => 1])->assertSessionHasNoErrors();
        $this->assertTrue($uno->fresh()->condicionesEspeciales());
        $this->get('/plataforma/estudios')->assertSee('condición especial');

        $this->put("/plataforma/estudios/{$uno->id}", ['nombre' => 'Uno', 'slug' => 'uno', 'plan_id' => '', 'mensualidad' => 100, 'max_usuarios' => 3, 'activo' => 1]);
        $this->assertNull($uno->fresh()->plan_id);
        $this->assertSame(['Plan' => ['Básico', null]], RegistroPlataforma::orderByDesc('id')->first()->cambios);
    }

    public function test_cambiar_el_plan_no_toca_a_los_estudios_salvo_que_se_pida(): void
    {
        $comun    = $this->estudio('comun');
        $descuento = $this->estudio('descuento', 100);

        $this->get("/plataforma/planes/{$this->plan->id}/edit")->assertSee('2 estudio(s) que ya tienen este plan');
        $this->editar(['mensualidad' => 180])->assertSessionHasNoErrors();
        $this->assertSame('150.00', $comun->fresh()->mensualidad);

        // Quedó con el precio anterior: cuenta como condición propia y no se pisa.
        $this->editar(['mensualidad' => 200, 'aplicar' => 1]);
        $this->assertSame('150.00', $comun->fresh()->mensualidad);

        $comun->update(['mensualidad' => 200]);
        $this->editar(['mensualidad' => 220, 'max_usuarios' => 5, 'aplicar' => 1])->assertSessionHas('success', fn ($m) => str_contains($m, 'Se aplicó a 2 estudio(s)'));
        $this->assertSame(['220.00', 5], [$comun->fresh()->mensualidad, $comun->fresh()->max_usuarios]);
        $this->assertSame(['100.00', 5], [$descuento->fresh()->mensualidad, $descuento->fresh()->max_usuarios]); // conserva su descuento
        $this->assertSame(2, RegistroPlataforma::where('descripcion', 'Se le aplicó el cambio del plan Básico')->count());
    }

    public function test_un_plan_que_no_se_ofrece_solo_lo_conserva_quien_lo_tiene(): void
    {
        $con = $this->estudio('con');
        $sin = Estudio::factory()->create(['slug' => 'sin']);
        $this->editar(['activo' => 0]);

        $datos = fn (Estudio $e) => ['nombre' => $e->nombre, 'slug' => $e->slug, 'plan_id' => $this->plan->id, 'activo' => 1];
        $this->get('/plataforma/estudios/create')->assertOk()->assertDontSee('name="plan_id"', false);
        $this->get("/plataforma/estudios/{$con->id}/edit")->assertSee('Básico');
        $this->put("/plataforma/estudios/{$con->id}", $datos($con))->assertSessionHasNoErrors();
        $this->put("/plataforma/estudios/{$sin->id}", $datos($sin))->assertSessionHasErrors('plan_id');
    }
}
