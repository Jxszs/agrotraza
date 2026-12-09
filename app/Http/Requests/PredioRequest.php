<?php

namespace App\Http\Requests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PredioRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $parametro = $this->route('predio');
        $id = $parametro instanceof Model ? $parametro->getKey() : null;

        return [
            'nombre' => ['required', 'string', 'max:120', Rule::unique('predios', 'nombre')->ignore($id)],
            'propietario' => ['required', 'string', 'max:120'],
            'ubicacion' => ['nullable', 'string', 'max:255'],
            'superficie' => ['nullable', 'numeric', 'min:0'],
            'user_id' => ['nullable', 'exists:users,id'],
            'activo' => ['sometimes', 'boolean'],
            'geojson' => ['nullable', 'string', 'max:2000000'],
            'motivo' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre del predio es obligatorio.',
            'nombre.unique' => 'Ya existe un predio con ese nombre.',
            'propietario.required' => 'El propietario es obligatorio.',
            'superficie.numeric' => 'La superficie debe ser un número.',
        ];
    }
}
