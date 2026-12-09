<?php

namespace App\Http\Controllers;

use App\Http\Requests\PredioRequest;
use App\Models\Actividad;
use App\Models\Predio;
use App\Services\AuditService;
use App\Services\TrazadoPredioService;
use App\Support\Presenters;
use App\Support\Selectores;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PredioController extends Controller
{
    public function __construct(private readonly TrazadoPredioService $trazado) {}

    public function index(Request $request): Response
    {
        $filtros = $request->only(['q', 'activo']);

        $predios = Predio::visiblesPara()
            ->withCount('sectores')
            ->when($request->string('q')->toString(), function ($query, string $q): void {
                $query->where(function ($query) use ($q): void {
                    $query->where('nombre', 'like', "%{$q}%")
                        ->orWhere('propietario', 'like', "%{$q}%")
                        ->orWhere('ubicacion', 'like', "%{$q}%");
                });
            })
            ->when($request->filled('activo'), fn ($query) => $query->where('activo', $request->boolean('activo')))
            ->orderBy('nombre')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('agrotraza/Predios/Index', [
            'predios' => [
                'data' => $predios->getCollection()->map(fn (Predio $predio): array => Presenters::predio($predio))->all(),
                'links' => $predios->linkCollection()->all(),
                'meta' => [
                    'current_page' => $predios->currentPage(),
                    'last_page' => $predios->lastPage(),
                    'per_page' => $predios->perPage(),
                    'total' => $predios->total(),
                ],
            ],
            'filtros' => $filtros,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('agrotraza/Predios/Form', [
            'predio' => null,
            'propietarios' => $this->usuariosParaSelector(),
            'trazado' => ['geojson' => null],
            'versiones' => [],
        ]);
    }

    public function store(PredioRequest $request): RedirectResponse
    {
        $datos = $request->validated();
        $datos['activo'] = $request->boolean('activo', true);

        if ($request->filled('geojson')) {
            $this->trazado->crear($datos, $request->user());
            Inertia::flash('toast', [
                'type' => 'success',
                'message' => 'Predio, trazado y subdivisiones creados correctamente.',
            ]);

            return redirect()->route('predios.index');
        }

        $predio = Predio::query()->create($datos);

        AuditService::registrar('Creó predio', 'Predio', $predio->id, null, $datos);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Predio creado correctamente.']);

        return redirect()->route('predios.index');
    }

    public function show(Predio $predio): Response
    {
        $this->asegurarVisible($predio);

        $predio->load('sectores.lotes');

        $actividades = Actividad::query()
            ->whereHas('lote.sector', fn ($query) => $query->where('predio_id', $predio->id))
            ->with(['lote.sector.predio', 'responsable', 'registradoPor'])
            ->latest('fecha')
            ->limit(8)
            ->get()
            ->map(fn (Actividad $actividad): array => Presenters::actividad($actividad))
            ->all();

        return Inertia::render('agrotraza/Predios/Show', [
            'predio' => Presenters::predio($predio),
            'sectores' => $predio->sectores->map(fn ($sector): array => [
                'id' => $sector->id,
                'nombre' => $sector->nombre,
                'descripcion' => $sector->descripcion,
                'superficie' => $sector->superficie !== null ? (float) $sector->superficie : null,
                'lotes' => $sector->lotes->map(fn ($lote): array => Presenters::lote($lote))->all(),
            ])->all(),
            'actividades' => $actividades,
        ]);
    }

    public function edit(Predio $predio): Response
    {
        $this->asegurarVisible($predio);

        return Inertia::render('agrotraza/Predios/Form', [
            'predio' => Presenters::predio($predio),
            'soloSubdivision' => request()->user()->esAgronomo(),
            'propietarios' => $this->usuariosParaSelector(),
            'trazado' => ['geojson' => $this->trazado->geojsonActual($predio)],
            'versiones' => $this->trazado->versiones($predio),
        ]);
    }

    public function update(PredioRequest $request, Predio $predio): RedirectResponse
    {
        $this->asegurarVisible($predio);

        $datos = $request->validated();
        $datos['activo'] = $request->boolean('activo');

        if ($request->filled('geojson')) {
            $this->trazado->actualizar($predio, $datos, $request->user());
            Inertia::flash('toast', [
                'type' => 'success',
                'message' => 'Predio, trazado y subdivisiones actualizados correctamente.',
            ]);

            return redirect()->route('predios.index');
        }

        if ($request->user()->esAgronomo()) {
            unset($datos['superficie']);
        }

        $anteriores = AuditService::valoresAnteriores($predio, array_keys($datos));

        $predio->update($datos);

        AuditService::registrar('Actualizó predio', 'Predio', $predio->id, $anteriores, $datos);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Predio actualizado correctamente.']);

        return redirect()->route('predios.index');
    }

    public function cambiarEstado(Request $request, Predio $predio): RedirectResponse
    {
        $this->asegurarVisible($predio);

        $request->validate(['activo' => ['required', 'boolean']]);

        $anteriores = ['activo' => $predio->activo];
        $predio->update(['activo' => $request->boolean('activo')]);

        AuditService::registrar(
            $predio->activo ? 'Activó predio' : 'Desactivó predio',
            'Predio',
            $predio->id,
            $anteriores,
            ['activo' => $predio->activo],
        );
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Estado del predio actualizado.']);

        return back();
    }

    public function destroy(Predio $predio): RedirectResponse
    {
        $this->asegurarVisible($predio);

        $predio->update(['activo' => false]);

        AuditService::registrar(
            'Desactivó predio',
            'Predio',
            $predio->id,
            ['activo' => true],
            ['activo' => false],
        );
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Predio desactivado. Su historial se conserva.']);

        return redirect()->route('predios.index');
    }

    private function asegurarVisible(Predio $predio): void
    {
        abort_unless(Predio::visiblesPara()->whereKey($predio->id)->exists(), 403);
    }

    /** @return array<int, array{value: int, label: string}> */
    private function usuariosParaSelector(): array
    {
        return Selectores::usuarios();
    }
}
