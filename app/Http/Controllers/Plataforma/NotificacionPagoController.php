<?php

namespace App\Http\Controllers\Plataforma;

use App\Http\Controllers\Controller;
use App\Models\Estudio;
use App\Models\NotificacionPago;
use App\Models\RegistroPlataforma;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NotificacionPagoController extends Controller
{
    // La manda el administrador del estudio (enlace firmado), con o sin sesión.
    public function store(Request $request, Estudio $registro): RedirectResponse
    {
        // Si estaba en el login por estar suspendido, vuelve a mostrarle su situación.
        if (! $request->user()) {
            $request->session()->flash('pagar_estudio_id', $registro->id);
        }

        $request->validate(['comprobante' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:4096']);

        DB::transaction(function () use ($request, $registro) {
            // Bloqueado para que un doble clic no genere dos avisos.
            $estudio = Estudio::whereKey($registro->id)->lockForUpdate()->firstOrFail();
            $aviso   = $estudio->notificacionesPago()->pendientes()->first() ?? $estudio->notificacionesPago()->make();

            if ($request->hasFile('comprobante')) {
                if ($aviso->comprobante) {
                    Storage::disk('local')->delete($aviso->comprobante);
                }
                $aviso->comprobante = $request->file('comprobante')->store('comprobantes', 'local');
            }

            $aviso->save();
        });

        return back()->with($request->user() ? 'success' : 'status', 'Gracias, recibimos tu aviso. Vamos a revisar el pago y te lo confirmamos.');
    }

    // ── Superadmin ───────────────────────────────────────────────
    public function comprobante(NotificacionPago $notificacion): StreamedResponse
    {
        abort_unless($notificacion->comprobante && Storage::disk('local')->exists($notificacion->comprobante), 404);

        return Storage::disk('local')->response($notificacion->comprobante, null, ['X-Content-Type-Options' => 'nosniff']);
    }

    public function rechazar(NotificacionPago $notificacion): RedirectResponse
    {
        if ($notificacion->estado === 'pendiente') {
            $notificacion->update(['estado' => 'rechazada', 'atendida_at' => now()]);
            RegistroPlataforma::anotar('Descartó un aviso de pago: el dinero no llegó', $notificacion->estudio);
        }

        return back()->with('success', "Aviso de {$notificacion->estudio->nombre} descartado. Su administrador verá que no encontramos el pago.");
    }
}
