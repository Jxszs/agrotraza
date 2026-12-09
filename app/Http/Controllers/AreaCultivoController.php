<?php

namespace App\Http\Controllers;

use App\Http\Requests\AreaCultivoRequest;
use App\Models\AreaCultivo;
use App\Services\AuditService;
use App\Support\Presenters;
use App\Support\Selectores;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AreaCultivoController extends Controller
{
    public function index(Request $request): Response
    {
        $q = $request->string('q')->toString();

        $areas = AreaCultivo::visiblesPara()
            ->with('lote.sector.predio')
            ->withCount('ciclos')
            ->when($q !== '', fn ($query) => $query->where('areas_cultivo.nombre', 'like', "%{$q}%"))
            ->when($request->filled('lote_id'), fn ($query) => $query->where('areas_cultivo.lote_id', $request->integer('lote_id')))
            ->orderBy('areas_cultivo.nombre')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('agrotraza/Areas/Index', [
            'areas' => [
                'data' => $areas->getCollection()->map(fn (AreaCultivo $area): array => Presenters::areaCultivo($area))->all(),
                'links' => $areas->linkCollection()->all(),
                'meta' => [
                    'current_page' => $areas->currentPage(),
                    'last_page' => $areas->lastPage(),
                    'per_page' => $areas->perPage(),
                    'total' => $areas->total(),
                ],
            ],
            'lotes' => Selectores::lotes(),
            'filtros' => $request->only(['q', 'lote_id']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('agrotraza/Areas/Form', [
            'area' => null,
            'lotes' => Selectores::lotes(),
        ]);
    }

    public function store(AreaCultivoRequest $request): RedirectResponse
    {
        $datos = $request->validated();

        $area = AreaCultivo::query()->create($datos);

        AuditService::registrar('Creó área de cultivo', 'AreaCultivo', $area->id, null, $datos);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Área de cultivo creada correctamente.']);

        return redirect()->route('areas.index');
    }

    public function edit(AreaCultivo $area): Response
    {
        abort_unless(AreaCultivo::visiblesPara()->whereKey($area->id)->exists(), 403);

        return Inertia::render('agrotraza/Areas/Form', [
            'area' => Presenters::areaCultivo($area),
            'lotes' => Selectores::lotes(),
        ]);
    }

    public function update(AreaCultivoRequest $request, AreaCultivo $area): RedirectResponse
    {
        abort_unless(AreaCultivo::visiblesPara()->whereKey($area->id)->exists(), 403);

        $datos = $request->validated();
        $anteriores = AuditService::valoresAnteriores($area, array_keys($datos));

        $area->update($datos);

        AuditService::registrar('Actualizó área de cultivo', 'AreaCultivo', $area->id, $anteriores, $datos);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Área de cultivo actualizada correctamente.']);

        return redirect()->route('areas.index');
    }

    public function destroy(AreaCultivo $area): RedirectResponse
    {
        abort_unless(AreaCultivo::visiblesPara()->whereKey($area->id)->exists(), 403);

        if ($area->ciclos()->exists()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'No se puede eliminar: el área tiene ciclos de cultivo asociados.',
            ]);

            return back();
        }

        $anteriores = $area->only(['lote_id', 'nombre', 'superficie', 'descripcion']);
        $area->delete();

        AuditService::registrar('Eliminó área de cultivo', 'AreaCultivo', $area->id, $anteriores, null);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Área de cultivo eliminada correctamente.']);

        return redirect()->route('areas.index');
    }
}
