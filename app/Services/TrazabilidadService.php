<?php

namespace App\Services;

use App\Models\Actividad;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Consulta única de trazabilidad y operaciones de corrección auditada.
 * Historial, reporte pantalla, CSV e imprimir usan la misma consulta para
 * que los filtros y el orden sean idénticos en los cuatro lugares.
 */
final class TrazabilidadService
{
    /** @return list<string> */
    public const FILTROS = [
        'predio_id',
        'lote_id',
        'ciclo_id',
        'tipo',
        'estado',
        'fecha_desde',
        'fecha_hasta',
        'registrado_por_id',
        'operario_id',
    ];

    /** @return Builder<Actividad> */
    public static function consultar(Request $request, string $orden = 'desc'): Builder
    {
        return Actividad::visiblesPara()
            ->with([
                'lote.sector.predio:id,nombre',
                'ciclo.cultivo:id,nombre,variedad',
                'responsable:id,name',
                'registradoPor:id,name',
                'ejecutor:id,nombre,documento',
                'unidad:id,nombre,simbolo',
                'evaluadoPor:id,name',
            ])
            ->when($request->filled('predio_id'), fn (Builder $q) => $q->whereHas(
                'lote.sector.predio',
                fn (Builder $inner) => $inner->whereKey($request->integer('predio_id')),
            ))
            ->when($request->filled('lote_id'), fn (Builder $q) => $q->where('lote_id', $request->integer('lote_id')))
            ->when($request->filled('ciclo_id'), fn (Builder $q) => $q->where('ciclo_id', $request->integer('ciclo_id')))
            ->when($request->filled('tipo'), fn (Builder $q) => $q->where('tipo', $request->string('tipo')->toString()))
            ->when($request->filled('estado'), fn (Builder $q) => $q->where('estado', $request->string('estado')->toString()))
            ->when($request->filled('fecha_desde'), fn (Builder $q) => $q->whereDate('fecha', '>=', $request->string('fecha_desde')->toString()))
            ->when($request->filled('fecha_hasta'), fn (Builder $q) => $q->whereDate('fecha', '<=', $request->string('fecha_hasta')->toString()))
            ->when($request->filled('registrado_por_id'), fn (Builder $q) => $q->where('user_id', $request->integer('registrado_por_id')))
            ->when($request->filled('operario_id'), fn (Builder $q) => $q->where('operario_id', $request->integer('operario_id')))
            ->when($orden === 'asc', fn (Builder $q) => $q->orderBy('fecha')->orderBy('id'), fn (Builder $q) => $q->orderByDesc('fecha')->orderByDesc('id'));
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public static function registrar(array $datos): Actividad
    {
        $datos['user_id'] = auth()->id();
        $datos['operario'] = OperarioService::etiqueta($datos);

        $actividad = DB::transaction(function () use ($datos): Actividad {
            $actividad = Actividad::query()->create($datos);
            AuditService::registrar(
                'Registró actividad',
                'Actividad',
                $actividad->id,
                null,
                $datos,
                ['actividad_id' => $actividad->id, 'lote_id' => $actividad->lote_id],
            );

            return $actividad;
        });

        return $actividad->load([
            'lote.sector.predio',
            'ciclo.cultivo',
            'responsable',
            'registradoPor',
            'ejecutor',
            'unidad',
        ]);
    }

    /**
     * Corrige una actividad conservando al registrador original. La fila de
     * auditoría se escribe dentro de la misma transacción: si falla, no queda
     * media corrección.
     *
     * @param  array<string, mixed>  $datos
     */
    public static function corregir(Actividad $actividad, array $datos, string $motivo): Actividad
    {
        unset($datos['user_id'], $datos['lote_id'], $datos['ciclo_id']);
        $datos['operario'] = OperarioService::etiqueta($datos + ['operario' => $actividad->operario]);
        $datos['evaluado_por_id'] = auth()->id();

        $campos = array_keys($datos);
        $campos[] = 'operario_id';
        $anteriores = AuditService::valoresAnteriores($actividad, $campos);

        DB::transaction(function () use ($actividad, $datos, $anteriores, $motivo): void {
            $actividad->update($datos);
            AuditService::registrarCorreccion($actividad, $anteriores, $datos, $motivo);
        });

        return $actividad->refresh()->load([
            'lote.sector.predio',
            'ciclo.cultivo',
            'responsable',
            'registradoPor',
            'ejecutor',
            'evaluadoPor',
            'unidad',
        ]);
    }
}
