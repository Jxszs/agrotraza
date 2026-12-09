<?php

namespace App\Http\Requests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AreaCultivoRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $parametro = $this->route('area');
        $id = $parametro instanceof Model ? $parametro->getKey() : null;

        return [
            'lote_id' => ['required', 'exists:lotes,id'],
            'nombre' => [
                'required',
                'string',
                'max:120',
                Rule::unique('areas_cultivo', 'nombre')->where('lote_id', $this->integer('lote_id'))->ignore($id),
            ],
            'superficie' => ['nullable', 'numeric', 'min:0'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'lote_id.required' => 'Debe seleccionar un lote.',
            'nombre.required' => 'El nombre del área de cultivo es obligatorio.',
            'nombre.unique' => 'Ya existe un área con ese nombre en el lote seleccionado.',
            'superficie.numeric' => 'La superficie debe ser un número.',
        ];
    }
}
