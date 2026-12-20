<?php

namespace Tests\Feature\Auth;

use App\Models\Estudio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $estudio = Estudio::factory()->create();

        $response = $this->get("/e/{$estudio->slug}/registro");

        $response->assertStatus(200);
    }

    // El autoregistro es solo para clientes ya cargados por ese estudio.
    public function test_unknown_people_can_not_register(): void
    {
        $estudio = Estudio::factory()->create();

        $response = $this->post("/e/{$estudio->slug}/registro", [
            'dni' => '999',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertSessionHasErrors('dni');
        $this->assertGuest();
    }
}
