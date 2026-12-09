<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class OperarioRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $operario = $this->route('operario');
        $id = is_object($operario) && method_exists($operario, 'getKey') ? $operario->getKey() : null;

        return [
            'nombre' => ['required', 'string', 'max:120'],
            'documento' => [
                'nullable',
                'string',
                'max:60',
                Rule::unique('operarios', 'documento')->ignore($id),
            ],
            'telefono' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:120'],
            'activo' => ['boolean'],
            'asignaciones' => ['nullable', 'array'],
            'asignaciones.*.predio_id' => ['required_with:asignaciones', 'exists:predios,id'],
            'asignaciones.*.fecha_inicio' => ['required_with:asignaciones', 'date'],
            'asignaciones.*.fecha_fin' => ['nullable', 'date', 'after_or_equal:asignaciones.*.fecha_inicio'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $asignaciones = $this->input('asignaciones', []);

            if (! is_array($asignaciones)) {
                return;
            }

            foreach ($asignaciones as $i => $actual) {
                if (! is_array($actual) || ($actual['fecha_fin'] ?? null) === null) {
                    continue;
                }

                foreach ($asignaciones as $j => $otro) {
                    if ($i >= $j || ! is_array($otro)) {
                        continue;
                    }

                    if (($actual['predio_id'] ?? null) !== ($otro['predio_id'] ?? null)) {
                        continue;
                    }

                    $solapa = ($actual['fecha_inicio'] ?? '') <= ($otro['fecha_fin'] ?? '')
                        && ($otro['fecha_inicio'] ?? '') <= $actual['fecha_fin'];

                    if ($solapa) {
                        $validator->errors()->add(
                            "asignaciones.$j.fecha_inicio",
                            'Los periodos de vigencia del mismo predio no pueden traslaparse.',
                        );
                    }
                }
            }
        });
    }
}
