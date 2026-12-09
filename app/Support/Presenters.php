<?php

namespace App\Support;

use App\Models\Actividad;
use App\Models\AreaCultivo;
use App\Models\Auditoria;
use App\Models\CicloCultivo;
use App\Models\Cultivo;
use App\Models\EstimacionProduccion;
use App\Models\EstimacionRecurso;
use App\Models\Lote;
use App\Models\MapaLote;
use App\Models\Operario;
use App\Models\OperarioPredio;
use App\Models\Predio;
use App\Models\ProduccionReal;
use App\Models\Recurso;
use App\Models\ReglaPlantacion;
use App\Models\ReglaPlantacionAplicada;
use App\Models\Respaldo;
use App\Models\Sector;
use App\Models\UnidadMedida;
use App\Models\UsoRecurso;
use App\Models\VersionMapaLote;
use Illuminate\Support\Facades\Storage;

/**
 * Convierte modelos en arreglos livianos para las páginas Inertia.
 */
final class Presenters
{
    /** @return array<string, mixed> */
    public static function predio(Predio $predio): array
    {
        return [
            'id' => $predio->id,
            'nombre' => $predio->nombre,
            'propietario' => $predio->propietario,
            'ubicacion' => $predio->ubicacion,
            'superficie' => $predio->superficie !== null ? (float) $predio->superficie : null,
            'user_id' => $predio->user_id,
            'propietario_usuario' => $predio->propietarioUsuario?->name,
            'activo' => (bool) $predio->activo,
            'sectores_count' => $predio->sectores_count ?? $predio->sectores()->count(),
            'lotes_count' => $predio->lotes()->count(),
        ];
    }

    /** @return array<string, mixed> */
    public static function sector(Sector $sector): array
    {
        return [
            'id' => $sector->id,
            'predio_id' => $sector->predio_id,
            'predio_nombre' => $sector->predio->nombre,
            'nombre' => $sector->nombre,
            'descripcion' => $sector->descripcion,
            'superficie' => $sector->superficie !== null ? (float) $sector->superficie : null,
            'lotes_count' => $sector->lotes_count ?? $sector->lotes()->count(),
        ];
    }

    /** @return array<string, mixed> */
    public static function lote(Lote $lote): array
    {
        $sector = $lote->sector;
        $predio = $sector->predio;

        return [
            'id' => $lote->id,
            'sector_id' => $lote->sector_id,
            'sector_nombre' => $sector->nombre,
            'predio_id' => $predio->id,
            'predio_nombre' => $predio->nombre,
            'ruta' => "{$predio->nombre} / {$sector->nombre} / {$lote->nombre}",
            'nombre' => $lote->nombre,
            'superficie' => $lote->superficie !== null ? (float) $lote->superficie : null,
            'estado' => $lote->estado,
            'estado_label' => Catalogos::etiqueta(Catalogos::ESTADOS_LOTE, $lote->estado),
            'actividades_count' => $lote->actividades_count ?? $lote->actividades()->count(),
        ];
    }

    /** @return array<string, mixed> */
    public static function mapaLote(MapaLote $mapa): array
    {
        return [
            'id' => $mapa->id,
            'lote_id' => $mapa->lote_id,
            'nombre' => $mapa->nombre,
            'descripcion' => $mapa->descripcion,
            'geojson' => $mapa->geojson,
            'geojson_crudo' => $mapa->geojson_crudo,
            'activo' => (bool) $mapa->activo,
            'actualizado' => $mapa->updated_at->format('d/m/Y H:i'),
        ];
    }

    /** @return array<string, mixed> */
    public static function versionMapaLote(VersionMapaLote $version): array
    {
        $features = is_array($version->geojson['features'] ?? null) ? count($version->geojson['features']) : 0;

        return [
            'id' => $version->id,
            'numero_version' => $version->numero_version,
            'motivo' => $version->motivo,
            'geometrias' => $features,
            'usuario' => $version->usuario->name ?? 'Sistema',
            'fecha' => $version->created_at->format('d/m/Y H:i'),
        ];
    }

