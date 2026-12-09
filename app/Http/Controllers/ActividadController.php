<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActividadRequest;
use App\Http\Requests\CorreccionActividadRequest;
use App\Models\Actividad;
use App\Services\AuditService;
use App\Services\OperarioService;
use App\Services\TrazabilidadService;
use App\Support\Catalogos;
use App\Support\Presenters;
use App\Support\Selectores;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ActividadController extends Controller
{
    /** @return array<string, mixed> */
    private function opciones(?Actividad $actividad = null): array
    {
        $loteId = $actividad?->lote_id;

        return [
            'lotes' => Selectores::lotes(),
            'ciclos' => Selectores::ciclos(loteId: $loteId),
            'responsables' => Selectores::usuarios(),
            'operarios' => Selectores::operarios($loteId, $actividad?->fecha->toDateString()),
            'unidades' => Selectores::unidadesMedida(),
            'resultados' => Catalogos::opciones(Catalogos::RESULTADOS_CONTROL_CALIDAD),
            'tipos' => Catalogos::opciones(Catalogos::TIPOS_ACTIVIDAD),
            'estados' => Catalogos::opciones(Catalogos::ESTADOS_ACTIVIDAD),
        ];
    }

    public function index(Request $request): Response
    {
        $actividades = TrazabilidadService::consultar($request)
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('agrotraza/Actividades/Index', [
            'actividades' => [
                'data' => $actividades->getCollection()->map(fn (Actividad $actividad): array => Presenters::actividad($actividad))->all(),
                'links' => $actividades->linkCollection()->all(),
                'meta' => [
                    'current_page' => $actividades->currentPage(),
                    'last_page' => $actividades->lastPage(),
                    'per_page' => $actividades->perPage(),
                    'total' => $actividades->total(),
                ],
            ],
            ...$this->opciones(),
            'filtros' => $request->only(TrazabilidadService::FILTROS),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('agrotraza/Actividades/Form', [
            'actividad' => null,
            ...$this->opciones(),
        ]);
    }

    public function store(ActividadRequest $request): RedirectResponse
    {
        TrazabilidadService::registrar($request->validated());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Actividad registrada correctamente.']);

        return redirect()->route('actividades.index');
    }

    public function edit(Actividad $actividad): Response
    {
        abort_unless(Actividad::visiblesPara()->whereKey($actividad->id)->exists(), 403);

        return Inertia::render('agrotraza/Actividades/Form', [
            'actividad' => Presenters::actividad($actividad),
            ...$this->opciones($actividad),
        ]);
    }

    public function update(ActividadRequest $request, Actividad $actividad): RedirectResponse
    {
        abort_unless(Actividad::visiblesPara()->whereKey($actividad->id)->exists(), 403);

        $datos = $request->validated();
        $datos['operario'] = OperarioService::etiqueta($datos);
        $anteriores = AuditService::valoresAnteriores($actividad, array_keys($datos) + ['operario_id']);

        $actividad->update($datos);

        AuditService::registrar(
            'Actualizó actividad',
            'Actividad',
            $actividad->id,
            $anteriores,
            $datos,
            ['actividad_id' => $actividad->id, 'lote_id' => $actividad->lote_id],
        );
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Actividad actualizada correctamente.']);

        return redirect()->route('actividades.index');
    }

    public function corregir(CorreccionActividadRequest $request, Actividad $actividad): RedirectResponse
    {
        abort_unless(Actividad::visiblesPara()->whereKey($actividad->id)->exists(), 403);

        TrazabilidadService::corregir($actividad, $request->validated(), $request->string('motivo')->toString());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Corrección registrada y auditada.']);

        return redirect()->route('historial.index', ['lote_id' => $actividad->lote_id]);
    }

    public function destroy(Actividad $actividad): RedirectResponse
    {
        abort_unless(Actividad::visiblesPara()->whereKey($actividad->id)->exists(), 403);

        $anteriores = $actividad->only([
            'lote_id', 'ciclo_id', 'user_id', 'responsable_id', 'operario_id',
            'tipo', 'fecha', 'hora', 'operario', 'estado', 'observaciones',
            'cantidad', 'unidad_id', 'resultado',
        ]);
        $loteId = $actividad->lote_id;
        $actividad->delete();

        AuditService::registrar(
            'Eliminó actividad',
            'Actividad',
            $actividad->id,
            $anteriores,
            null,
            ['actividad_id' => $actividad->id, 'lote_id' => $loteId],
        );
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Actividad eliminada.']);

        return redirect()->route('actividades.index');
    }
}
