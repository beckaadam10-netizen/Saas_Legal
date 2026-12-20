<?php

namespace App\Http\Controllers\Plataforma;

use App\Http\Controllers\Controller;
use App\Models\Estudio;
use App\Models\Plan;
use App\Models\RegistroPlataforma;
use App\Services\CrearEstudio;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// El parámetro de ruta es {registro} y no {estudio}: ese nombre ya lo usan las páginas
// públicas (/estudio/{estudio}/...) para el código del estudio.
class EstudioController extends Controller
{
    public function index(): View
    {
        $estudios = Estudio::with('plan')->withCount([
            'personalActivo',
            'clientes',
            'expedientes',
            'tramites',
        ])->orderBy('nombre')->get();

        return view('plataforma.estudios.index', compact('estudios'));
    }

    public function create(): View
    {
        return view('plataforma.estudios.create', ['planes' => $this->planes()]);
    }

    public function store(Request $request, CrearEstudio $servicio): RedirectResponse
    {
        $datos = $request->validate($this->reglas() + [
            'admin_name'     => 'required|string|max:150',
            'admin_email'    => 'required|email|max:150|unique:users,email',
            'admin_password' => 'required|string|min:8|confirmed',
        ]);

        $estudio = $servicio->crear(
            collect($datos)->only(['nombre', 'slug', 'email', 'telefono', 'plan_id', 'max_usuarios', 'mensualidad', 'vence_el'])->all()
                + ['dia_vencimiento' => isset($datos['vence_el']) ? Carbon::parse($datos['vence_el'])->day : null],
            ['name' => $datos['admin_name'], 'email' => $datos['admin_email'], 'password' => $datos['admin_password']]
        );

        RegistroPlataforma::anotar("Creó el estudio, con {$datos['admin_email']} como administrador", $estudio);

        return redirect()
            ->route('plataforma.estudios.index')
            ->with('success', "{$estudio->nombre}: cuenta creada. Su administrador ya puede iniciar sesión.");
    }

    public function edit(Estudio $registro): View
    {
        return view('plataforma.estudios.edit', ['estudio' => $registro, 'planes' => $this->planes($registro)]);
    }

    public function update(Request $request, Estudio $registro): RedirectResponse
    {
        $datos = $request->validate($this->reglas($registro));
        $datos['activo'] = $request->boolean('activo');

        $vence = isset($datos['vence_el']) ? Carbon::parse($datos['vence_el']) : null;
        unset($datos['vence_el']);

        // Solo si la cambiaron: volver a guardar un 28 de febrero no debe perder el día 31.
        if ($vence?->toDateString() !== $registro->vence_el?->toDateString()) {
            $registro->fijarVencimiento($vence);
        }

        $registro->fill($datos);
        $cambios = $this->cambios($registro);
        $registro->save();

        if ($cambios) {
            RegistroPlataforma::anotar(match ($cambios['Activo'] ?? null) {
                ['Sí', 'No'] => 'Suspendió el estudio',
                ['No', 'Sí'] => 'Reactivó el estudio',
                default      => 'Editó el estudio',
            }, $registro, $cambios);
        }

        return redirect()
            ->route('plataforma.estudios.index')
            ->with('success', 'Estudio actualizado correctamente.');
    }

    // Los que se ofrecen, más el que ya tenga el estudio aunque no se ofrezca más.
    private function planes(?Estudio $estudio = null): Collection
    {
        return Plan::where('activo', true)
            ->when($estudio?->plan_id, fn ($q, $id) => $q->orWhere('id', $id))
            ->orderBy('mensualidad')->get();
    }

    // Lo que está por guardarse, legible: ['Mensualidad' => ['150.00', '200.00']].
    private function cambios(Estudio $estudio): array
    {
        $etiquetas = ['nombre' => 'Nombre', 'slug' => 'Dirección web', 'email' => 'Email', 'telefono' => 'Teléfono',
            'max_usuarios' => 'Límite de usuarios', 'mensualidad' => 'Mensualidad', 'vence_el' => 'Vence', 'activo' => 'Activo'];

        $texto = fn ($valor) => match (true) {
            is_bool($valor)                     => $valor ? 'Sí' : 'No',
            $valor instanceof CarbonInterface   => $valor->format('d/m/Y'),
            default                             => $valor === null ? null : (string) $valor,
        };

        $plan = $estudio->isDirty('plan_id')
            ? ['Plan' => [Plan::find($estudio->getOriginal('plan_id'))?->nombre, Plan::find($estudio->plan_id)?->nombre]]
            : [];

        return $plan + collect($etiquetas)
            ->filter(fn ($etiqueta, $campo) => $estudio->isDirty($campo))
            ->mapWithKeys(fn ($etiqueta, $campo) => [$etiqueta => [$texto($estudio->getOriginal($campo)), $texto($estudio->{$campo})]])
            ->all();
    }

    private function reglas(?Estudio $estudio = null): array
    {
        return [
            'nombre'   => 'required|string|max:150',
            'slug'     => ['required', 'string', 'max:60', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::unique('estudios', 'slug')->ignore($estudio)],
            'email'    => 'nullable|email|max:150',
            'telefono' => 'nullable|string|max:50',
            'plan_id' => ['nullable', Rule::exists('planes', 'id')->where(fn ($q) => $q->where('activo', true)->orWhere('id', $estudio?->plan_id))],
            'max_usuarios' => 'nullable|integer|min:1|max:10000',
            'mensualidad' => 'nullable|numeric|min:0|max:999999',
            'vence_el' => 'nullable|date|after:2020-01-01|before:2100-01-01',
        ];
    }
}