    /** @return array<string, mixed> */
    public static function actividad(Actividad $actividad): array
    {
        $lote = $actividad->lote;
        $sector = $lote->sector;
        $predio = $sector->predio;

        return [
            'id' => $actividad->id,
            'lote_id' => $actividad->lote_id,
            'ciclo_id' => $actividad->ciclo_id,
            'ciclo_nombre' => $actividad->ciclo
                ? self::ciclo($actividad->ciclo)['etiqueta']
                : null,
            'lote_nombre' => $lote->nombre,
            'ruta_lote' => "{$predio->nombre} / {$sector->nombre} / {$lote->nombre}",
            'predio_id' => $predio->id,
            'responsable_id' => $actividad->responsable_id,
            'responsable' => $actividad->responsable->name ?? 'Sin asignar',
            'registrado_por' => $actividad->registradoPor->name ?? 'Sistema',
            'registrado_por_id' => $actividad->user_id,
            'user_id' => $actividad->user_id,
            'tipo' => $actividad->tipo,
            'tipo_label' => Catalogos::etiqueta(Catalogos::TIPOS_ACTIVIDAD, $actividad->tipo),
            'fecha' => $actividad->fecha->format('Y-m-d'),
            'fecha_formato' => $actividad->fecha->format('d/m/Y'),
            'hora' => $actividad->hora,
            'operario' => $actividad->operario,
            'operario_id' => $actividad->operario_id,
            'ejecutor' => $actividad->ejecutor?->etiqueta(),
            'cantidad' => $actividad->cantidad !== null ? (float) $actividad->cantidad : null,
            'unidad_id' => $actividad->unidad_id,
            'unidad_simbolo' => $actividad->unidad?->simbolo,
            'cosecha_id' => $actividad->cosecha_id,
            'resultado' => $actividad->resultado,
            'resultado_label' => $actividad->resultado
                ? Catalogos::etiqueta(Catalogos::RESULTADOS_CONTROL_CALIDAD, $actividad->resultado)
                : null,
            'evaluado_por' => $actividad->evaluadoPor?->name,
            'estado' => $actividad->estado,
            'estado_label' => Catalogos::etiqueta(Catalogos::ESTADOS_ACTIVIDAD, $actividad->estado),
            'observaciones' => $actividad->observaciones,
        ];
    }

    /** @return array<string, mixed> */
    public static function operario(Operario $operario): array
    {
        return [
            'id' => $operario->id,
            'nombre' => $operario->nombre,
            'documento' => $operario->documento,
            'telefono' => $operario->telefono,
            'email' => $operario->email,
            'activo' => $operario->activo,
            'etiqueta' => $operario->etiqueta(),
            'asignaciones' => $operario->asignaciones()
                ->with('predio:id,nombre')
                ->orderBy('fecha_inicio')
                ->get()
                ->map(fn (OperarioPredio $asignacion): array => [
                    'id' => $asignacion->id,
                    'predio_id' => $asignacion->predio_id,
                    'predio' => $asignacion->predio?->nombre,
                    'fecha_inicio' => $asignacion->fecha_inicio->toDateString(),
                    'fecha_fin' => $asignacion->fecha_fin?->toDateString(),
                ])
                ->all(),
        ];
    }

    /** @return array<string, mixed> */
    public static function cultivo(Cultivo $cultivo): array
    {
        return [
            'id' => $cultivo->id,
            'nombre' => $cultivo->nombre,
            'nombre_cientifico' => $cultivo->nombre_cientifico,
            'variedad' => $cultivo->variedad,
            'descripcion' => $cultivo->descripcion,
            'estado' => $cultivo->estado,
            'estado_label' => Catalogos::etiqueta(Catalogos::ESTADOS_CULTIVO, $cultivo->estado),
            'informacion_adicional' => $cultivo->informacion_adicional,
            'ciclos_count' => $cultivo->ciclos_count ?? $cultivo->ciclos()->count(),
        ];
    }

    /** @return array<string, mixed> */
    public static function areaCultivo(AreaCultivo $area): array
    {
        $lote = $area->lote;
        $predio = $lote->sector->predio;

        return [
            'id' => $area->id,
            'lote_id' => $area->lote_id,
            'lote_nombre' => $lote->nombre,
            'predio_nombre' => $predio->nombre,
            'ruta' => "{$predio->nombre} / {$lote->sector->nombre} / {$lote->nombre} / {$area->nombre}",
            'nombre' => $area->nombre,
            'superficie' => $area->superficie !== null ? (float) $area->superficie : null,
            'descripcion' => $area->descripcion,
            'ciclos_count' => $area->ciclos_count ?? $area->ciclos()->count(),
        ];
    }

