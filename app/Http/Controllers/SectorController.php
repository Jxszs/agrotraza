<?php

namespace App\Http\Controllers;

use App\Http\Requests\SectorRequest;
use App\Models\Sector;
use App\Services\AuditService;
use App\Support\Presenters;
use App\Support\Selectores;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SectorController extends Controller
{
    public function index(Request $request): Response
    {
        $sectores = Sector::visiblesPara()
            ->with('predio:id,nombre')
            ->withCount('lotes')
            ->when($request->filled('predio_id'), fn ($query) => $query->where('predio_id', $request->integer('predio_id')))
            ->when($request->string('q')->toString(), fn ($query, string $q) => $query->where('nombre', 'like', "%{$q}%"))
            ->orderBy('nombre')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('agrotraza/Sectores/Index', [
            'sectores' => [
                'data' => $sectores->getCollection()->map(fn (Sector $sector): array => Presenters::sector($sector))->all(),
                'links' => $sectores->linkCollection()->all(),
                'meta' => [
                    'current_page' => $sectores->currentPage(),
                    'last_page' => $sectores->lastPage(),
                    'per_page' => $sectores->perPage(),
                    'total' => $sectores->total(),
                ],
            ],
            'predios' => Selectores::predios(),
            'filtros' => $request->only(['q', 'predio_id']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('agrotraza/Sectores/Form', [
            'sector' => null,
            'predios' => Selectores::predios(),
        ]);
    }

    public function store(SectorRequest $request): RedirectResponse
    {
        $datos = $request->validated();
        $sector = Sector::query()->create($datos);

        AuditService::registrar('Creó sector', 'Sector', $sector->id, null, $datos);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sector creado correctamente.']);

        return redirect()->route('sectores.index');
    }

    public function edit(Sector $sector): Response
    {
        return Inertia::render('agrotraza/Sectores/Form', [
            'sector' => Presenters::sector($sector),
            'predios' => Selectores::predios(),
        ]);
    }

    public function update(SectorRequest $request, Sector $sector): RedirectResponse
    {
        $datos = $request->validated();
        $anteriores = AuditService::valoresAnteriores($sector, array_keys($datos));

        $sector->update($datos);

        AuditService::registrar('Actualizó sector', 'Sector', $sector->id, $anteriores, $datos);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sector actualizado correctamente.']);

        return redirect()->route('sectores.index');
    }

    public function destroy(Sector $sector): RedirectResponse
    {
        if ($sector->lotes()->exists()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'No se puede eliminar: el sector tiene lotes asociados.',
            ]);

            return back();
        }

        $anteriores = $sector->only(['predio_id', 'nombre', 'descripcion']);
        $sector->delete();

        AuditService::registrar('Eliminó sector', 'Sector', $sector->id, $anteriores, null);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sector eliminado correctamente.']);

        return redirect()->route('sectores.index');
    }
}
