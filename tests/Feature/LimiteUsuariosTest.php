<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Estudio;
use App\Models\User;
use App\Services\CrearEstudio;
use App\Support\EstudioActual;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LimiteUsuariosTest extends TestCase
{
    use RefreshDatabase;

    private Estudio $estudio;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->estudio = app(CrearEstudio::class)->crear(
            ['nombre' => 'Estudio', 'slug' => 'estudio', 'max_usuarios' => 2],
            ['name' => 'Admin', 'email' => 'admin@estudio.test', 'password' => 'clave-segura']
        );
        $this->admin = $this->estudio->usuarios()->first();
    }

    private function alta(string $email, int $activo = 1)
    {
        return $this->actingAs($this->admin)->post('/administracion/usuarios', [
            'name' => $email, 'email' => $email, 'password' => 'clave-segura', 'password_confirmation' => 'clave-segura', 'activo' => $activo,
        ]);
    }

    public function test_no_se_puede_superar_el_limite(): void
    {
        $this->alta('uno@estudio.test')->assertSessionHasNoErrors();
        $this->get('/administracion')->assertSee('2 de 2 usuarios activos');
        $this->alta('dos@estudio.test')->assertSessionHasErrors('activo');
        $this->assertDatabaseMissing('users', ['email' => 'dos@estudio.test']);

        // Un usuario inactivo no ocupa lugar, pero tampoco se lo puede activar sin cupo.
        $this->alta('dos@estudio.test', 0)->assertSessionHasNoErrors();
        $dos = User::withoutGlobalScopes()->where('email', 'dos@estudio.test')->first();
        $uno = User::withoutGlobalScopes()->where('email', 'uno@estudio.test')->first();
        $editar = fn (User $u, int $activo) => $this->actingAs($this->admin)->put("/administracion/usuarios/{$u->id}", ['name' => $u->name, 'email' => $u->email, 'activo' => $activo]);

        $editar($dos, 1)->assertSessionHasErrors('activo');
        $editar($uno, 1)->assertSessionHasNoErrors();
        $editar($uno, 0)->assertSessionHasNoErrors();
        $editar($dos, 1)->assertSessionHasNoErrors();
    }

    public function test_los_clientes_no_cuentan_y_sin_limite_no_hay_tope(): void
    {
        EstudioActual::ejecutar($this->estudio, function () {
            foreach (['1', '2', '3'] as $dni) {
                Cliente::create(['nombre' => 'C', 'apellido' => $dni, 'dni' => $dni, 'tipo' => 'persona_fisica', 'activo' => true]);
            }
        });
        $this->alta('uno@estudio.test')->assertSessionHasNoErrors();

        $this->estudio->update(['max_usuarios' => null]);
        $this->alta('dos@estudio.test')->assertSessionHasNoErrors();
        $this->alta('tres@estudio.test')->assertSessionHasNoErrors();
        $this->actingAs($this->admin->fresh())->get('/administracion')->assertOk()->assertDontSee('usuarios activos de tu plan');
    }

    public function test_el_superadmin_fija_el_limite(): void
    {
        $super = new User(['name' => 'Dueño', 'email' => 'dueno@plataforma.test', 'password' => 'clave-segura', 'activo' => true]);
        $super->es_superadmin = true;
        $super->save();
        $url = "/plataforma/estudios/{$this->estudio->id}";
        $datos = ['nombre' => 'Estudio', 'slug' => 'estudio', 'activo' => 1];

        $this->actingAs($super)->put($url, $datos + ['max_usuarios' => 0])->assertSessionHasErrors('max_usuarios');
        $this->put($url, $datos + ['max_usuarios' => 5])->assertSessionHasNoErrors();
        $this->get('/plataforma/estudios')->assertSee('1 / 5');
        $this->get("{$url}/edit")->assertOk()->assertSee('Hoy tiene 1');
        $this->put($url, $datos + ['max_usuarios' => ''])->assertSessionHasNoErrors();
        $this->assertNull($this->estudio->fresh()->max_usuarios);

        $this->actingAs($this->admin)->put($url, $datos + ['max_usuarios' => 99])->assertForbidden();
    }
}
