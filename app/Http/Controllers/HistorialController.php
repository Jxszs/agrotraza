<?php

namespace App\Http\Controllers;

use App\Models\Actividad;
use App\Models\Lote;
use App\Services\TrazabilidadService;
use App\Support\Catalogos;
use App\Support\Presenters;
use App\Support\Selectores;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HistorialController extends Controller
{
    public function index(Request $request): Response
    {
        $lote = $request->filled('lote_id')
            ? Lote::visiblesPara()->find($request->integer('lote_id'))
            : null;

        $actividades = TrazabilidadService::consultar($request)
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('agrotraza/Historial/Index', [
            'actividades' => [
                'data' => $actividades->getCollection()->map(fn (Actividad $actividad): array => Presenters::actividad($actividad))->all(),
                'links' => $actividades->linkCollection()->all(),
                'meta' => [
                    'current_page' => $actividades->currentPage(),
                    'last_page' => $actividades->lastPage(),
                    'per_page' => $actividades->perPage(),
                    'total' => $actividades->total(),
                ],
            ],
            'lote' => $lote ? Presenters::lote($lote) : null,
            'predios' => Selectores::predios(),
            'lotes' => Selectores::lotes(),
            'ciclos' => Selectores::ciclos(),
            'operarios' => Selectores::operarios(),
            'tipos' => Catalogos::opciones(Catalogos::TIPOS_ACTIVIDAD),
            'estados' => Catalogos::opciones(Catalogos::ESTADOS_ACTIVIDAD),
            'filtros' => $request->only(TrazabilidadService::FILTROS),
        ]);
    }
}
