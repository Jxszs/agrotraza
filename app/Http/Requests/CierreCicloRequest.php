<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CierreCicloRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'estado' => ['required', Rule::in(['cosechado', 'finalizado'])],
            'fecha_finalizacion' => ['required', 'date'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'estado.required' => 'Debe indicar cómo se cierra el ciclo.',
            'fecha_finalizacion.required' => 'La fecha de finalización es obligatoria.',
        ];
    }
}
