<?php

namespace App\Http\Requests;

use App\Support\Catalogos;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecursoRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:120'],
            'tipo' => ['required', Rule::in(array_keys(Catalogos::TIPOS_RECURSO))],
            'unidad_id' => ['required', 'exists:unidades_medida,id,activo,1'],
            'dosis_referencia' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'activo' => ['boolean'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre del recurso es obligatorio.',
            'tipo.required' => 'Debe seleccionar una categoría de recurso.',
            'unidad_id.required' => 'Debe seleccionar la unidad del recurso.',
            'unidad_id.exists' => 'La unidad seleccionada no está disponible.',
            'dosis_referencia.min' => 'La dosis de referencia no puede ser negativa.',
        ];
    }
}
