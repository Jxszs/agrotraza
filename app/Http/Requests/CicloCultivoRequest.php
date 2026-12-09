<?php

namespace App\Http\Requests;

use App\Support\Catalogos;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CicloCultivoRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'cultivo_id' => ['required', 'exists:cultivos,id'],
            'lote_id' => ['required', 'exists:lotes,id'],
            'area_cultivo_id' => ['nullable', 'exists:areas_cultivo,id'],
            'responsable_id' => ['nullable', 'exists:users,id'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_plantacion' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
            'fecha_estimada_cosecha' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
            'fecha_finalizacion' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
            'superficie' => ['required', 'numeric', 'min:0.01'],
            'estado' => ['required', Rule::in(array_keys(Catalogos::ESTADOS_CICLO))],
            'observaciones' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'cultivo_id.required' => 'Debe seleccionar un cultivo.',
            'lote_id.required' => 'Debe seleccionar un lote.',
            'fecha_inicio.required' => 'La fecha de inicio es obligatoria.',
            'superficie.required' => 'Debe indicar la superficie utilizada.',
            'superficie.min' => 'La superficie utilizada debe ser mayor que cero.',
            'estado.required' => 'Debe seleccionar el estado del ciclo.',
        ];
    }
}
