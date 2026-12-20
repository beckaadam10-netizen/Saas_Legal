<?php

namespace Tests\Feature;

use App\Http\Controllers\Plataforma\IngresoController;
use App\Models\Estudio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class IngresosTest extends TestCase
{
    use RefreshDatabase;

    private User $super;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2027-03-15 10:00'));
        $this->super = User::factory()->make(['estudio_id' => null]);
        $this->super->es_superadmin = true;
        $this->super->activo = true;
        $this->super->save();
    }

    // $pagos: fecha => monto
    private function estudio(string $nombre, ?string $vence, float $mensualidad, array $pagos = [], bool $activo = true): Estudio
    {
        $estudio = Estudio::factory()->create(['nombre' => $nombre, 'vence_el' => $vence, 'mensualidad' => $mensualidad, 'activo' => $activo]);
        foreach ($pagos as $fecha => $monto) {
            $estudio->pagos()->create(['fecha' => $fecha, 'meses' => 1, 'monto' => $monto, 'metodo' => 'qr', 'vencimiento_nuevo' => '2027-04-01']);
        }

        return $estudio;
    }

    public function test_calcula_los_ingresos(): void
    {
        $this->estudio('AlDia', '2027-04-10', 150, ['2027-03-01' => 150, '2027-02-28' => 100.50, '2026-04-01' => 70, '2026-03-31' => 999]);
        $this->estudio('PorVencer', '2027-03-20', 200, ['2027-03-15' => 200]);
        $this->estudio('Vencido', '2027-03-13', 300, ['2026-12-31' => 300]);
        $this->estudio('Impago', '2027-03-01', 400, ['2027-01-01' => 400]);
        $this->estudio('EnPrueba', '2027-03-25', 500);
        $this->estudio('Cortesia', null, 600);
        $this->estudio('Desactivado', '2027-05-01', 700, [], false);

        $this->actingAs($this->super)->get('/plataforma/ingresos')->assertOk()
            ->assertViewHas('esteMes', 350.0)
            ->assertViewHas('mesPasado', 100.5)
            ->assertViewHas('mensualFijo', 650.0) // al día + por vencer + vencido en tolerancia
            ->assertViewHas('pagan', 3)
            ->assertViewHas('prueba', 1)
            ->assertViewHas('sinVencimiento', 1)
            ->assertViewHas('suspendidos', 2)
            ->assertViewHas('porCobrar', fn ($lista) => $lista->pluck('nombre')->all() === ['Impago', 'Vencido', 'PorVencer'])
            // 12 meses: abril 2026 entra, marzo 2026 no.
            ->assertViewHas('meses', fn ($m) => $m->count() === 12 && $m->first()->largo === 'Abril 2026' && $m->last()->largo === 'Marzo 2027' && $m->sum('total') === 1220.5)
            ->assertViewHas('porEstudio', fn ($lista) => $lista->pluck('total')->all() === [400.0, 320.5, 300.0, 200.0]);

        $this->get('/plataforma/ingresos?anio=2026')->assertOk()
            ->assertViewHas('meses', fn ($m) => $m->first()->largo === 'Enero 2026' && $m->sum('total') === 1369.0);
        $this->get('/plataforma/ingresos?anio=1999')->assertOk()->assertViewHas('anio', null);
    }

    public function test_sin_pagos_y_solo_para_el_superadmin(): void
    {
        $this->actingAs($this->super)->get('/plataforma/ingresos')->assertOk()->assertSee('No hay pagos registrados');
        $this->actingAs(User::factory()->create())->get('/plataforma/ingresos')->assertForbidden();
    }

    public function test_el_eje_usa_numeros_redondos(): void
    {
        $this->assertEquals([0], IngresoController::escala(0));
        $this->assertEquals([0, 50, 100, 150], IngresoController::escala(150));
        $this->assertEquals([0, 500, 1000, 1500], IngresoController::escala(1350));
        $this->assertEquals([0, 1000, 2000, 3000, 4000], IngresoController::escala(4000));
    }
}
