<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProduccionRealRequest;
use App\Models\CicloCultivo;
use App\Models\ProduccionReal;
use App\Services\ProduccionService;
use App\Support\Presenters;
use App\Support\Selectores;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProduccionRealController extends Controller
{
    public function __construct(private readonly ProduccionService $service) {}

    public function create(Request $request): Response
    {
        $cicloId = $request->integer('ciclo_id') ?: null;

        return Inertia::render('agrotraza/Produccion/RealForm', [
            'real' => null,
            'ciclo_id' => $cicloId,
            'ciclos' => Selectores::ciclos(),
            'unidades' => Selectores::unidadesMedida(),
            'fecha' => now()->toDateString(),
        ]);
    }

    public function store(ProduccionRealRequest $request): RedirectResponse
    {
        $real = $this->service->registrarReal($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Producción real registrada y diferenciada de la estimación.',
        ]);

        return redirect()->route('produccion.show', $real->ciclo_id);
    }

    public function edit(ProduccionReal $real): Response
    {
        abort_unless(CicloCultivo::visiblesPara()->whereKey($real->ciclo_id)->exists(), 403);

        return Inertia::render('agrotraza/Produccion/RealForm', [
            'real' => Presenters::produccionReal($real->load(['unidad', 'ciclo', 'usuario'])),
            'ciclo_id' => $real->ciclo_id,
            'ciclos' => Selectores::ciclos(),
            'unidades' => Selectores::unidadesMedida(),
            'fecha' => now()->toDateString(),
        ]);
    }

    public function update(ProduccionRealRequest $request, ProduccionReal $real): RedirectResponse
    {
        abort_unless(CicloCultivo::visiblesPara()->whereKey($real->ciclo_id)->exists(), 403);

        $actualizado = $this->service->actualizarReal($real, $request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Producción real corregida; el cambio quedó auditado.',
        ]);

        return redirect()->route('produccion.show', $actualizado->ciclo_id);
    }
}