    /** @return array<string, mixed> */
    public static function ciclo(CicloCultivo $ciclo): array
    {
        $cultivo = $ciclo->cultivo;
        $lote = $ciclo->lote;
        $sector = $lote->sector;
        $predio = $sector->predio;
        $ruta = "{$predio->nombre} / {$sector->nombre} / {$lote->nombre}";
        $etiqueta = "{$cultivo->nombre} · {$ruta} · {$ciclo->fecha_inicio->format('d/m/Y')}";

        return [
            'id' => $ciclo->id,
            'cultivo_id' => $ciclo->cultivo_id,
            'cultivo_nombre' => $cultivo->nombre,
            'variedad' => $cultivo->variedad,
            'lote_id' => $ciclo->lote_id,
            'lote_nombre' => $lote->nombre,
            'ruta_lote' => $ruta,
            'area_cultivo_id' => $ciclo->area_cultivo_id,
            'area_nombre' => $ciclo->area?->nombre,
            'responsable_id' => $ciclo->responsable_id,
            'responsable' => $ciclo->responsable?->name,
            'fecha_inicio' => $ciclo->fecha_inicio->format('Y-m-d'),
            'fecha_inicio_formato' => $ciclo->fecha_inicio->format('d/m/Y'),
            'fecha_plantacion' => $ciclo->fecha_plantacion?->format('Y-m-d'),
            'fecha_plantacion_formato' => $ciclo->fecha_plantacion?->format('d/m/Y'),
            'fecha_estimada_cosecha' => $ciclo->fecha_estimada_cosecha?->format('Y-m-d'),
            'fecha_estimada_cosecha_formato' => $ciclo->fecha_estimada_cosecha?->format('d/m/Y'),
            'fecha_finalizacion' => $ciclo->fecha_finalizacion?->format('Y-m-d'),
            'fecha_finalizacion_formato' => $ciclo->fecha_finalizacion?->format('d/m/Y'),
            'superficie' => (float) $ciclo->superficie,
            'estado' => $ciclo->estado,
            'estado_label' => Catalogos::etiqueta(Catalogos::ESTADOS_CICLO, $ciclo->estado),
            'observaciones' => $ciclo->observaciones,
            'actividades_count' => $ciclo->actividades_count ?? $ciclo->actividades()->count(),
            'etiqueta' => $etiqueta,
        ];
    }

    /** @return array<string, mixed> */
    public static function unidadMedida(UnidadMedida $unidad): array
    {
        return [
            'id' => $unidad->id,
            'nombre' => $unidad->nombre,
            'simbolo' => $unidad->simbolo,
            'tipo' => $unidad->tipo,
            'tipo_label' => Catalogos::etiqueta(Catalogos::TIPOS_UNIDAD, $unidad->tipo),
            'factor_base' => (float) $unidad->factor_base,
            'activo' => (bool) $unidad->activo,
            'etiqueta' => $unidad->etiqueta(),
        ];
    }

    /** @return array<string, mixed> */
    public static function estimacionProduccion(EstimacionProduccion $estimacion): array
    {
        $unidad = $estimacion->unidad;

        return [
            'id' => $estimacion->id,
            'ciclo_id' => $estimacion->ciclo_id,
            'ciclo_etiqueta' => $estimacion->relationLoaded('ciclo')
                ? self::ciclo($estimacion->ciclo)['etiqueta']
                : null,
            'unidad_id' => $estimacion->unidad_id,
            'unidad_simbolo' => $unidad->simbolo,
            'unidad_tipo' => $unidad->tipo,
            'superficie_ha' => (float) $estimacion->superficie_ha,
            'rendimiento' => (float) $estimacion->rendimiento,
            'produccion_estimada' => (float) $estimacion->produccion_estimada,
            'produccion_base' => (float) $estimacion->produccion_base,
            'unidad_base' => Catalogos::unidadBase($unidad->tipo),
            'usuario' => $estimacion->usuario->name ?? 'Sistema',
            'fecha' => $estimacion->created_at->format('d/m/Y H:i'),
            'observaciones' => $estimacion->observaciones,
        ];
    }

