<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoteRequest;
use App\Models\Lote;
use App\Services\AuditService;
use App\Support\Catalogos;
use App\Support\Presenters;
use App\Support\Selectores;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LoteController extends Controller
{
    public function index(Request $request): Response
    {
        $lotes = Lote::visiblesPara()
            ->with('sector.predio:id,nombre')
            ->withCount('actividades')
            ->when($request->filled('predio_id'), function ($query) use ($request): void {
                $query->whereHas('sector', fn ($q) => $q->where('predio_id', $request->integer('predio_id')));
            })
            ->when($request->filled('sector_id'), fn ($query) => $query->where('sector_id', $request->integer('sector_id')))
            ->when($request->filled('estado'), fn ($query) => $query->where('estado', $request->string('estado')->toString()))
            ->when($request->string('q')->toString(), fn ($query, string $q) => $query->where('nombre', 'like', "%{$q}%"))
            ->orderBy('nombre')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('agrotraza/Lotes/Index', [
            'lotes' => [
                'data' => $lotes->getCollection()->map(fn (Lote $lote): array => Presenters::lote($lote))->all(),
                'links' => $lotes->linkCollection()->all(),
                'meta' => [
                    'current_page' => $lotes->currentPage(),
                    'last_page' => $lotes->lastPage(),
                    'per_page' => $lotes->perPage(),
                    'total' => $lotes->total(),
                ],
            ],
            'predios' => Selectores::predios(),
            'sectores' => Selectores::sectores(),
            'estados' => Catalogos::opciones(Catalogos::ESTADOS_LOTE),
            'filtros' => $request->only(['q', 'predio_id', 'sector_id', 'estado']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('agrotraza/Lotes/Form', [
            'lote' => null,
            'sectores' => Selectores::sectores(),
            'estados' => Catalogos::opciones(Catalogos::ESTADOS_LOTE),
        ]);
    }

    public function store(LoteRequest $request): RedirectResponse
    {
        $datos = $request->validated();
        $lote = Lote::query()->create($datos);

        AuditService::registrar('Creó lote', 'Lote', $lote->id, null, $datos);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Lote creado correctamente.']);

        return redirect()->route('lotes.index');
    }

    public function edit(Lote $lote): Response
    {
        return Inertia::render('agrotraza/Lotes/Form', [
            'lote' => Presenters::lote($lote),
            'sectores' => Selectores::sectores(),
            'estados' => Catalogos::opciones(Catalogos::ESTADOS_LOTE),
        ]);
    }

    public function update(LoteRequest $request, Lote $lote): RedirectResponse
    {
        $datos = $request->validated();
        $anteriores = AuditService::valoresAnteriores($lote, array_keys($datos));

        $lote->update($datos);

        AuditService::registrar('Actualizó lote', 'Lote', $lote->id, $anteriores, $datos);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Lote actualizado correctamente.']);

        return redirect()->route('lotes.index');
    }

    public function cambiarEstado(Request $request, Lote $lote): RedirectResponse
    {
        $request->validate([
            'estado' => ['required', 'in:'.implode(',', array_keys(Catalogos::ESTADOS_LOTE))],
        ]);

        $anteriores = ['estado' => $lote->estado];
        $lote->update(['estado' => $request->string('estado')->toString()]);

        AuditService::registrar('Cambió estado de lote', 'Lote', $lote->id, $anteriores, ['estado' => $lote->estado]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Estado del lote actualizado.']);

        return back();
    }

    public function destroy(Lote $lote): RedirectResponse
    {
        if ($lote->actividades()->exists()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'No se puede eliminar: el lote tiene actividades registradas.',
            ]);

            return back();
        }

        if ($lote->areasCultivo()->exists() || $lote->ciclos()->exists()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'No se puede eliminar: el lote tiene áreas o ciclos de cultivo asociados.',
            ]);

            return back();
        }

        $anteriores = $lote->only(['sector_id', 'nombre', 'superficie', 'estado']);
        $lote->delete();

        AuditService::registrar('Eliminó lote', 'Lote', $lote->id, $anteriores, null);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Lote eliminado correctamente.']);

        return redirect()->route('lotes.index');
    }
}
