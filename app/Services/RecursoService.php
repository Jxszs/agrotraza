<?php

namespace App\Services;

use App\Models\CicloCultivo;
use App\Models\EstimacionRecurso;
use App\Models\Recurso;
use App\Models\UnidadMedida;
use App\Models\User;
use App\Models\UsoRecurso;
use App\Support\Catalogos;
use App\Support\Presenters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cálculos y reglas de recursos centralizados. La estimación y el uso real se
 * almacenan por separado; las dosis son datos introducidos por el usuario y
 * nunca se presentan como recomendaciones agronómicas certificadas.
 */
class RecursoService
{
    public function __construct(private readonly ProduccionService $produccion) {}

    /** Cantidad estimada = superficie cultivada × dosis por hectárea. */
    public function calcularEstimada(float $superficieHa, float $dosis): float
    {
        return round($superficieHa * $dosis, 4);
    }

    public function aBase(float $cantidad, UnidadMedida $unidad): float
    {
        return $this->produccion->aBase($cantidad, $unidad);
    }

    public function convertir(float $cantidad, UnidadMedida $desde, UnidadMedida $hasta): float
    {
        return $this->produccion->convertir($cantidad, $desde, $hasta);
    }

    public function etiquetaBase(string $tipo): string
    {
        return $this->produccion->etiquetaBase($tipo);
    }

    /**
     * Guarda la estimación como snapshot inmutable y auditado.
     *
     * @param  array<string, mixed>  $datos
     */
    public function registrarEstimacion(array $datos, ?User $user = null): EstimacionRecurso
    {
        $ciclo = $this->cicloVisible((int) $datos['ciclo_id'], $user);
        $recurso = $this->recursoActivo((int) $datos['recurso_id']);
        $unidad = $this->unidadActiva((int) $datos['unidad_id']);
        $this->asegurarMismoTipo($recurso, $unidad);

        $superficie = round((float) $datos['superficie_ha'], 2);
        $dosis = round((float) $datos['dosis'], 4);
        $cantidad = $this->calcularEstimada($superficie, $dosis);
        $factor = (float) $unidad->factor_base;

        $valores = [
            'ciclo_id' => $ciclo->id,
            'recurso_id' => $recurso->id,
            'unidad_id' => $unidad->id,
            'superficie_ha' => $superficie,
            'dosis' => $dosis,
            'cantidad_estimada' => $cantidad,
            'factor_base' => $factor,
            'cantidad_base' => $this->aBase($cantidad, $unidad),
            'user_id' => ($user ?? Auth::user())?->id,
            'observaciones' => $datos['observaciones'] ?? null,
        ];

        $estimacion = DB::transaction(fn (): EstimacionRecurso => EstimacionRecurso::query()->create($valores));

        AuditService::registrar('Registró estimación de recurso', 'EstimacionRecurso', $estimacion->id, null, [
            'ciclo_id' => $ciclo->id,
            'recurso_id' => $recurso->id,
            'superficie_ha' => $superficie,
            'dosis' => $dosis,
            'cantidad_estimada' => $cantidad,
            'unidad' => $unidad->simbolo,
        ]);

        return $estimacion;
    }

    /**
     * Registra consumo real. Se permiten varias aplicaciones o usos parciales.
     *
     * @param  array<string, mixed>  $datos
     */
    public function registrarUso(array $datos, ?User $user = null): UsoRecurso
    {
        $ciclo = $this->cicloVisible((int) $datos['ciclo_id'], $user);
        $recurso = $this->recursoActivo((int) $datos['recurso_id']);
        $unidad = $this->unidadActiva((int) $datos['unidad_id']);
        $this->asegurarMismoTipo($recurso, $unidad);

        $cantidad = round((float) $datos['cantidad'], 4);

        $valores = [
            'ciclo_id' => $ciclo->id,
            'recurso_id' => $recurso->id,
            'unidad_id' => $unidad->id,
            'cantidad' => $cantidad,
            'factor_base' => (float) $unidad->factor_base,
            'cantidad_base' => $this->aBase($cantidad, $unidad),
            'fecha' => $datos['fecha'],
            'user_id' => ($user ?? Auth::user())?->id,
            'observaciones' => $datos['observaciones'] ?? null,
        ];

        $uso = DB::transaction(fn (): UsoRecurso => UsoRecurso::query()->create($valores));

        AuditService::registrar('Registró uso de recurso', 'UsoRecurso', $uso->id, null, [
            'ciclo_id' => $ciclo->id,
            'recurso_id' => $recurso->id,
            'cantidad' => $cantidad,
            'unidad' => $unidad->simbolo,
            'fecha' => $datos['fecha'],
        ]);

        return $uso;
    }

