<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReglaPlantacionRequest;
use App\Models\ReglaPlantacion;
use App\Services\AuditService;
use App\Support\Catalogos;
use App\Support\Presenters;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReglaPlantacionController extends Controller
{
    public function index(): Response
    {
        $reglas = ReglaPlantacion::query()
            ->orderBy('tipo')
            ->get()
            ->map(fn (ReglaPlantacion $regla): array => Presenters::reglaPlantacion($regla))
            ->all();

        return Inertia::render('agrotraza/Reglas/Index', [
            'reglas' => $reglas,
            'tipos' => Catalogos::opciones(Catalogos::TIPOS_REGLA_PLANTACION),
            'severidades' => Catalogos::opciones(Catalogos::SEVERIDADES_REGLA),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('agrotraza/Reglas/Form', [
            'regla' => null,
            'tipos' => Catalogos::opciones(Catalogos::TIPOS_REGLA_PLANTACION),
            'severidades' => Catalogos::opciones(Catalogos::SEVERIDADES_REGLA),
        ]);
    }

    public function store(ReglaPlantacionRequest $request): RedirectResponse
    {
        $datos = $this->normalizar($request->validated());
        $regla = ReglaPlantacion::query()->create($datos);

        AuditService::registrar('Creó regla de plantación', 'ReglaPlantacion', $regla->id, null, $datos);
        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Regla de plantación creada. Los umbrales son los introducidos por usted; el sistema no sugiere valores agronómicos.',
        ]);

        return redirect()->route('reglas-plantacion.index');
    }

    public function edit(ReglaPlantacion $regla): Response
    {
        return Inertia::render('agrotraza/Reglas/Form', [
            'regla' => Presenters::reglaPlantacion($regla),
            'tipos' => Catalogos::opciones(Catalogos::TIPOS_REGLA_PLANTACION),
            'severidades' => Catalogos::opciones(Catalogos::SEVERIDADES_REGLA),
        ]);
    }

    public function update(ReglaPlantacionRequest $request, ReglaPlantacion $regla): RedirectResponse
    {
        $datos = $this->normalizar($request->validated());
        $anteriores = AuditService::valoresAnteriores($regla, array_keys($datos));

        $regla->update($datos);

        AuditService::registrar('Actualizó regla de plantación', 'ReglaPlantacion', $regla->id, $anteriores, $datos);
        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Regla actualizada. Los ciclos ya registrados conservan la configuración con la que fueron evaluados.',
        ]);

        return redirect()->route('reglas-plantacion.index');
    }

    public function cambiarEstado(Request $request, ReglaPlantacion $regla): RedirectResponse
    {
        $request->validate(['activo' => ['required', 'boolean']]);

        $anteriores = ['activo' => $regla->activo];
        $regla->update(['activo' => $request->boolean('activo')]);

        AuditService::registrar('Cambió estado de regla de plantación', 'ReglaPlantacion', $regla->id, $anteriores, ['activo' => $regla->activo]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Estado de la regla actualizado.']);

        return back();
    }

    public function destroy(ReglaPlantacion $regla): RedirectResponse
    {
        if ($regla->aplicaciones()->exists()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'No se puede eliminar: la regla ya fue aplicada a ciclos. Desactívala para conservar el historial.',
            ]);

            return back();
        }

        $anteriores = $regla->only(['tipo', 'nombre', 'severidad', 'parametros', 'activo']);
        $regla->delete();

        AuditService::registrar('Eliminó regla de plantación', 'ReglaPlantacion', $regla->id, $anteriores, null);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Regla eliminada correctamente.']);

        return redirect()->route('reglas-plantacion.index');
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function normalizar(array $datos): array
    {
        $parametros = is_array($datos['parametros'] ?? null) ? $datos['parametros'] : [];
        $limpios = array_filter($parametros, fn (mixed $valor): bool => $valor !== null && $valor !== '');

        $datos['parametros'] = $limpios !== [] ? $limpios : null;
        $datos['activo'] = (bool) ($datos['activo'] ?? false);

        return $datos;
    }
}
