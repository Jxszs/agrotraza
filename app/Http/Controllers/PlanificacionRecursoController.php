<?php

namespace App\Http\Controllers;

use App\Models\CicloCultivo;
use App\Models\Recurso;
use App\Services\RecursoService;
use App\Support\Presenters;
use App\Support\Selectores;
use Inertia\Inertia;
use Inertia\Response;

class PlanificacionRecursoController extends Controller
{
    public function __construct(private readonly RecursoService $service) {}

    public function index(): Response
    {
        $resumen = $this->service->resumenCiclos();

        return Inertia::render('agrotraza/Recursos/Planificacion/Index', [
            'resumen' => $resumen,
            'ciclos' => Selectores::ciclos(),
            'totales' => [
                'ciclos' => count($resumen),
                'recursos' => Recurso::query()->activos()->count(),
            ],
        ]);
    }

    public function show(CicloCultivo $ciclo): Response
    {
        abort_unless(CicloCultivo::visiblesPara()->whereKey($ciclo->id)->exists(), 403);

        $comparacion = $this->service->comparar($ciclo);

        return Inertia::render('agrotraza/Recursos/Planificacion/Show', [
            'ciclo' => Presenters::ciclo($ciclo),
            'comparacion' => [
                'ciclo_id' => $comparacion['ciclo_id'],
                'ciclo_etiqueta' => $comparacion['ciclo_etiqueta'],
            ],
            'filas' => $comparacion['filas'],
            'estimaciones' => $comparacion['estimaciones'],
            'usos' => $comparacion['usos'],
            'recursos' => Selectores::recursos(),
            'unidades' => Selectores::unidadesMedida(),
        ]);
    }
}