    /**
     * Corrige un consumo real conservando los valores anteriores en auditoría.
     *
     * @param  array<string, mixed>  $datos
     */
    public function actualizarUso(UsoRecurso $uso, array $datos, ?User $user = null): UsoRecurso
    {
        $this->cicloVisible((int) $datos['ciclo_id'], $user);
        $recurso = $this->recursoActivo((int) $datos['recurso_id']);
        $unidad = $this->unidadActiva((int) $datos['unidad_id']);
        $this->asegurarMismoTipo($recurso, $unidad);

        $cantidad = round((float) $datos['cantidad'], 4);
        $anteriores = AuditService::valoresAnteriores($uso, [
            'ciclo_id', 'recurso_id', 'unidad_id', 'cantidad', 'fecha', 'observaciones',
        ]);

        $cambios = [
            'ciclo_id' => (int) $datos['ciclo_id'],
            'recurso_id' => $recurso->id,
            'unidad_id' => $unidad->id,
            'cantidad' => $cantidad,
            'factor_base' => (float) $unidad->factor_base,
            'cantidad_base' => $this->aBase($cantidad, $unidad),
            'fecha' => $datos['fecha'],
            'observaciones' => $datos['observaciones'] ?? null,
        ];

        DB::transaction(fn () => $uso->update($cambios));

        AuditService::registrar('Actualizó uso de recurso', 'UsoRecurso', $uso->id, $anteriores, $cambios);

        return $uso;
    }

    public function ultimaEstimacion(int $cicloId, int $recursoId): ?EstimacionRecurso
    {
        return EstimacionRecurso::query()
            ->where('ciclo_id', $cicloId)
            ->where('recurso_id', $recursoId)
            ->with(['recurso', 'unidad'])
            ->latest('id')
            ->first();
    }

