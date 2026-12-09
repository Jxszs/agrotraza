<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EstimacionProduccionRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'ciclo_id' => ['required', 'exists:ciclos_cultivo,id'],
            'unidad_id' => ['required', 'exists:unidades_medida,id,activo,1'],
            'superficie_ha' => ['required', 'numeric', 'min:0.01', 'max:1000000'],
            'rendimiento' => ['required', 'numeric', 'min:0.0001', 'max:1000000'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'ciclo_id.required' => 'Debe seleccionar un ciclo de cultivo.',
            'unidad_id.required' => 'Debe seleccionar la unidad del rendimiento.',
            'unidad_id.exists' => 'La unidad seleccionada no está disponible.',
            'superficie_ha.required' => 'Debe indicar la superficie cultivada.',
            'rendimiento.required' => 'Debe indicar el rendimiento esperado por hectárea.',
            'rendimiento.min' => 'El rendimiento debe ser mayor que cero.',
        ];
    }
}
