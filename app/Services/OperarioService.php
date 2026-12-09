<?php

namespace App\Services;

use App\Models\Lote;
use App\Models\Operario;
use Illuminate\Validation\Validator;

/**
 * Reglas del padrón de operarios: un ejecutor puede no tener cuenta, pero
 * debe estar activo y vigente en el predio del lote para la fecha del evento.
 */
final class OperarioService
{
    /**
     * Valida la asignación del ejecutor. El texto libre se conserva para los
     * registros históricos y para las cargas antiguas.
     *
     * @param  array<string, mixed>  $datos
     */
    public static function validar(Validator $validator, array $datos, string $campo = 'operario_id'): void
    {
        $operarioId = self::idOperario($datos, $campo);
        $texto = $datos['operario'] ?? null;

        if ($operarioId === null) {
            if (! is_string($texto) || trim($texto) === '') {
                $validator->errors()->add('operario', 'Debe indicar quién ejecutó la actividad.');
            }

            return;
        }

        $operario = Operario::query()->find($operarioId);

        if ($operario === null) {
            $validator->errors()->add($campo, 'El operario seleccionado no existe.');

            return;
        }

        if (! $operario->activo) {
            $validator->errors()->add($campo, 'El operario seleccionado está inactivo.');

            return;
        }

        $loteId = (int) ($datos['lote_id'] ?? 0);
        $fecha = (string) ($datos['fecha'] ?? '');
        $lote = Lote::query()->with('sector:id,predio_id')->find($loteId);

        if ($lote === null || $fecha === '') {
            return;
        }

        $predioId = $lote->sector->predio_id;

        if (! $operario->vigenteEn($predioId, $fecha)) {
            $validator->errors()->add(
                $campo,
                'El operario no está vigente en el predio del lote para la fecha indicada.',
            );
        }
    }

    /**
     * Devuelve el nombre normalizado que se guarda en el historial.
     *
     * @param  array<string, mixed>  $datos
     */
    public static function etiqueta(array $datos): string
    {
        $operarioId = self::idOperario($datos, 'operario_id');

        if ($operarioId !== null) {
            $operario = Operario::query()->find($operarioId);

            if ($operario !== null) {
                return $operario->etiqueta();
            }
        }

        return trim((string) ($datos['operario'] ?? ''));
    }

    /**
     * Los formularios envían el identificador como texto; se normaliza antes de
     * consultar para no pasar un arreglo a Eloquent.
     *
     * @param  array<string, mixed>  $datos
     */
    private static function idOperario(array $datos, string $campo): ?int
    {
        $valor = $datos[$campo] ?? null;

        if (is_int($valor)) {
            return $valor;
        }

        if (is_string($valor) && ctype_digit($valor)) {
            return (int) $valor;
        }

        return null;
    }
}
