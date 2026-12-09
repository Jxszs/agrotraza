<?php

namespace App\Http\Controllers;

use App\Http\Requests\EstimacionProduccionRequest;
use App\Models\CicloCultivo;
use App\Services\ProduccionService;
use App\Support\Presenters;
use App\Support\Selectores;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EstimacionProduccionController extends Controller
{
    public function __construct(private readonly ProduccionService $service) {}

    public function create(Request $request): Response
    {
        $cicloId = $request->integer('ciclo_id') ?: null;
        $ciclo = $cicloId !== null
            ? CicloCultivo::visiblesPara()->with(['cultivo', 'lote.sector.predio'])->find($cicloId)
            : null;
        $ultima = $ciclo !== null ? $this->service->ultimaEstimacion($ciclo->id) : null;

        return Inertia::render('agrotraza/Produccion/EstimacionForm', [
            'ciclo_id' => $cicloId,
            'ciclos' => Selectores::ciclos(),
            'unidades' => Selectores::unidadesMedida(),
            'ultima' => $ultima !== null ? Presenters::estimacionProduccion($ultima->load('unidad')) : null,
        ]);
    }

    public function store(EstimacionProduccionRequest $request): RedirectResponse
    {
        $estimacion = $this->service->registrarEstimacion($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Estimación registrada. Las estimaciones anteriores se conservan en el historial.',
        ]);

        return redirect()->route('produccion.show', $estimacion->ciclo_id);
    }
}
