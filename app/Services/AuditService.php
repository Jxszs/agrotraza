<?php

namespace App\Services;

use App\Models\Actividad;
use App\Models\Auditoria;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditService
{
    /**
     * Registra un evento relevante para la auditoría del sistema.
     *
     * @param  array<string, mixed>|null  $anterior
     * @param  array<string, mixed>|null  $nuevo
     * @param  array<string, mixed>  $contexto  actividad_id, lote_id y motivo para consultas trazables
     */
    public static function registrar(
        string $accion,
        string $entidad,
        ?int $entidadId = null,
        ?array $anterior = null,
        ?array $nuevo = null,
        array $contexto = [],
    ): Auditoria {
        $actividadId = $contexto['actividad_id'] ?? ($entidad === 'Actividad' ? $entidadId : null);
        $loteId = $contexto['lote_id'] ?? null;
        $motivo = $contexto['motivo'] ?? null;

        return Auditoria::create([
            'user_id' => Auth::id(),
            'accion' => $accion,
            'entidad' => $entidad,
            'entidad_id' => $entidadId,
            'actividad_id' => $actividadId !== null ? (int) $actividadId : null,
            'lote_id' => $loteId !== null ? (int) $loteId : null,
            'motivo' => $motivo !== null ? (string) $motivo : null,
            'valores_anteriores' => $anterior,
            'valores_nuevos' => $nuevo,
            'ip' => request()->ip(),
            'fecha' => now(),
        ]);
    }

    /**
     * Auditoría específica de una corrección: conserva autor, fecha, motivo,
     * lote y los valores anterior/nuevo. Debe invocarse dentro de la misma
     * transacción que la modificación de la actividad.
     *
     * @param  array<string, mixed>  $anterior
     * @param  array<string, mixed>  $nuevo
     */
    public static function registrarCorreccion(
        Actividad $actividad,
        array $anterior,
        array $nuevo,
        string $motivo,
    ): Auditoria {
        return self::registrar(
            'Corrigió actividad',
            'Actividad',
            $actividad->id,
            $anterior,
            $nuevo + ['motivo' => $motivo],
            [
                'actividad_id' => $actividad->id,
                'lote_id' => $actividad->lote_id,
                'motivo' => $motivo,
            ],
        );
    }

    /**
     * Devuelve los valores originales de los campos que se van a modificar.
     *
     * @param  array<int, string>  $campos
     * @return array<string, mixed>
     */
    public static function valoresAnteriores(Model $model, array $campos): array
    {
        $valores = [];

        foreach ($campos as $campo) {
            if (array_key_exists($campo, $model->getOriginal())) {
                $valores[$campo] = $model->getOriginal($campo);
            }
        }

        return $valores;
    }
}