    /** @return array<string, mixed> */
    public static function produccionReal(ProduccionReal $real): array
    {
        $unidad = $real->unidad;

        return [
            'id' => $real->id,
            'ciclo_id' => $real->ciclo_id,
            'ciclo_etiqueta' => $real->relationLoaded('ciclo')
                ? self::ciclo($real->ciclo)['etiqueta']
                : null,
            'unidad_id' => $real->unidad_id,
            'unidad_simbolo' => $unidad->simbolo,
            'unidad_tipo' => $unidad->tipo,
            'cantidad' => (float) $real->cantidad,
            'cantidad_base' => (float) $real->cantidad_base,
            'unidad_base' => Catalogos::unidadBase($unidad->tipo),
            'fecha' => $real->fecha->format('Y-m-d'),
            'fecha_formato' => $real->fecha->format('d/m/Y'),
            'usuario' => $real->usuario->name ?? 'Sistema',
            'observaciones' => $real->observaciones,
        ];
    }

    /** @return array<string, mixed> */
    public static function recurso(Recurso $recurso): array
    {
        return [
            'id' => $recurso->id,
            'nombre' => $recurso->nombre,
            'tipo' => $recurso->tipo,
            'tipo_label' => Catalogos::etiqueta(Catalogos::TIPOS_RECURSO, $recurso->tipo),
            'unidad_id' => $recurso->unidad_id,
            'unidad_simbolo' => $recurso->unidad->simbolo,
            'unidad_tipo' => $recurso->unidad->tipo,
            'dosis_referencia' => $recurso->dosis_referencia !== null
                ? (float) $recurso->dosis_referencia
                : null,
            'activo' => (bool) $recurso->activo,
            'observaciones' => $recurso->observaciones,
        ];
    }

    /** @return array<string, mixed> */
    public static function estimacionRecurso(EstimacionRecurso $estimacion): array
    {
        $unidad = $estimacion->unidad;

        return [
            'id' => $estimacion->id,
            'ciclo_id' => $estimacion->ciclo_id,
            'recurso_id' => $estimacion->recurso_id,
            'recurso_nombre' => $estimacion->recurso->nombre,
            'unidad_id' => $estimacion->unidad_id,
            'unidad_simbolo' => $unidad->simbolo,
            'superficie_ha' => (float) $estimacion->superficie_ha,
            'dosis' => (float) $estimacion->dosis,
            'cantidad_estimada' => (float) $estimacion->cantidad_estimada,
            'cantidad_base' => (float) $estimacion->cantidad_base,
            'unidad_base' => Catalogos::unidadBase($unidad->tipo),
            'usuario' => $estimacion->usuario->name ?? 'Sistema',
            'fecha' => $estimacion->created_at->format('d/m/Y H:i'),
            'observaciones' => $estimacion->observaciones,
        ];
    }

    /** @return array<string, mixed> */
    public static function usoRecurso(UsoRecurso $uso): array
    {
        $unidad = $uso->unidad;

        return [
            'id' => $uso->id,
            'ciclo_id' => $uso->ciclo_id,
            'recurso_id' => $uso->recurso_id,
            'recurso_nombre' => $uso->recurso->nombre,
            'unidad_id' => $uso->unidad_id,
            'unidad_simbolo' => $unidad->simbolo,
            'cantidad' => (float) $uso->cantidad,
            'cantidad_base' => (float) $uso->cantidad_base,
            'unidad_base' => Catalogos::unidadBase($unidad->tipo),
            'fecha' => $uso->fecha->format('Y-m-d'),
            'fecha_formato' => $uso->fecha->format('d/m/Y'),
            'usuario' => $uso->usuario->name ?? 'Sistema',
            'observaciones' => $uso->observaciones,
        ];
    }

