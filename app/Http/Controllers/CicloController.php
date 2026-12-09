<?php

namespace App\Http\Controllers;

use App\Http\Requests\CicloCultivoRequest;
use App\Models\Actividad;
use App\Models\CicloCultivo;
use App\Models\ReglaPlantacionAplicada;
use App\Services\CicloCultivoService;
use App\Support\Catalogos;
use App\Support\Presenters;
use App\Support\Selectores;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CicloController extends Controller
{
    public function __construct(private readonly CicloCultivoService $service) {}

    public function index(Request $request): Response
    {
        $q = $request->string('q')->toString();

        $ciclos = CicloCultivo::visiblesPara()
            ->with(['cultivo', 'lote.sector.predio', 'area', 'responsable'])
            ->withCount('actividades')
            ->when($q !== '', function ($query) use ($q): void {
                $query->where(function ($query) use ($q): void {
                    $query->whereHas('cultivo', fn ($query) => $query->where('nombre', 'like', "%{$q}%"))
                        ->orWhereHas('lote', fn ($query) => $query->where('nombre', 'like', "%{$q}%"));
                });
            })
            ->when($request->filled('cultivo_id'), fn ($query) => $query->where('cultivo_id', $request->integer('cultivo_id')))
            ->when($request->filled('lote_id'), fn ($query) => $query->where('lote_id', $request->integer('lote_id')))
            ->when($request->filled('estado'), fn ($query) => $query->where('estado', $request->string('estado')->toString()))
            ->when($request->filled('fecha_desde'), fn ($query) => $query->whereDate('fecha_inicio', '>=', $request->string('fecha_desde')->toString()))
            ->when($request->filled('fecha_hasta'), fn ($query) => $query->whereDate('fecha_inicio', '<=', $request->string('fecha_hasta')->toString()))
            ->latest('fecha_inicio')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('agrotraza/Ciclos/Index', [
            'ciclos' => [
                'data' => $ciclos->getCollection()->map(fn (CicloCultivo $ciclo): array => Presenters::ciclo($ciclo))->all(),
                'links' => $ciclos->linkCollection()->all(),
                'meta' => [
                    'current_page' => $ciclos->currentPage(),
                    'last_page' => $ciclos->lastPage(),
                    'per_page' => $ciclos->perPage(),
                    'total' => $ciclos->total(),
                ],
            ],
            'cultivos' => Selectores::cultivos(false),
            'lotes' => Selectores::lotes(),
            'estados' => Catalogos::opciones(Catalogos::ESTADOS_CICLO),
            'filtros' => $request->only(['q', 'cultivo_id', 'lote_id', 'estado', 'fecha_desde', 'fecha_hasta']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('agrotraza/Ciclos/Form', [
            'ciclo' => null,
            'cultivos' => Selectores::cultivos(),
            'lotes' => Selectores::lotes(),
            'areas' => Selectores::areasCultivo(),
            'responsables' => Selectores::usuarios(),
            'estados' => Catalogos::opciones(Catalogos::ESTADOS_CICLO),
            'reglas' => Selectores::reglasPlantacion(),
        ]);
    }

    public function store(CicloCultivoRequest $request): RedirectResponse
    {
        $ciclo = $this->service->crear($request->validated());
        $advertencias = $this->service->advertencias();

        Inertia::flash('toast', [
            'type' => $advertencias !== [] ? 'warning' : 'success',
            'message' => $advertencias !== []
                ? 'Ciclo iniciado. Advertencias: '.implode(' ', $advertencias)
                : 'Ciclo de cultivo iniciado correctamente.',
        ]);

        return redirect()->route('ciclos.show', $ciclo);
    }

    public function show(CicloCultivo $ciclo): Response
    {
        abort_unless(CicloCultivo::visiblesPara()->whereKey($ciclo->id)->exists(), 403);

        $ciclo->load(['cultivo', 'lote.sector.predio', 'area', 'responsable']);

        $actividades = Actividad::query()
            ->where('ciclo_id', $ciclo->id)
            ->with([
                'lote.sector.predio',
                'ciclo.cultivo',
                'ciclo.lote.sector.predio',
                'ciclo.area',
                'ciclo.responsable',
                'responsable',
                'registradoPor',
            ])
            ->latest('fecha')
            ->latest('id')
            ->get()
            ->map(fn (Actividad $actividad): array => Presenters::actividad($actividad))
            ->all();

        $reglasAplicadas = $ciclo->reglasAplicadas()
            ->with('usuario')
            ->latest()
            ->latest('id')
            ->get()
            ->map(fn (ReglaPlantacionAplicada $aplicacion): array => Presenters::reglaPlantacionAplicada($aplicacion))
            ->all();

        return Inertia::render('agrotraza/Ciclos/Show', [
            'ciclo' => Presenters::ciclo($ciclo),
            'actividades' => $actividades,
            'reglas_aplicadas' => $reglasAplicadas,
        ]);
    }

    public function edit(CicloCultivo $ciclo): Response
    {
        abort_unless(CicloCultivo::visiblesPara()->whereKey($ciclo->id)->exists(), 403);

        $ciclo->loadMissing('lote.sector.predio');

        return Inertia::render('agrotraza/Ciclos/Form', [
            'ciclo' => Presenters::ciclo($ciclo),
            'cultivos' => Selectores::cultivos(false),
            'lotes' => Selectores::lotes(),
            'areas' => Selectores::areasCultivo(),
            'responsables' => Selectores::usuarios(),
            'estados' => Catalogos::opciones(Catalogos::ESTADOS_CICLO),
            'reglas' => Selectores::reglasPlantacion(),
        ]);
    }

    public function update(CicloCultivoRequest $request, CicloCultivo $ciclo): RedirectResponse
    {
        abort_unless(CicloCultivo::visiblesPara()->whereKey($ciclo->id)->exists(), 403);

        $this->service->actualizar($ciclo, $request->validated());
        $advertencias = $this->service->advertencias();

        Inertia::flash('toast', [
            'type' => $advertencias !== [] ? 'warning' : 'success',
            'message' => $advertencias !== []
                ? 'Ciclo actualizado. Advertencias: '.implode(' ', $advertencias)
                : 'Ciclo de cultivo actualizado correctamente.',
        ]);

        return redirect()->route('ciclos.show', $ciclo);
    }

    public function finalizar(CicloCultivo $ciclo): RedirectResponse
    {
        abort_unless(CicloCultivo::visiblesPara()->whereKey($ciclo->id)->exists(), 403);

        try {
            $this->service->finalizar($ciclo);
        } catch (ValidationException $exception) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => $exception->errors()['estado'][0] ?? 'No se pudo finalizar el ciclo.',
            ]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Ciclo finalizado. El historial se conserva.']);

        return back();
    }

    public function destroy(CicloCultivo $ciclo): RedirectResponse
    {
        abort_unless(CicloCultivo::visiblesPara()->whereKey($ciclo->id)->exists(), 403);

        try {
            $this->service->eliminar($ciclo);
        } catch (ValidationException $exception) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => $exception->errors()['ciclo'][0] ?? 'No se pudo eliminar el ciclo.',
            ]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Ciclo eliminado correctamente.']);

        return redirect()->route('ciclos.index');
    }
}
