<?php

namespace App\Services;

use App\Models\AreaCultivo;
use App\Models\CicloCultivo;
use App\Models\Cultivo;
use App\Models\Lote;
use App\Support\Catalogos;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Reglas de negocio compartidas para los ciclos de cultivo.
 *
 * La superficie de un lote nunca se modifica automáticamente: este servicio
 * calcula la superficie comprometida por los ciclos activos que se traslapan
 * en el tiempo, de modo que dos cultivos simultáneos no contabilicen dos veces
 * el mismo área.
 */
class CicloCultivoService
{
    /** Fecha de cierre artificial para los ciclos aún abiertos. */
    private const FIN_ABIERTO = '9999-12-31';

    /** @var list<string> */
    private array $advertencias = [];

    public function __construct(private readonly ReglasPlantacionService $reglas) {}

    /**
     * Inicia un ciclo validando las reglas de negocio y auditando la operación.
     *
     * @param  array<string, mixed>  $datos
     */
    public function crear(array $datos): CicloCultivo
    {
        $this->advertencias = [];
        $this->validar($datos);

        $evaluacion = $this->reglas->validar($datos);

        $ciclo = DB::transaction(function () use ($datos, $evaluacion): CicloCultivo {
            $ciclo = CicloCultivo::query()->create($datos);
            $this->reglas->registrar($ciclo, $evaluacion['resultados']);

            return $ciclo;
        });

        $this->advertencias = $evaluacion['advertencias'];

        AuditService::registrar('Inició ciclo de cultivo', 'Ciclo', $ciclo->id, null, $datos);

        return $ciclo;
    }

    /**
     * Actualiza un ciclo conservando la auditoría de los valores previos.
     *
     * @param  array<string, mixed>  $datos
     */
    public function actualizar(CicloCultivo $ciclo, array $datos): CicloCultivo
    {
        $this->advertencias = [];
        $this->validar($datos, $ciclo);

        $evaluacion = $this->reglas->validar($datos);
        $anteriores = AuditService::valoresAnteriores($ciclo, array_keys($datos));

        DB::transaction(function () use ($ciclo, $datos, $evaluacion): void {
            $ciclo->update($datos);
            $this->reglas->registrar($ciclo, $evaluacion['resultados']);
        });

        $this->advertencias = $evaluacion['advertencias'];

        AuditService::registrar('Actualizó ciclo de cultivo', 'Ciclo', $ciclo->id, $anteriores, $datos);

        return $ciclo;
    }

    /** @return list<string> */
    public function advertencias(): array
    {
        return $this->advertencias;
    }

    /**
     * Cierra un ciclo y libera la superficie que tenía comprometida.
     */
    public function finalizar(CicloCultivo $ciclo): void
    {
        if (! in_array($ciclo->estado, Catalogos::CICLOS_ACTIVOS, true)) {
            throw ValidationException::withMessages([
                'estado' => 'El ciclo ya está cerrado; no se puede finalizar nuevamente.',
            ]);
        }

        $anteriores = [
            'estado' => $ciclo->estado,
            'fecha_finalizacion' => $ciclo->fecha_finalizacion?->format('Y-m-d'),
        ];

        DB::transaction(fn () => $ciclo->update([
            'estado' => 'finalizado',
            'fecha_finalizacion' => now()->toDateString(),
        ]));

        AuditService::registrar('Finalizó ciclo de cultivo', 'Ciclo', $ciclo->id, $anteriores, [
            'estado' => $ciclo->estado,
            'fecha_finalizacion' => $ciclo->fecha_finalizacion?->format('Y-m-d'),
        ]);
    }

    /**
     * Elimina un ciclo sin actividades asociadas.
     */
    public function eliminar(CicloCultivo $ciclo): void
    {
        if ($ciclo->actividades()->exists()) {
            throw ValidationException::withMessages([
                'ciclo' => 'No se puede eliminar: el ciclo tiene actividades asociadas. El historial se conserva.',
            ]);
        }

        if ($ciclo->reglasAplicadas()->exists()) {
            throw ValidationException::withMessages([
                'ciclo' => 'No se puede eliminar: el ciclo tiene reglas de plantación aplicadas registradas. El historial se conserva.',
            ]);
        }

        $anteriores = $ciclo->only([
            'cultivo_id', 'lote_id', 'area_cultivo_id', 'fecha_inicio',
            'fecha_finalizacion', 'superficie', 'estado',
        ]);

        DB::transaction(fn () => $ciclo->delete());

        AuditService::registrar('Eliminó ciclo de cultivo', 'Ciclo', $ciclo->id, $anteriores, null);
    }

