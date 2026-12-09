<?php

namespace App\Http\Controllers;

use App\Models\CicloCultivo;
use App\Models\EstimacionProduccion;
use App\Models\ProduccionReal;
use App\Services\ProduccionService;
use App\Support\Presenters;
use App\Support\Selectores;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProduccionController extends Controller
{
    public function __construct(private readonly ProduccionService $service) {}

    public function index(Request $request): Response
    {
        $filtros = $request->only([
            'dimension', 'cultivo_id', 'lote_id', 'predio_id', 'fecha_desde', 'fecha_hasta',
        ]);

        $estimaciones = EstimacionProduccion::visiblesPara()
            ->with(['unidad', 'ciclo.cultivo', 'ciclo.lote.sector.predio', 'usuario'])
            ->latest('id')
            ->paginate(10, ['*'], 'estimaciones')
            ->withQueryString();

        $reales = ProduccionReal::visiblesPara()
            ->with(['unidad', 'ciclo.cultivo', 'ciclo.lote.sector.predio', 'usuario'])
            ->latest('fecha')
            ->latest('id')
            ->paginate(10, ['*'], 'reales')
            ->withQueryString();

        return Inertia::render('agrotraza/Produccion/Index', [
            'estadisticas' => $this->service->estadisticas($filtros),
            'dimension' => $filtros['dimension'] ?? 'cultivo',
            'filtros' => $filtros,
            'cultivos' => Selectores::cultivos(false),
            'lotes' => Selectores::lotes(),
            'predios' => Selectores::predios(),
            'estimaciones' => [
                'data' => $estimaciones->getCollection()
                    ->map(fn (EstimacionProduccion $estimacion): array => Presenters::estimacionProduccion($estimacion))
                    ->all(),
                'links' => $estimaciones->linkCollection()->all(),
                'meta' => [
                    'current_page' => $estimaciones->currentPage(),
                    'last_page' => $estimaciones->lastPage(),
                    'per_page' => $estimaciones->perPage(),
                    'total' => $estimaciones->total(),
                ],
            ],
            'reales' => [
                'data' => $reales->getCollection()
                    ->map(fn (ProduccionReal $real): array => Presenters::produccionReal($real))
                    ->all(),
                'links' => $reales->linkCollection()->all(),
                'meta' => [
                    'current_page' => $reales->currentPage(),
                    'last_page' => $reales->lastPage(),
                    'per_page' => $reales->perPage(),
                    'total' => $reales->total(),
                ],
            ],
            'resumen' => [
                'ciclos_con_datos' => CicloCultivo::visiblesPara()
                    ->where(fn ($query) => $query->whereHas('estimaciones')->orWhereHas('produccionesReales'))
                    ->count(),
                'estimaciones' => EstimacionProduccion::visiblesPara()->count(),
                'registros_reales' => ProduccionReal::visiblesPara()->count(),
            ],
        ]);
    }

    public function show(CicloCultivo $ciclo): Response
    {
        abort_unless(CicloCultivo::visiblesPara()->whereKey($ciclo->id)->exists(), 403);

        $comparacion = $this->service->comparar($ciclo);

        return Inertia::render('agrotraza/Produccion/Show', [
            'ciclo' => Presenters::ciclo($ciclo),
            'comparacion' => [
                'estimacion' => $comparacion['estimacion'] !== null
                    ? Presenters::estimacionProduccion($comparacion['estimacion'])
                    : null,
                'estimada_base' => $comparacion['estimada_base'],
                'real_base' => $comparacion['real_base'],
                'diferencia' => $comparacion['diferencia'],
                'porcentaje' => $comparacion['porcentaje'],
                'unidad_base' => $comparacion['unidad_base'],
                'comparable' => $comparacion['comparable'],
                'estimaciones_count' => $comparacion['estimaciones_count'],
            ],
            'estimaciones' => $ciclo->estimaciones()
                ->with(['unidad', 'usuario'])
                ->latest('id')
                ->get()
                ->map(fn (EstimacionProduccion $estimacion): array => Presenters::estimacionProduccion($estimacion))
                ->all(),
            'reales' => $comparacion['reales']
                ->map(fn (ProduccionReal $real): array => Presenters::produccionReal($real))
                ->all(),
        ]);
    }
}
