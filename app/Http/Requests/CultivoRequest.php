<?php

namespace App\Http\Requests;

use App\Support\Catalogos;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CultivoRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $parametro = $this->route('cultivo');
        $id = $parametro instanceof Model ? $parametro->getKey() : null;

        return [
            'nombre' => ['required', 'string', 'max:120', Rule::unique('cultivos', 'nombre')->ignore($id)],
            'nombre_cientifico' => ['nullable', 'string', 'max:120'],
            'variedad' => ['nullable', 'string', 'max:120'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'estado' => ['required', Rule::in(array_keys(Catalogos::ESTADOS_CULTIVO))],
            'informacion_adicional' => [
                'nullable',
                'string',
                'max:4000',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value === null || $value === '') {
                        return;
                    }

                    $decodificado = json_decode((string) $value, true);

                    if (! is_array($decodificado) || json_last_error() !== JSON_ERROR_NONE) {
                        $fail('La información adicional debe ser un objeto JSON válido.');
                    }
                },
            ],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre del cultivo es obligatorio.',
            'nombre.unique' => 'Ya existe un cultivo con ese nombre.',
            'estado.required' => 'Debe seleccionar el estado del cultivo.',
        ];
    }
}
