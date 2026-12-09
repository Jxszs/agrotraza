<?php

namespace App\Services;

use App\Models\CicloCultivo;
use App\Models\EstimacionProduccion;
use App\Models\ProduccionReal;
use App\Models\UnidadMedida;
use App\Models\User;
use App\Support\Catalogos;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cálculos de producción centralizados: estimada, real, conversiones entre
 * unidades y comparativas. Ninguna fórmula se replica en los controladores.
 */
class ProduccionService
{
    /**
     * Producción estimada = superficie cultivada × rendimiento esperado/ha.
     * El resultado se expresa en la misma unidad del rendimiento.
     */
    public function calcularEstimada(float $superficieHa, float $rendimiento): float
    {
        return round($superficieHa * $rendimiento, 4);
    }

    public function aBase(float $cantidad, UnidadMedida $unidad): float
    {
        return round($cantidad * (float) $unidad->factor_base, 4);
    }

    /** Sólo se convierten unidades del mismo tipo; nunca kg con L. */
    public function convertir(float $cantidad, UnidadMedida $desde, UnidadMedida $hasta): float
    {
        if ($desde->tipo !== $hasta->tipo) {
            throw ValidationException::withMessages([
                'unidad_id' => 'No se pueden convertir unidades de tipos distintos (por ejemplo, kg con litros).',
            ]);
        }

        if ((float) $hasta->factor_base <= 0) {
            throw ValidationException::withMessages([
                'unidad_id' => 'La unidad de destino no tiene un factor de conversión válido.',
            ]);
        }

        return round($cantidad * (float) $desde->factor_base / (float) $hasta->factor_base, 4);
    }

    public function etiquetaBase(string $tipo): string
    {
        return Catalogos::unidadBase($tipo);
    }

    /**
     * Registra una estimación como snapshot inmutable y auditado.
     *
     * @param  array<string, mixed>  $datos
     */
    public function registrarEstimacion(array $datos, ?User $user = null): EstimacionProduccion
    {
        $ciclo = $this->cicloVisible((int) $datos['ciclo_id'], $user);
        $unidad = $this->unidadActiva((int) $datos['unidad_id']);

        $superficie = round((float) $datos['superficie_ha'], 2);
        $rendimiento = round((float) $datos['rendimiento'], 4);
        $calculada = $this->calcularEstimada($superficie, $rendimiento);
        $factor = (float) $unidad->factor_base;

        $valores = [
            'ciclo_id' => $ciclo->id,
            'unidad_id' => $unidad->id,
            'superficie_ha' => $superficie,
            'rendimiento' => $rendimiento,
            'produccion_estimada' => $calculada,
            'factor_base' => $factor,
            'produccion_base' => $this->aBase($calculada, $unidad),
            'user_id' => ($user ?? Auth::user())?->id,
            'observaciones' => $datos['observaciones'] ?? null,
        ];

        $estimacion = DB::transaction(fn (): EstimacionProduccion => EstimacionProduccion::query()->create($valores));

        AuditService::registrar('Registró estimación de producción', 'Estimacion', $estimacion->id, null, [
            'ciclo_id' => $ciclo->id,
            'superficie_ha' => $superficie,
            'rendimiento' => $rendimiento,
            'produccion_estimada' => $calculada,
            'unidad' => $unidad->simbolo,
        ]);

        return $estimacion;
    }

    /**
     * Registra producción real (cosecha total o parcial) y la normaliza a la
     * unidad base de su tipo para poder compararla sin mezclar unidades.
     *
     * @param  array<string, mixed>  $datos
     */
    public function registrarReal(array $datos, ?User $user = null): ProduccionReal
    {
        $ciclo = $this->cicloVisible((int) $datos['ciclo_id'], $user);
        $unidad = $this->unidadActiva((int) $datos['unidad_id']);
        $cantidad = round((float) $datos['cantidad'], 4);

        $valores = [
            'ciclo_id' => $ciclo->id,
            'unidad_id' => $unidad->id,
            'cantidad' => $cantidad,
            'factor_base' => (float) $unidad->factor_base,
            'cantidad_base' => $this->aBase($cantidad, $unidad),
            'fecha' => $datos['fecha'],
            'user_id' => ($user ?? Auth::user())?->id,
            'observaciones' => $datos['observaciones'] ?? null,
        ];

        $real = DB::transaction(fn (): ProduccionReal => ProduccionReal::query()->create($valores));

        AuditService::registrar('Registró producción real', 'ProduccionReal', $real->id, null, [
            'ciclo_id' => $ciclo->id,
            'cantidad' => $cantidad,
            'unidad' => $unidad->simbolo,
            'fecha' => $datos['fecha'],
        ]);

        return $real;
    }

