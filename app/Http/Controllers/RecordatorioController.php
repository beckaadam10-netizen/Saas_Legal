<?php

namespace App\Http\Controllers;

use App\Services\AgendaRecordatorios;
use App\Support\EstudioActual;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RecordatorioController extends Controller
{
    public const PERIODOS = [7, 15, 30];

    public function index(Request $request, AgendaRecordatorios $agenda): View
    {
        abort_unless(AgendaRecordatorios::puedeVer($request->user()), 403, 'No tenés permiso para acceder a esta sección.');

        $dias = in_array($request->integer('dias'), self::PERIODOS, true) ? $request->integer('dias') : AgendaRecordatorios::DIAS;

        return view('recordatorios.index', [
            'grupos'  => $agenda->para($request->user(), $dias)->groupBy->grupo(),
            'dias'    => $dias,
            'estudio' => EstudioActual::get(),
        ]);
    }

    public function configurar(Request $request): RedirectResponse
    {
        abort_unless($request->user()->esAdmin(), 403);

        EstudioActual::get()->update(['recordatorios_email' => $request->boolean('recordatorios_email')]);

        return back()->with('success', $request->boolean('recordatorios_email') ? 'Correo diario activado.' : 'Correo diario desactivado.');
    }
}