    /**
     * Valida consistencia de fechas, área y superficie antes de persistir.
     *
     * @param  array<string, mixed>  $datos
     */
    public function validar(array $datos, ?CicloCultivo $ciclo = null): void
    {
        $loteId = (int) ($datos['lote_id'] ?? 0);
        $cultivoId = (int) ($datos['cultivo_id'] ?? 0);
        $areaId = isset($datos['area_cultivo_id']) && $datos['area_cultivo_id'] !== ''
            ? (int) $datos['area_cultivo_id']
            : null;
        $superficie = round((float) ($datos['superficie'] ?? 0), 2);
        $inicio = CarbonImmutable::parse((string) ($datos['fecha_inicio'] ?? now()->toDateString()));
        $fin = ! empty($datos['fecha_finalizacion'])
            ? CarbonImmutable::parse((string) $datos['fecha_finalizacion'])
            : null;

        if ($superficie <= 0) {
            throw ValidationException::withMessages([
                'superficie' => 'La superficie utilizada debe ser mayor que cero.',
            ]);
        }

        if ($fin !== null && $fin->lessThan($inicio)) {
            throw ValidationException::withMessages([
                'fecha_finalizacion' => 'La fecha de finalización no puede ser anterior a la fecha de inicio.',
            ]);
        }

        if (! empty($datos['fecha_plantacion'])
            && CarbonImmutable::parse((string) $datos['fecha_plantacion'])->lessThan($inicio)) {
            throw ValidationException::withMessages([
                'fecha_plantacion' => 'La fecha de plantación no puede ser anterior a la fecha de inicio.',
            ]);
        }

        if (! empty($datos['fecha_estimada_cosecha'])
            && ! empty($datos['fecha_plantacion'])
            && CarbonImmutable::parse((string) $datos['fecha_estimada_cosecha'])
                ->lessThan(CarbonImmutable::parse((string) $datos['fecha_plantacion']))) {
            throw ValidationException::withMessages([
                'fecha_estimada_cosecha' => 'La cosecha estimada no puede ser anterior a la plantación.',
            ]);
        }

        $cultivo = Cultivo::query()->find($cultivoId);

        if (! $cultivo || ($cultivo->estado !== 'activo' && (! $ciclo || $ciclo->cultivo_id !== $cultivoId))) {
            throw ValidationException::withMessages([
                'cultivo_id' => 'El cultivo seleccionado no está disponible para iniciar ciclos.',
            ]);
        }

        if ($areaId !== null) {
            $area = AreaCultivo::query()->find($areaId);

            if (! $area || $area->lote_id !== $loteId) {
                throw ValidationException::withMessages([
                    'area_cultivo_id' => 'El área de cultivo debe pertenecer al lote seleccionado.',
                ]);
            }
        }

        $disponible = $this->superficieDisponible(
            $loteId,
            $areaId,
            $ciclo?->id,
            $inicio,
            $fin,
        );

        if ($disponible !== null && $superficie > $disponible + 0.01) {
            throw ValidationException::withMessages([
                'superficie' => sprintf(
                    'La superficie disponible en el período seleccionado es de %s ha. No se puede duplicar el área comprometida por otros ciclos activos.',
                    number_format($disponible, 2, ',', '.'),
                ),
            ]);
        }
    }

    /**
     * Superficie libre en un lote (y, si aplica, en un área) durante un período.
     * Devuelve null cuando no existe superficie de referencia configurada.
     */
    public function superficieDisponible(
        int $loteId,
        ?int $areaId = null,
        ?int $excluirCicloId = null,
        ?CarbonImmutable $inicio = null,
        ?CarbonImmutable $fin = null,
    ): ?float {
        $lote = Lote::query()->find($loteId);

        if (! $lote) {
            return null;
        }

        $area = $areaId !== null ? AreaCultivo::query()->find($areaId) : null;
        $desde = ($inicio ?? CarbonImmutable::now())->toDateString();
        $hasta = ($fin ?? CarbonImmutable::parse(self::FIN_ABIERTO))->toDateString();

        $comprometidaEnLote = $this->consultaSolapada($loteId, null, $excluirCicloId, $desde, $hasta)->sum('superficie');
        $limites = [];

        if ($lote->superficie !== null) {
            $limites[] = (float) $lote->superficie - (float) $comprometidaEnLote;
        }

        if ($area !== null && $area->superficie !== null) {
            $comprometidaEnArea = $this->consultaSolapada($loteId, $area->id, $excluirCicloId, $desde, $hasta)->sum('superficie');
            $limites[] = (float) $area->superficie - (float) $comprometidaEnArea;
        }

        if ($limites === []) {
            return null;
        }

        return round((float) min($limites), 2);
    }

    /**
     * @return Builder<CicloCultivo>
     */
    private function consultaSolapada(
        int $loteId,
        ?int $areaId,
        ?int $excluirCicloId,
        string $desde,
        string $hasta,
    ): Builder {
        return CicloCultivo::query()
            ->where('lote_id', $loteId)
            ->whereIn('estado', Catalogos::CICLOS_ACTIVOS)
            ->where('fecha_inicio', '<=', $hasta)
            ->where(function (Builder $query) use ($desde): void {
                $query->whereNull('fecha_finalizacion')
                    ->orWhere('fecha_finalizacion', '>=', $desde);
            })
            ->when($excluirCicloId !== null, fn (Builder $query) => $query->where('id', '!=', $excluirCicloId))
            ->when($areaId !== null, fn (Builder $query) => $query->where('area_cultivo_id', $areaId));
    }
}
