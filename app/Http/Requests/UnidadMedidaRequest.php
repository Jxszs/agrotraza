<?php

namespace App\Http\Requests;

use App\Support\Catalogos;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UnidadMedidaRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $unidad = $this->route('unidad');
        $reglaSimbolo = Rule::unique('unidades_medida', 'simbolo');

        if ($unidad !== null) {
            $reglaSimbolo->ignore($unidad);
        }

        return [
            'nombre' => ['required', 'string', 'max:80'],
            'simbolo' => ['required', 'string', 'max:20', $reglaSimbolo],
            'tipo' => ['required', Rule::in(array_keys(Catalogos::TIPOS_UNIDAD))],
            'factor_base' => ['required', 'numeric', 'min:0.000001'],
            'activo' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre de la unidad es obligatorio.',
            'simbolo.required' => 'El símbolo es obligatorio.',
            'simbolo.unique' => 'Ya existe una unidad con ese símbolo.',
            'tipo.required' => 'Debe seleccionar el tipo de unidad.',
            'factor_base.required' => 'Debe indicar el factor de conversión a la unidad base.',
            'factor_base.min' => 'El factor de conversión debe ser mayor que cero.',
        ];
    }
}
