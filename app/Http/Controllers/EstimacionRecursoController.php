<?php

namespace App\Http\Controllers;

use App\Http\Requests\EstimacionRecursoRequest;
use App\Services\RecursoService;
use App\Support\Presenters;
use App\Support\Selectores;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EstimacionRecursoController extends Controller
{
    public function __construct(private readonly RecursoService $service) {}

    public function create(Request $request): Response
    {
        $cicloId = $request->integer('ciclo_id') ?: null;
        $recursoId = $request->integer('recurso_id') ?: null;
        $ultima = $cicloId !== null && $recursoId !== null
            ? $this->service->ultimaEstimacion($cicloId, $recursoId)
            : null;

        return Inertia::render('agrotraza/Recursos/Planificacion/EstimacionForm', [
            'ciclo_id' => $cicloId,
            'recurso_id' => $recursoId,
            'ciclos' => Selectores::ciclos(),
            'recursos' => Selectores::recursos(),
            'unidades' => Selectores::unidadesMedida(),
            'ultima' => $ultima !== null ? Presenters::estimacionRecurso($ultima) : null,
        ]);
    }

    public function store(EstimacionRecursoRequest $request): RedirectResponse
    {
        $estimacion = $this->service->registrarEstimacion($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Estimación de recurso registrada. La dosis introducida no constituye una recomendación agronómica certificada.',
        ]);

        return redirect()->route('recursos.planificacion.show', $estimacion->ciclo_id);
    }
}
