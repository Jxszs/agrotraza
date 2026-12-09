<?php

namespace App\Http\Controllers;

use App\Http\Requests\UsoRecursoRequest;
use App\Models\CicloCultivo;
use App\Models\UsoRecurso;
use App\Services\RecursoService;
use App\Support\Presenters;
use App\Support\Selectores;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UsoRecursoController extends Controller
{
    public function __construct(private readonly RecursoService $service) {}

    public function create(Request $request): Response
    {
        return Inertia::render('agrotraza/Recursos/Planificacion/UsoForm', [
            'uso' => null,
            'ciclo_id' => $request->integer('ciclo_id') ?: null,
            'recurso_id' => $request->integer('recurso_id') ?: null,
            'ciclos' => Selectores::ciclos(),
            'recursos' => Selectores::recursos(),
            'unidades' => Selectores::unidadesMedida(),
            'fecha' => now()->toDateString(),
        ]);
    }

    public function store(UsoRecursoRequest $request): RedirectResponse
    {
        $uso = $this->service->registrarUso($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Uso real del recurso registrado y diferenciado de la estimación.']);

        return redirect()->route('recursos.planificacion.show', $uso->ciclo_id);
    }

    public function edit(UsoRecurso $uso): Response
    {
        abort_unless(CicloCultivo::visiblesPara()->whereKey($uso->ciclo_id)->exists(), 403);

        return Inertia::render('agrotraza/Recursos/Planificacion/UsoForm', [
            'uso' => Presenters::usoRecurso($uso->load(['recurso', 'unidad', 'usuario'])),
            'ciclo_id' => $uso->ciclo_id,
            'recurso_id' => $uso->recurso_id,
            'ciclos' => Selectores::ciclos(),
            'recursos' => Selectores::recursos(),
            'unidades' => Selectores::unidadesMedida(),
            'fecha' => now()->toDateString(),
        ]);
    }

    public function update(UsoRecursoRequest $request, UsoRecurso $uso): RedirectResponse
    {
        abort_unless(CicloCultivo::visiblesPara()->whereKey($uso->ciclo_id)->exists(), 403);

        $actualizado = $this->service->actualizarUso($uso, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Uso de recurso corregido; el cambio quedó auditado.']);

        return redirect()->route('recursos.planificacion.show', $actualizado->ciclo_id);
    }
}
