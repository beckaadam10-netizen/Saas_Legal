<?php

namespace App\Http\Controllers\Plataforma;

use App\Http\Controllers\Controller;
use App\Models\DatosCobro;
use App\Support\EstudioActual;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class DatosCobroController extends Controller
{
    public function edit(): View
    {
        return view('plataforma.cobro', ['cobro' => DatosCobro::actual()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'qr'            => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
            'quitar_qr'     => 'boolean',
            'instrucciones' => 'nullable|string|max:1000',
            'whatsapp'      => ['nullable', 'string', 'max:30', 'regex:/^[\d\s+()-]{8,}$/'],
        ]);

        $cobro    = DatosCobro::actual();
        $anterior = $cobro->qr;

        if ($request->hasFile('qr')) {
            $cobro->qr = $request->file('qr')->store('plataforma', 'local');
        } elseif ($request->boolean('quitar_qr')) {
            $cobro->qr = null;
        }

        $cobro->instrucciones = $datos['instrucciones'] ?? null;
        $cobro->whatsapp = $datos['whatsapp'] ?? null;
        $cobro->save();

        if ($anterior && $anterior !== $cobro->qr) {
            Storage::disk('local')->delete($anterior);
        }

        return redirect()->route('plataforma.cobro.edit')->with('success', 'Datos de cobro guardados.');
    }

    // Lo que ve el administrador de un estudio para pagar.
    public function mensualidad(Request $request): View
    {
        abort_unless($request->user()->esAdmin(), 403, 'No tenés permiso para acceder a esta sección.');

        return view('mensualidad', ['estudio' => EstudioActual::get()]);
    }
}
