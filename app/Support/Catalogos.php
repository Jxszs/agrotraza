<?php

namespace App\Support;

use App\Models\User;

/**
 * Catálogos compartidos por formularios, validaciones y reportes.
 * Mantener en un único lugar evita duplicar reglas en el MVP.
 */
final class Catalogos
{
    /** Identificadores únicos, compartidos con User y con los datos iniciales. */
    public const ROLES = [
        User::ROL_ADMINISTRADOR => 'Administrador',
        User::ROL_INGENIERO => 'Ingeniero Agrónomo',
        User::ROL_PROPIETARIO => 'Propietario',
    ];

    public const TIPOS_ACTIVIDAD = [
        'labor' => 'Labor',
        'riego' => 'Riego',
        'tratamiento' => 'Tratamiento',
        'inspeccion' => 'Inspección',
        'cosecha' => 'Cosecha',
        'control_calidad' => 'Control de calidad',
    ];

    public const RESULTADOS_CONTROL_CALIDAD = [
        'conforme' => 'Conforme',
        'no_conforme' => 'No conforme',
        'pendiente' => 'Pendiente de análisis',
    ];

    public const ESTADOS_ACTIVIDAD = [
        'registrada' => 'Registrada',
        'en_proceso' => 'En proceso',
        'finalizada' => 'Finalizada',
        'anulada' => 'Anulada',
    ];

    public const ESTADOS_LOTE = [
        'disponible' => 'Disponible',
        'en_produccion' => 'En producción',
        'mantenimiento' => 'Mantenimiento',
        'inactivo' => 'Inactivo',
    ];

    public const ESTADOS_RESPALDO = [
        'en_proceso' => 'En proceso',
        'completado' => 'Completado',
        'fallido' => 'Fallido',
    ];

    public const ESTADOS_CULTIVO = [
        'activo' => 'Activo',
        'inactivo' => 'Inactivo',
    ];

    public const ESTADOS_CICLO = [
        'planificado' => 'Planificado',
        'en_curso' => 'En curso',
        'cosechado' => 'Cosechado',
        'finalizado' => 'Finalizado',
        'cancelado' => 'Cancelado',
    ];

    /** @var list<string> */
    public const CICLOS_ACTIVOS = ['planificado', 'en_curso'];

    public const TIPOS_UNIDAD = [
        'masa' => 'Masa',
        'volumen' => 'Volumen',
        'unidad' => 'Unidades',
    ];

    /** Categorías genéricas; no implican dosis ni recomendaciones agronómicas. */
    public const TIPOS_RECURSO = [
        'semilla' => 'Semilla',
        'fertilizante' => 'Fertilizante',
        'agroquimico' => 'Agroquímico',
        'mano_obra' => 'Mano de obra',
        'agua' => 'Agua',
        'maquinaria' => 'Maquinaria',
        'otro' => 'Otro',
    ];

    /**
     * Tipos de regla de plantación. Sólo dos necesitan un valor configurable;
     * el resto comprueba consistencia estructural de los datos del ciclo.
     */
    public const TIPOS_REGLA_PLANTACION = [
        'cronologia' => 'Orden de fechas del ciclo',
        'superficie_minima' => 'Superficie mínima por ciclo (ha)',
        'superficie_maxima' => 'Superficie máxima por ciclo (ha)',
        'duracion_minima' => 'Duración mínima plantación a cosecha (días)',
        'duracion_maxima' => 'Duración máxima plantación a cosecha (días)',
        'requiere_responsable' => 'Responsable asignado al ciclo',
    ];

    public const SEVERIDADES_REGLA = [
        'error' => 'Error (bloquea el guardado)',
        'advertencia' => 'Advertencia (permite guardar)',
    ];

    public const RESULTADOS_REGLA = [
        'cumplida' => 'Cumplida',
        'advertencia' => 'Advertencia',
        'error' => 'Error',
        'omitida' => 'No evaluada',
    ];

    public static function unidadBase(string $tipo): string
    {
        return ['masa' => 'kg', 'volumen' => 'L', 'unidad' => 'und'][$tipo] ?? $tipo;
    }

    /**
     * @param  array<string, string>  $catalogo
     * @return array<int, array{value: string, label: string}>
     */
    public static function opciones(array $catalogo): array
    {
        return collect($catalogo)
            ->map(fn (string $label, string $value): array => [
                'value' => $value,
                'label' => $label,
            ])
            ->values()
            ->all();
    }

    /**
     * @param  array<string, string>  $catalogo
     */
    public static function etiqueta(array $catalogo, ?string $valor): string
    {
        if ($valor === null) {
            return '—';
        }

        return $catalogo[$valor] ?? $valor;
    }
}