    /**
     * Corrige un registro real conservando los valores anteriores en auditoría.
     *
     * @param  array<string, mixed>  $datos
     */
    public function actualizarReal(ProduccionReal $real, array $datos, ?User $user = null): ProduccionReal
    {
        $this->cicloVisible((int) $datos['ciclo_id'], $user);
        $unidad = $this->unidadActiva((int) $datos['unidad_id']);
        $cantidad = round((float) $datos['cantidad'], 4);

        $anteriores = AuditService::valoresAnteriores($real, ['ciclo_id', 'unidad_id', 'cantidad', 'fecha', 'observaciones']);

        $cambios = [
            'ciclo_id' => (int) $datos['ciclo_id'],
            'unidad_id' => $unidad->id,
            'cantidad' => $cantidad,
            'factor_base' => (float) $unidad->factor_base,
            'cantidad_base' => $this->aBase($cantidad, $unidad),
            'fecha' => $datos['fecha'],
            'observaciones' => $datos['observaciones'] ?? null,
        ];

        DB::transaction(fn () => $real->update($cambios));

        AuditService::registrar('Actualizó producción real', 'ProduccionReal', $real->id, $anteriores, $cambios);

        return $real;
    }

    public function ultimaEstimacion(int $cicloId): ?EstimacionProduccion
    {
        return EstimacionProduccion::query()
            ->where('ciclo_id', $cicloId)
            ->with('unidad')
            ->latest('id')
            ->first();
    }

