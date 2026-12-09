<?php

namespace App\Http\Controllers;

use App\Http\Requests\UnidadMedidaRequest;
use App\Models\UnidadMedida;
use App\Services\AuditService;
use App\Support\Catalogos;
use App\Support\Presenters;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UnidadMedidaController extends Controller
{
    public function index(Request $request): Response
    {
        $unidades = UnidadMedida::query()
            ->when($request->filled('tipo'), fn ($query) => $query->where('tipo', $request->string('tipo')->toString()))
            ->orderBy('tipo')
            ->orderBy('nombre')
            ->get()
            ->map(fn (UnidadMedida $unidad): array => Presenters::unidadMedida($unidad))
            ->all();

        return Inertia::render('agrotraza/Unidades/Index', [
            'unidades' => $unidades,
            'tipos' => Catalogos::opciones(Catalogos::TIPOS_UNIDAD),
            'filtros' => $request->only(['tipo']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('agrotraza/Unidades/Form', [
            'unidad' => null,
            'tipos' => Catalogos::opciones(Catalogos::TIPOS_UNIDAD),
        ]);
    }

    public function store(UnidadMedidaRequest $request): RedirectResponse
    {
        $datos = $request->validated();
        $unidad = UnidadMedida::query()->create($datos);

        AuditService::registrar('Creó unidad de medida', 'UnidadMedida', $unidad->id, null, $datos);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Unidad de medida registrada.']);

        return redirect()->route('unidades.index');
    }

    public function edit(UnidadMedida $unidad): Response
    {
        return Inertia::render('agrotraza/Unidades/Form', [
            'unidad' => Presenters::unidadMedida($unidad),
            'tipos' => Catalogos::opciones(Catalogos::TIPOS_UNIDAD),
        ]);
    }

    public function update(UnidadMedidaRequest $request, UnidadMedida $unidad): RedirectResponse
    {
        $datos = $request->validated();
        $anteriores = AuditService::valoresAnteriores($unidad, array_keys($datos));

        $unidad->update($datos);

        AuditService::registrar('Actualizó unidad de medida', 'UnidadMedida', $unidad->id, $anteriores, $datos);
        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Unidad actualizada. Las estimaciones históricas conservan su propio factor.',
        ]);

        return redirect()->route('unidades.index');
    }

    public function cambiarEstado(Request $request, UnidadMedida $unidad): RedirectResponse
    {
        $request->validate(['activo' => ['required', 'boolean']]);

        $anteriores = ['activo' => $unidad->activo];
        $unidad->update(['activo' => $request->boolean('activo')]);

        AuditService::registrar('Cambió estado de unidad de medida', 'UnidadMedida', $unidad->id, $anteriores, ['activo' => $unidad->activo]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Estado de la unidad actualizado.']);

        return back();
    }

    public function destroy(UnidadMedida $unidad): RedirectResponse
    {
        $enUso = $unidad->estimaciones()->exists()
            || $unidad->produccionesReales()->exists()
            || $unidad->recursos()->exists()
            || $unidad->estimacionesRecurso()->exists()
            || $unidad->usosRecurso()->exists();

        if ($enUso) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'No se puede eliminar: la unidad está usada por estimaciones o producción real. Desactívala para conservar el historial.',
            ]);

            return back();
        }

        $anteriores = $unidad->only(['nombre', 'simbolo', 'tipo', 'factor_base', 'activo']);
        $unidad->delete();

        AuditService::registrar('Eliminó unidad de medida', 'UnidadMedida', $unidad->id, $anteriores, null);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Unidad eliminada correctamente.']);

        return redirect()->route('unidades.index');
    }
}
