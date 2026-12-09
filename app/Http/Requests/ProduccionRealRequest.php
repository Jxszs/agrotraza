<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProduccionRealRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'ciclo_id' => ['required', 'exists:ciclos_cultivo,id'],
            'unidad_id' => ['required', 'exists:unidades_medida,id,activo,1'],
            'cantidad' => ['required', 'numeric', 'min:0.0001', 'max:100000000'],
            'fecha' => ['required', 'date'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'ciclo_id.required' => 'Debe seleccionar un ciclo de cultivo.',
            'unidad_id.required' => 'Debe seleccionar la unidad de la cosecha.',
            'unidad_id.exists' => 'La unidad seleccionada no está disponible.',
            'cantidad.required' => 'Debe indicar la cantidad producida.',
            'cantidad.min' => 'La cantidad debe ser mayor que cero.',
            'fecha.required' => 'Debe indicar la fecha de la cosecha.',
        ];
    }
}
