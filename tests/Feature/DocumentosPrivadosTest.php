<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Documento;
use App\Models\EstadoExpediente;
use App\Models\Expediente;
use App\Services\CrearEstudio;
use App\Support\EstudioActual;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentosPrivadosTest extends TestCase
{
    use RefreshDatabase;

    public function test_los_documentos_se_guardan_fuera_de_la_carpeta_publica_y_se_entregan_con_permiso(): void
    {
        Storage::fake('documentos');
        Storage::fake('public');

        $estudio = app(CrearEstudio::class)->crear(['nombre' => 'Estudio', 'slug' => 'estudio'],
            ['name' => 'Admin', 'email' => 'admin@estudio.test', 'password' => 'clave-segura']);
        $admin = $estudio->usuarios()->first();
        $expediente = EstudioActual::ejecutar($estudio, function () {
            $cliente = Cliente::create(['nombre' => 'Ana', 'apellido' => 'Suárez', 'dni' => '1', 'tipo' => 'persona_fisica', 'activo' => true]);

            return Expediente::create(['numero' => 'N-1', 'caratula' => 'Caso', 'cliente_id' => $cliente->id, 'tipo_causa' => 'civil',
                'estado_expediente_id' => EstadoExpediente::where('nombre', 'Activo')->value('id')]);
        });

        $this->actingAs($admin)->post('/documentos', ['expediente_id' => $expediente->id, 'titulo' => 'Demanda',
            'archivo' => UploadedFile::fake()->create('demanda.pdf', 20, 'application/pdf')])->assertSessionHasNoErrors();

        $documento = EstudioActual::ejecutar($estudio, fn () => Documento::sole());
        Storage::disk('documentos')->assertExists($documento->archivo);
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertStringStartsWith("estudios/{$estudio->id}/documentos/", $documento->archivo);

        $this->get("/documentos/archivo/{$documento->id}/descargar")->assertOk();
        $this->post('/logout');
        $this->get("/documentos/archivo/{$documento->id}/descargar")->assertRedirect('/login');
        $this->get('/storage/' . $documento->archivo)->assertStatus(403);
    }
}
