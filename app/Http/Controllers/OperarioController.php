<?php

namespace App\Http\Controllers;

use App\Http\Requests\OperarioRequest;
use App\Models\Operario;
use App\Services\AuditService;
use App\Support\Presenters;
use App\Support\Selectores;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class OperarioController extends Controller
{
    public function index(Request $request): Response
    {
        $operarios = Operario::query()
            ->when($request->filled('q'), fn ($query) => $query->where(function ($inner) use ($request): void {
                $q = $request->string('q')->toString();
                $inner->where('nombre', 'like', "%{$q}%")->orWhere('documento', 'like', "%{$q}%");
            }))
            ->when($request->filled('activo'), fn ($query) => $query->where('activo', $request->boolean('activo')))
            ->with('asignaciones.predio:id,nombre')
            ->orderBy('nombre')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('agrotraza/Operarios/Index', [
            'operarios' => [
                'data' => $operarios->getCollection()->map(fn (Operario $operario): array => Presenters::operario($operario))->all(),
                'links' => $operarios->linkCollection()->all(),
                'meta' => [
                    'current_page' => $operarios->currentPage(),
                    'last_page' => $operarios->lastPage(),
                    'per_page' => $operarios->perPage(),
                    'total' => $operarios->total(),
                ],
            ],
            'filtros' => $request->only(['q', 'activo']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('agrotraza/Operarios/Form', [
            'operario' => null,
            'predios' => Selectores::predios(),
        ]);
    }

    public function store(OperarioRequest $request): RedirectResponse
    {
        $datos = $request->validated();
        $asignaciones = $datos['asignaciones'] ?? [];
        unset($datos['asignaciones']);

        $operario = DB::transaction(function () use ($datos, $asignaciones): Operario {
            $operario = Operario::query()->create($datos);
            $this->sincronizar($operario, $asignaciones);
            AuditService::registrar('Creó operario', 'Operario', $operario->id, null, $datos);

            return $operario;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Operario registrado correctamente.']);

        return redirect()->route('operarios.index');
    }

    public function edit(Operario $operario): Response
    {
        return Inertia::render('agrotraza/Operarios/Form', [
            'operario' => Presenters::operario($operario),
            'predios' => Selectores::predios(),
        ]);
    }

    public function update(OperarioRequest $request, Operario $operario): RedirectResponse
    {
        $datos = $request->validated();
        $asignaciones = $datos['asignaciones'] ?? null;
        unset($datos['asignaciones']);
        $anteriores = AuditService::valoresAnteriores($operario, array_keys($datos));

        DB::transaction(function () use ($operario, $datos, $asignaciones, $anteriores): void {
            $operario->update($datos);

            if ($asignaciones !== null) {
                $this->sincronizar($operario, $asignaciones);
            }

            AuditService::registrar('Actualizó operario', 'Operario', $operario->id, $anteriores, $datos);
        });
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Operario actualizado correctamente.']);

        return redirect()->route('operarios.index');
    }

    public function guardarAsignaciones(OperarioRequest $request, Operario $operario): RedirectResponse
    {
        $asignaciones = $request->validated()['asignaciones'] ?? [];

        DB::transaction(function () use ($operario, $asignaciones): void {
            $this->sincronizar($operario, $asignaciones);
            AuditService::registrar(
                'Actualizó vigencia de operario',
                'Operario',
                $operario->id,
                null,
                ['asignaciones' => $asignaciones],
            );
        });
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Vigencia actualizada.']);

        return redirect()->route('operarios.edit', $operario);
    }

    /**
     * Reemplaza el historial de asignaciones: se reescriben las vigencias, no
     * las actividades ya registradas con el operario.
     *
     * @param  array<int, array<string, mixed>>  $asignaciones
     */
    private function sincronizar(Operario $operario, array $asignaciones): void
    {
        $operario->asignaciones()->delete();

        foreach ($asignaciones as $asignacion) {
            $operario->asignaciones()->create([
                'predio_id' => $asignacion['predio_id'],
                'fecha_inicio' => $asignacion['fecha_inicio'],
                'fecha_fin' => $asignacion['fecha_fin'] ?? null,
            ]);
        }
    }
}
