<?php

namespace App\Http\Controllers\Plataforma;

use App\Http\Controllers\Controller;
use App\Models\Estudio;
use App\Models\RegistroPlataforma;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RegistroController extends Controller
{
    public function index(Request $request): View
    {
        return view('plataforma.registro', [
            'registros' => RegistroPlataforma::with(['usuario', 'estudio'])
                ->when($request->filled('estudio'), fn ($q) => $q->where('estudio_id', $request->integer('estudio')))
                ->orderByDesc('id')->paginate(30)->withQueryString(),
            'estudios' => Estudio::orderBy('nombre')->get(['id', 'nombre']),
        ]);
    }
}
