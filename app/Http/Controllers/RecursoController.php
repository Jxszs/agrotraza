<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecursoRequest;
use App\Models\Recurso;
use App\Services\AuditService;
use App\Support\Catalogos;
use App\Support\Presenters;
use App\Support\Selectores;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RecursoController extends Controller
{
    public function index(Request $request): Response
    {
        $recursos = Recurso::query()
            ->when($request->filled('tipo'), fn ($query) => $query->where('tipo', $request->string('tipo')->toString()))
            ->with('unidad:id,simbolo')
            ->orderBy('nombre')
            ->get()
            ->map(fn (Recurso $recurso): array => Presenters::recurso($recurso))
            ->all();

        return Inertia::render('agrotraza/Recursos/Index', [
            'recursos' => $recursos,
            'tipos' => Catalogos::opciones(Catalogos::TIPOS_RECURSO),
            'filtros' => $request->only(['tipo']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('agrotraza/Recursos/Form', [
            'recurso' => null,
            'tipos' => Catalogos::opciones(Catalogos::TIPOS_RECURSO),
            'unidades' => Selectores::unidadesMedida(),
        ]);
    }

    public function store(RecursoRequest $request): RedirectResponse
    {
        $datos = $request->validated();
        $recurso = Recurso::query()->create($datos);

        AuditService::registrar('Creó recurso', 'Recurso', $recurso->id, null, $datos);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Recurso registrado.']);

        return redirect()->route('recursos.index');
    }

    public function edit(Recurso $recurso): Response
    {
        return Inertia::render('agrotraza/Recursos/Form', [
            'recurso' => Presenters::recurso($recurso->load('unidad')),
            'tipos' => Catalogos::opciones(Catalogos::TIPOS_RECURSO),
            'unidades' => Selectores::unidadesMedida(),
        ]);
    }

    public function update(RecursoRequest $request, Recurso $recurso): RedirectResponse
    {
        $datos = $request->validated();
        $anteriores = AuditService::valoresAnteriores($recurso, array_keys($datos));

        $recurso->update($datos);

        AuditService::registrar('Actualizó recurso', 'Recurso', $recurso->id, $anteriores, $datos);
        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Recurso actualizado. Las estimaciones históricas conservan su propia unidad.',
        ]);

        return redirect()->route('recursos.index');
    }

    public function cambiarEstado(Request $request, Recurso $recurso): RedirectResponse
    {
        $request->validate(['activo' => ['required', 'boolean']]);

        $anteriores = ['activo' => $recurso->activo];
        $recurso->update(['activo' => $request->boolean('activo')]);

        AuditService::registrar('Cambió estado de recurso', 'Recurso', $recurso->id, $anteriores, ['activo' => $recurso->activo]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Estado del recurso actualizado.']);

        return back();
    }

    public function destroy(Recurso $recurso): RedirectResponse
    {
        if ($recurso->estimaciones()->exists() || $recurso->usos()->exists()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'No se puede eliminar: el recurso tiene estimaciones o usos registrados. Desactívalo para conservar el historial.',
            ]);

            return back();
        }

        $anteriores = $recurso->only(['nombre', 'tipo', 'unidad_id', 'dosis_referencia', 'activo']);
        $recurso->delete();

        AuditService::registrar('Eliminó recurso', 'Recurso', $recurso->id, $anteriores, null);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Recurso eliminado correctamente.']);

        return redirect()->route('recursos.index');
    }
}
