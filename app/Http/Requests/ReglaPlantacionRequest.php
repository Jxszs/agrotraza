<?php

namespace App\Http\Requests;

use App\Models\ReglaPlantacion;
use App\Support\Catalogos;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReglaPlantacionRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $tipo = $this->input('tipo');
        $requiereValor = in_array($tipo, ['superficie_minima', 'superficie_maxima'], true);
        $requiereDias = in_array($tipo, ['duracion_minima', 'duracion_maxima'], true);
        $regla = $this->route('regla');
        $reglaId = $regla instanceof ReglaPlantacion ? $regla->id : null;

        return [
            'tipo' => [
                'required',
                Rule::in(array_keys(Catalogos::TIPOS_REGLA_PLANTACION)),
                Rule::unique('reglas_plantacion', 'tipo')->ignore($reglaId),
            ],
            'nombre' => ['required', 'string', 'max:120'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'severidad' => ['required', Rule::in(array_keys(Catalogos::SEVERIDADES_REGLA))],
            'activo' => ['boolean'],
            'parametros' => ['nullable', 'array'],
            'parametros.valor' => $requiereValor
                ? ['required', 'numeric', 'min:0.01', 'max:1000000']
                : ['nullable', 'numeric', 'min:0.01', 'max:1000000'],
            'parametros.dias' => $requiereDias
                ? ['required', 'integer', 'min:1', 'max:3650']
                : ['nullable', 'integer', 'min:1', 'max:3650'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'tipo.required' => 'Debe seleccionar el tipo de regla.',
            'tipo.in' => 'El tipo de regla seleccionado no es válido.',
            'tipo.unique' => 'Ya existe una regla de este tipo. Edítala en lugar de crear otra.',
            'nombre.required' => 'El nombre de la regla es obligatorio.',
            'severidad.required' => 'Debe indicar si la regla bloquea o sólo advierte.',
            'parametros.valor.required' => 'Debe indicar el valor de superficie configurado por usted.',
            'parametros.valor.min' => 'El valor de superficie debe ser mayor que cero.',
            'parametros.dias.required' => 'Debe indicar el número de días configurado por usted.',
            'parametros.dias.min' => 'El número de días debe ser al menos 1.',
        ];
    }
}
