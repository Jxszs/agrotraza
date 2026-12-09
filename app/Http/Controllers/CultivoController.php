<?php

namespace App\Http\Controllers;

use App\Http\Requests\CultivoRequest;
use App\Models\Cultivo;
use App\Services\AuditService;
use App\Support\Catalogos;
use App\Support\Presenters;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CultivoController extends Controller
{
    public function index(Request $request): Response
    {
        $q = $request->string('q')->toString();

        $cultivos = Cultivo::query()
            ->withCount('ciclos')
            ->when($q !== '', function ($query) use ($q): void {
                $query->where(function ($query) use ($q): void {
                    $query->where('nombre', 'like', "%{$q}%")
                        ->orWhere('nombre_cientifico', 'like', "%{$q}%")
                        ->orWhere('variedad', 'like', "%{$q}%");
                });
            })
            ->when($request->filled('estado'), fn ($query) => $query->where('estado', $request->string('estado')->toString()))
            ->orderBy('nombre')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('agrotraza/Cultivos/Index', [
            'cultivos' => [
                'data' => $cultivos->getCollection()->map(fn (Cultivo $cultivo): array => Presenters::cultivo($cultivo))->all(),
                'links' => $cultivos->linkCollection()->all(),
                'meta' => [
                    'current_page' => $cultivos->currentPage(),
                    'last_page' => $cultivos->lastPage(),
                    'per_page' => $cultivos->perPage(),
                    'total' => $cultivos->total(),
                ],
            ],
            'estados' => Catalogos::opciones(Catalogos::ESTADOS_CULTIVO),
            'filtros' => $request->only(['q', 'estado']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('agrotraza/Cultivos/Form', [
            'cultivo' => null,
            'estados' => Catalogos::opciones(Catalogos::ESTADOS_CULTIVO),
        ]);
    }

    public function store(CultivoRequest $request): RedirectResponse
    {
        $datos = $this->normalizarInformacion($request->validated());

        $cultivo = Cultivo::query()->create($datos);

        AuditService::registrar('Creó cultivo', 'Cultivo', $cultivo->id, null, $datos);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Cultivo registrado correctamente.']);

        return redirect()->route('cultivos.index');
    }

    public function edit(Cultivo $cultivo): Response
    {
        return Inertia::render('agrotraza/Cultivos/Form', [
            'cultivo' => Presenters::cultivo($cultivo),
            'estados' => Catalogos::opciones(Catalogos::ESTADOS_CULTIVO),
        ]);
    }

    public function update(CultivoRequest $request, Cultivo $cultivo): RedirectResponse
    {
        $datos = $this->normalizarInformacion($request->validated());
        $anteriores = AuditService::valoresAnteriores($cultivo, array_keys($datos));

        $cultivo->update($datos);

        AuditService::registrar('Actualizó cultivo', 'Cultivo', $cultivo->id, $anteriores, $datos);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Cultivo actualizado correctamente.']);

        return redirect()->route('cultivos.index');
    }

    public function cambiarEstado(Request $request, Cultivo $cultivo): RedirectResponse
    {
        $request->validate(['estado' => ['required', Rule::in(array_keys(Catalogos::ESTADOS_CULTIVO))]]);

        $anteriores = ['estado' => $cultivo->estado];
        $cultivo->update(['estado' => $request->string('estado')->toString()]);

        AuditService::registrar('Cambió estado de cultivo', 'Cultivo', $cultivo->id, $anteriores, ['estado' => $cultivo->estado]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Estado del cultivo actualizado.']);

        return back();
    }

    public function destroy(Cultivo $cultivo): RedirectResponse
    {
        if ($cultivo->ciclos()->exists()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'No se puede eliminar: el cultivo tiene ciclos registrados. Puede desactivarlo para conservar el historial.',
            ]);

            return back();
        }

        $anteriores = $cultivo->only(['nombre', 'nombre_cientifico', 'variedad', 'descripcion', 'estado']);
        $cultivo->delete();

        AuditService::registrar('Eliminó cultivo', 'Cultivo', $cultivo->id, $anteriores, null);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Cultivo eliminado correctamente.']);

        return redirect()->route('cultivos.index');
    }

    /**
     * El formulario envía la información adicional como texto JSON; el modelo
     * la almacena como arreglo para aprovechar el cast declarado.
     *
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function normalizarInformacion(array $datos): array
    {
        if (! empty($datos['informacion_adicional'])) {
            $decodificado = json_decode((string) $datos['informacion_adicional'], true);

            $datos['informacion_adicional'] = is_array($decodificado) ? $decodificado : null;
        }

        return $datos;
    }
}
