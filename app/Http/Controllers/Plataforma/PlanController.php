<?php

namespace App\Http\Controllers\Plataforma;

use App\Http\Controllers\Controller;
use App\Models\Estudio;
use App\Models\Plan;
use App\Models\RegistroPlataforma;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function index(): View
    {
        return view('plataforma.planes.index', [
            'planes'  => Plan::withCount('estudios')->orderByDesc('activo')->orderBy('mensualidad')->get(),
            'sinPlan' => Estudio::whereNull('plan_id')->count(),
        ]);
    }

    public function create(): View
    {
        return view('plataforma.planes.form', ['plan' => new Plan(['activo' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $plan = Plan::create($this->validar($request));
        RegistroPlataforma::anotar("Creó el plan {$plan->nombre} (Bs {$plan->mensualidad})");

        return redirect()->route('plataforma.planes.index')->with('success', "Plan {$plan->nombre} creado.");
    }

    public function edit(Plan $plan): View
    {
        return view('plataforma.planes.form', ['plan' => $plan->loadCount('estudios')]);
    }

    public function update(Request $request, Plan $plan): RedirectResponse
    {
        $datos = $this->validar($request, $plan);

        $aplicados = DB::transaction(function () use ($request, $plan, $datos) {
            $antes = ['mensualidad' => $plan->mensualidad, 'max_usuarios' => $plan->max_usuarios];
            $plan->update($datos);

            $cambios = collect(['mensualidad' => 'Mensualidad', 'max_usuarios' => 'Límite de usuarios'])
                ->filter(fn ($etiqueta, $campo) => $antes[$campo] !== $plan->{$campo});

            if ($plan->wasChanged()) {
                RegistroPlataforma::anotar("Editó el plan {$plan->nombre}", cambios: $cambios
                    ->mapWithKeys(fn ($etiqueta, $campo) => [$etiqueta => [$antes[$campo] ?? 'Sin límite', $plan->{$campo} ?? 'Sin límite']])->all());
            }

            return $request->boolean('aplicar') ? $this->aplicar($plan, $antes, $cambios->all()) : null;
        });

        return redirect()->route('plataforma.planes.index')->with('success', "Plan {$plan->nombre} actualizado."
            . ($aplicados === null ? '' : " Se aplicó a {$aplicados} estudio(s)."));
    }

    // Lleva los valores nuevos a los estudios del plan. Al que tenía una condición especial en
    // un valor (ej. un descuento) ese valor se le respeta.
    private function aplicar(Plan $plan, array $antes, array $cambios): int
    {
        $aplicados = 0;

        foreach ($plan->estudios()->lockForUpdate()->get() as $estudio) {
            $suyos = [];
            foreach ($cambios as $campo => $etiqueta) {
                if ($estudio->{$campo} === $antes[$campo]) {
                    $suyos[$etiqueta] = [$antes[$campo] ?? 'Sin límite', $plan->{$campo} ?? 'Sin límite'];
                    $estudio->{$campo} = $plan->{$campo};
                }
            }

            if ($suyos) {
                $estudio->save();
                RegistroPlataforma::anotar("Se le aplicó el cambio del plan {$plan->nombre}", $estudio, $suyos);
                $aplicados++;
            }
        }

        return $aplicados;
    }

    private function validar(Request $request, ?Plan $plan = null): array
    {
        $datos = $request->validate([
            'nombre'       => ['required', 'string', 'max:60', Rule::unique('planes', 'nombre')->ignore($plan)],
            'descripcion'  => 'nullable|string|max:255',
            'mensualidad'  => 'required|numeric|min:0|max:999999',
            'max_usuarios' => 'nullable|integer|min:1|max:10000',
        ]);

        return $datos + ['activo' => $request->boolean('activo')];
    }
}