    /** @return array<string, mixed> */
    public function comparar(CicloCultivo $ciclo): array
    {
        $ciclo->loadMissing(['cultivo', 'lote.sector.predio']);
        $estimacion = $this->ultimaEstimacion($ciclo->id);
        $reales = $ciclo->produccionesReales()->with('unidad')->orderBy('fecha')->get();

        $tipo = $estimacion?->unidad->tipo ?? $reales->first()?->unidad->tipo ?? 'masa';
        $estimadaBase = $estimacion ? (float) $estimacion->produccion_base : null;
        $realBase = round((float) $reales->sum(fn (ProduccionReal $real): float => (float) $real->cantidad_base), 4);
        $comparable = $estimacion === null
            || $reales->every(fn (ProduccionReal $real): bool => $real->unidad->tipo === $estimacion->unidad->tipo);

        $diferencia = $estimadaBase !== null && $comparable
            ? round($realBase - $estimadaBase, 4)
            : null;
        $porcentaje = $estimadaBase !== null && $estimadaBase > 0 && $comparable
            ? round(($diferencia / $estimadaBase) * 100, 2)
            : null;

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
            'estimacion' => $estimacion,
            'estimada_base' => $estimadaBase,
            'real_base' => $realBase,
            'diferencia' => $diferencia,
            'porcentaje' => $porcentaje,
            'unidad_base' => $this->etiquetaBase($tipo),
            'tipo' => $tipo,
            'comparable' => $comparable,
            'estimaciones_count' => EstimacionProduccion::query()->where('ciclo_id', $ciclo->id)->count(),
            'reales' => $reales,
        ];
    }

    /**
     * Estadísticas agregadas por cultivo, lote, predio o ciclo. Los valores se
     * agrupan también por tipo de unidad para no mezclar kg con litros.
     *
     * @param  array<string, mixed>  $filtros
     * @return array<int, array<string, mixed>>
     */
    public function estadisticas(array $filtros = [], ?User $user = null): array
    {
        $dimensionSolicitada = (string) ($filtros['dimension'] ?? 'cultivo');
        $dimension = in_array($dimensionSolicitada, ['cultivo', 'lote', 'predio', 'ciclo'], true)
            ? $dimensionSolicitada
            : 'cultivo';

        $ciclos = CicloCultivo::visiblesPara($user)
            ->with(['cultivo:id,nombre', 'lote:id,nombre,sector_id', 'lote.sector:id,predio_id', 'lote.sector.predio:id,nombre'])
            ->when(! empty($filtros['cultivo_id']), fn (Builder $q) => $q->where('cultivo_id', (int) $filtros['cultivo_id']))
            ->when(! empty($filtros['lote_id']), fn (Builder $q) => $q->where('lote_id', (int) $filtros['lote_id']))
            ->when(! empty($filtros['predio_id']), fn (Builder $q) => $q->whereHas('lote.sector', fn (Builder $q2) => $q2->where('predio_id', (int) $filtros['predio_id'])))
            ->when(! empty($filtros['fecha_desde']), fn (Builder $q) => $q->whereDate('fecha_inicio', '>=', $filtros['fecha_desde']))
            ->when(! empty($filtros['fecha_hasta']), fn (Builder $q) => $q->whereDate('fecha_inicio', '<=', $filtros['fecha_hasta']))
            ->get();

        $ids = $ciclos->pluck('id')->all();

        if ($ids === []) {
            return [];
        }

        $idsUltimas = EstimacionProduccion::query()
            ->whereIn('ciclo_id', $ids)
            ->selectRaw('MAX(id) as id')
            ->groupBy('ciclo_id')
            ->pluck('id')
            ->all();

        $ultimas = EstimacionProduccion::query()
            ->whereIn('id', $idsUltimas)
            ->with('unidad')
            ->get()
            ->keyBy('ciclo_id');

        $reales = ProduccionReal::query()
            ->whereIn('ciclo_id', $ids)
            ->with('unidad')
            ->get()
            ->groupBy('ciclo_id');

        $grupos = $this->gruposVacios();

        foreach ($ciclos as $ciclo) {
            $etiqueta = $this->etiquetaDimension($ciclo, $dimension);
            $valores = $this->valoresVacios();

            $estimacion = $ultimas->get($ciclo->id);

            if ($estimacion !== null) {
                $tipo = $estimacion->unidad->tipo;
                if (! isset($valores[$tipo])) {
                    $valores[$tipo] = ['estimada' => 0.0, 'real' => 0.0, 'clave' => "{$etiqueta}|{$tipo}"];
                }
                $valores[$tipo]['estimada'] += (float) $estimacion->produccion_base;
            }

            foreach ($reales->get($ciclo->id, collect()) as $real) {
                $tipo = $real->unidad->tipo;
                if (! isset($valores[$tipo])) {
                    $valores[$tipo] = ['estimada' => 0.0, 'real' => 0.0, 'clave' => "{$etiqueta}|{$tipo}"];
                }
                $valores[$tipo]['real'] += (float) $real->cantidad_base;
            }

            foreach ($valores as $tipo => $valor) {
                $clave = $valor['clave'];

                if (! isset($grupos[$clave])) {
                    $grupos[$clave] = [
                        'dimension' => $dimension,
                        'etiqueta' => $etiqueta,
                        'tipo' => $tipo,
                        'unidad_base' => $this->etiquetaBase($tipo),
                        'estimada_base' => 0.0,
                        'real_base' => 0.0,
                        'ciclos' => 0,
                    ];
                }

                $grupos[$clave]['estimada_base'] += $valor['estimada'];
                $grupos[$clave]['real_base'] += $valor['real'];
                $grupos[$clave]['ciclos']++;
            }
        }

        return collect($grupos)
            ->map(function (array $grupo): array {
                $grupo['estimada_base'] = round($grupo['estimada_base'], 4);
                $grupo['real_base'] = round($grupo['real_base'], 4);
                $grupo['diferencia'] = round($grupo['real_base'] - $grupo['estimada_base'], 4);
                $grupo['porcentaje'] = $grupo['estimada_base'] > 0
                    ? round(($grupo['diferencia'] / $grupo['estimada_base']) * 100, 2)
                    : null;

                return $grupo;
            })
            ->sortBy('etiqueta')
            ->values()
            ->all();
    }

    /** @return array<string, array{estimada: float, real: float, clave: string}> */
    private function valoresVacios(): array
    {
        return [];
    }

    /**
     * @return array<string, array{
     *     dimension: string,
     *     etiqueta: string,
     *     tipo: string,
     *     unidad_base: string,
     *     estimada_base: float,
     *     real_base: float,
     *     ciclos: int
     * }>
     */
    private function gruposVacios(): array
    {
        return [];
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

    private function etiquetaDimension(CicloCultivo $ciclo, string $dimension): string
    {
        return match ($dimension) {
            'ciclo' => sprintf('%s · %s', $ciclo->cultivo->nombre, $ciclo->fecha_inicio->format('d/m/Y')),
            'lote' => $ciclo->lote->nombre,
            'predio' => $ciclo->lote->sector->predio->nombre,
            default => $ciclo->cultivo->nombre,
        };
    }
}