    /** @return array<string, mixed> */
    public static function reglaPlantacion(ReglaPlantacion $regla): array
    {
        $parametros = is_array($regla->parametros) ? $regla->parametros : [];

        return [
            'id' => $regla->id,
            'tipo' => $regla->tipo,
            'tipo_label' => Catalogos::etiqueta(Catalogos::TIPOS_REGLA_PLANTACION, $regla->tipo),
            'nombre' => $regla->nombre,
            'descripcion' => $regla->descripcion,
            'severidad' => $regla->severidad,
            'severidad_label' => Catalogos::etiqueta(Catalogos::SEVERIDADES_REGLA, $regla->severidad),
            'parametros' => $parametros,
            'parametros_label' => self::etiquetaParametrosRegla($regla->tipo, $parametros),
            'activo' => (bool) $regla->activo,
        ];
    }

    /** @return array<string, mixed> */
    public static function reglaPlantacionAplicada(ReglaPlantacionAplicada $aplicacion): array
    {
        $parametros = is_array($aplicacion->parametros) ? $aplicacion->parametros : [];

        return [
            'id' => $aplicacion->id,
            'ciclo_id' => $aplicacion->ciclo_id,
            'regla_id' => $aplicacion->regla_id,
            'regla_tipo' => $aplicacion->regla_tipo,
            'regla_nombre' => $aplicacion->regla_nombre,
            'severidad' => $aplicacion->severidad,
            'resultado' => $aplicacion->resultado,
            'resultado_label' => Catalogos::etiqueta(Catalogos::RESULTADOS_REGLA, $aplicacion->resultado),
            'mensaje' => $aplicacion->mensaje,
            'parametros_label' => self::etiquetaParametrosRegla($aplicacion->regla_tipo, $parametros),
            'valores_evaluados' => is_array($aplicacion->valores_evaluados) ? $aplicacion->valores_evaluados : [],
            'usuario' => $aplicacion->usuario->name ?? 'Sistema',
            'fecha' => $aplicacion->created_at->format('d/m/Y H:i'),
        ];
    }

    /**
     * @param  array<string, mixed>  $parametros
     */
    private static function etiquetaParametrosRegla(string $tipo, array $parametros): string
    {
        if (in_array($tipo, ['superficie_minima', 'superficie_maxima'], true)) {
            $valor = $parametros['valor'] ?? null;

            return is_numeric($valor) ? sprintf('%s ha configuradas', $valor) : 'Sin valor configurado';
        }

        if (in_array($tipo, ['duracion_minima', 'duracion_maxima'], true)) {
            $dias = $parametros['dias'] ?? null;

            return is_numeric($dias) ? sprintf('%d días configurados', (int) $dias) : 'Sin valor configurado';
        }

        return 'Sin parámetros numéricos';
    }

    /** @return array<string, mixed> */
    public static function auditoria(Auditoria $auditoria): array
    {
        return [
            'id' => $auditoria->id,
            'usuario' => $auditoria->usuario->name ?? 'Sistema',
            'accion' => $auditoria->accion,
            'entidad' => $auditoria->entidad,
            'entidad_id' => $auditoria->entidad_id,
            'valores_anteriores' => $auditoria->valores_anteriores,
            'valores_nuevos' => $auditoria->valores_nuevos,
            'ip' => $auditoria->ip,
            'fecha' => $auditoria->fecha->format('d/m/Y H:i:s'),
        ];
    }

    /** @return array<string, mixed> */
    public static function respaldo(Respaldo $respaldo): array
    {
        $bytes = $respaldo->tamano_bytes;

        return [
            'id' => $respaldo->id,
            'fecha' => $respaldo->fecha->format('d/m/Y H:i:s'),
            'responsable' => $respaldo->responsable,
            'estado' => $respaldo->estado,
            'estado_label' => Catalogos::etiqueta(Catalogos::ESTADOS_RESPALDO, $respaldo->estado),
            'ruta_archivo' => $respaldo->ruta_archivo,
            'puede_descargar' => $respaldo->ruta_archivo !== null
                && Storage::disk('local')->exists($respaldo->ruta_archivo),
            'tamano' => $bytes === null ? '—' : self::formatearBytes($bytes),
            'observaciones' => $respaldo->observaciones,
        ];
    }

    public static function formatearBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2).' MB';
        }

        return number_format(max($bytes / 1024, 1), 1).' KB';
    }
}