    /**
     * Comparación estimado vs. usado por recurso dentro de un ciclo.
     *
     * @return array<string, mixed>
     */
    public function comparar(CicloCultivo $ciclo): array
    {
        $ciclo->loadMissing(['cultivo', 'lote.sector.predio']);

        $todasEstimaciones = EstimacionRecurso::query()
            ->where('ciclo_id', $ciclo->id)
            ->with(['recurso', 'unidad', 'usuario'])
            ->orderBy('id')
            ->get();

        $estimaciones = $todasEstimaciones
            ->groupBy('recurso_id')
            ->map(fn ($grupo): ?EstimacionRecurso => $grupo->last());

        $todosUsos = UsoRecurso::query()
            ->where('ciclo_id', $ciclo->id)
            ->with(['recurso', 'unidad', 'usuario'])
            ->orderBy('fecha')
            ->get();

        $usos = $todosUsos->groupBy('recurso_id');

        $recursoIds = $estimaciones->keys()->merge($usos->keys())->unique()->values();

        $filas = $recursoIds
            ->map(function (int $recursoId) use ($estimaciones, $usos, $todasEstimaciones): ?array {
                $estimacion = $estimaciones->get($recursoId);
                $usosRecurso = $usos->get($recursoId, collect());
                $primerUso = $usosRecurso->first();

                $recurso = null;
                if ($estimacion !== null) {
                    $recurso = $estimacion->recurso;
                } elseif ($primerUso !== null) {
                    $recurso = $primerUso->recurso;
                }

                if ($recurso === null) {
                    return null;
                }

                $tipo = $recurso->unidad->tipo;
                $tipoEstimacion = $estimacion !== null ? $estimacion->unidad->tipo : null;
                $estimadaBase = $estimacion !== null ? (float) $estimacion->cantidad_base : null;
                $usadaBase = round((float) $usosRecurso->sum(fn (UsoRecurso $uso): float => (float) $uso->cantidad_base), 4);
                $comparable = $tipoEstimacion === null
                    || $usosRecurso->every(fn (UsoRecurso $uso): bool => $uso->unidad->tipo === $tipoEstimacion);
                $diferencia = $estimadaBase !== null && $comparable
                    ? round($usadaBase - $estimadaBase, 4)
                    : null;
                $porcentaje = $estimadaBase !== null && $estimadaBase > 0 && $comparable
                    ? round(($diferencia / $estimadaBase) * 100, 2)
                    : null;

                return [
                    'recurso_id' => $recursoId,
                    'recurso_nombre' => $recurso->nombre,
                    'recurso_tipo' => Catalogos::etiqueta(Catalogos::TIPOS_RECURSO, $recurso->tipo),
                    'tipo' => $tipo,
                    'unidad_base' => $this->etiquetaBase($tipo),
                    'estimada_base' => $estimadaBase,
                    'usada_base' => $usadaBase,
                    'diferencia' => $diferencia,
                    'porcentaje' => $porcentaje,
                    'comparable' => $comparable,
                    'estimaciones_count' => $todasEstimaciones->where('recurso_id', $recursoId)->count(),
                    'usos_count' => $usosRecurso->count(),
                    'ultima_estimacion' => $estimacion !== null
                        ? Presenters::estimacionRecurso($estimacion)
                        : null,
                ];
            })
            ->filter(fn (?array $fila): bool => $fila !== null)
            ->sortBy('recurso_nombre')
            ->values()
            ->all();

        return [
            'ciclo_id' => $ciclo->id,
            'ciclo_etiqueta' => sprintf(
                '%s · %s / %s / %s · %s',
                $ciclo->cultivo->nombre,
                $ciclo->lote->sector->predio->nombre,
                $ciclo->lote->sector->nombre,
                $ciclo->lote->nombre,
                $ciclo->fecha_inicio->format('d/m/Y'),
            ),
            'filas' => $filas,
            'estimaciones' => $todasEstimaciones->map(
                fn (EstimacionRecurso $estimacion): array => Presenters::estimacionRecurso($estimacion),
            )->all(),
            'usos' => $todosUsos->map(
                fn (UsoRecurso $uso): array => Presenters::usoRecurso($uso),
            )->all(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function resumenCiclos(?User $user = null): array
    {
        $ciclos = CicloCultivo::visiblesPara($user)
            ->where(fn (Builder $query) => $query
                ->whereHas('estimacionesRecurso')
                ->orWhereHas('usosRecurso'))
            ->with(['cultivo', 'lote.sector.predio'])
            ->orderByDesc('fecha_inicio')
            ->get();

        return $ciclos
            ->map(fn (CicloCultivo $ciclo): array => [
                'ciclo' => Presenters::ciclo($ciclo),
                'recursos' => count($this->comparar($ciclo)['filas']),
                'estimaciones' => $ciclo->estimacionesRecurso()->count(),
                'usos' => $ciclo->usosRecurso()->count(),
            ])
            ->all();
    }

    private function cicloVisible(int $cicloId, ?User $user): CicloCultivo
    {
        $ciclo = CicloCultivo::visiblesPara($user)->find($cicloId);

        if ($ciclo === null) {
            throw ValidationException::withMessages([
                'ciclo_id' => 'El ciclo seleccionado no está disponible para tu usuario.',
            ]);
        }

        return $ciclo;
    }

    private function recursoActivo(int $recursoId): Recurso
    {
        $recurso = Recurso::query()->find($recursoId);

        if ($recurso === null || ! $recurso->activo || ! array_key_exists($recurso->tipo, Catalogos::TIPOS_RECURSO)) {
            throw ValidationException::withMessages([
                'recurso_id' => 'El recurso seleccionado no está disponible.',
            ]);
        }

        return $recurso;
    }

    private function unidadActiva(int $unidadId): UnidadMedida
    {
        $unidad = UnidadMedida::query()->find($unidadId);

        if ($unidad === null || ! $unidad->activo || ! array_key_exists($unidad->tipo, Catalogos::TIPOS_UNIDAD)) {
            throw ValidationException::withMessages([
                'unidad_id' => 'La unidad seleccionada no está disponible.',
            ]);
        }

        if ((float) $unidad->factor_base <= 0) {
            throw ValidationException::withMessages([
                'unidad_id' => 'La unidad seleccionada no tiene un factor de conversión válido.',
            ]);
        }

        return $unidad;
    }

    private function asegurarMismoTipo(Recurso $recurso, UnidadMedida $unidad): void
    {
        $tipoRecurso = $recurso->unidad->tipo;

        if ($tipoRecurso !== $unidad->tipo) {
            throw ValidationException::withMessages([
                'unidad_id' => 'La unidad debe ser del mismo tipo que la unidad configurada del recurso; no se mezclan kg con litros.',
            ]);
        }
    }
}
