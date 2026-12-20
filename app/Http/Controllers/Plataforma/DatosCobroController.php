<?php

namespace App\Http\Controllers\Plataforma;

use App\Http\Controllers\Controller;
use App\Models\DatosCobro;
use App\Models\RegistroPlataforma;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
        $cambio = $cobro->isDirty('qr') ? 'Cambió el QR de cobro' : 'Cambió los datos de cobro';
        if ($cobro->isDirty()) {
            $cobro->save();
            RegistroPlataforma::anotar($cambio);
        }

        if ($anterior && $anterior !== $cobro->qr) {
            Storage::disk('local')->delete($anterior);
        }

        return redirect()->route('plataforma.cobro.edit')->with('success', 'QR y datos de cobro guardados.');
    }

    public function qr(): StreamedResponse
    {
        $qr = DatosCobro::actual()->qr;
        abort_unless($qr && Storage::disk('local')->exists($qr), 404);

        return Storage::disk('local')->response($qr, null, ['Cache-Control' => 'private, max-age=86400', 'X-Content-Type-Options' => 'nosniff']);
    }
}
