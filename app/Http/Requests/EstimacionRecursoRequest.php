<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EstimacionRecursoRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'ciclo_id' => ['required', 'exists:ciclos_cultivo,id'],
            'recurso_id' => ['required', 'exists:recursos,id,activo,1'],
            'unidad_id' => ['required', 'exists:unidades_medida,id,activo,1'],
            'superficie_ha' => ['required', 'numeric', 'min:0.01', 'max:1000000'],
            'dosis' => ['required', 'numeric', 'min:0.0001', 'max:100000000'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'ciclo_id.required' => 'Debe seleccionar un ciclo de cultivo.',
            'recurso_id.required' => 'Debe seleccionar un recurso.',
            'recurso_id.exists' => 'El recurso seleccionado no está disponible.',
            'unidad_id.required' => 'Debe seleccionar la unidad de la dosis.',
            'unidad_id.exists' => 'La unidad seleccionada no está disponible.',
            'superficie_ha.required' => 'Debe indicar la superficie cultivada.',
            'dosis.required' => 'Debe indicar la dosis estimada por hectárea.',
            'dosis.min' => 'La dosis debe ser mayor que cero.',
        ];
    }
}
