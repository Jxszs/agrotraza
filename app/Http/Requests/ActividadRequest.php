<?php

namespace App\Http\Requests;

use App\Models\CicloCultivo;
use App\Models\Lote;
use App\Services\OperarioService;
use App\Support\Catalogos;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ActividadRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'lote_id' => ['required', 'exists:lotes,id'],
            'ciclo_id' => ['nullable', 'exists:ciclos_cultivo,id'],
            'responsable_id' => ['nullable', 'exists:users,id'],
            'tipo' => ['required', Rule::in(array_keys(Catalogos::TIPOS_ACTIVIDAD))],
            'fecha' => ['required', 'date'],
            'hora' => ['nullable', 'date_format:H:i'],
            'operario' => ['required', 'string', 'max:120'],
            'operario_id' => ['nullable', 'exists:operarios,id'],
            'cantidad' => ['nullable', 'numeric', 'min:0'],
            'unidad_id' => ['nullable', 'exists:unidades_medida,id'],
            'cosecha_id' => ['nullable', 'exists:actividades,id'],
            'resultado' => ['nullable', Rule::in(array_keys(Catalogos::RESULTADOS_CONTROL_CALIDAD))],
            'estado' => ['required', Rule::in(array_keys(Catalogos::ESTADOS_ACTIVIDAD))],
            'observaciones' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $loteId = $this->integer('lote_id');
            $cicloId = $this->input('ciclo_id');

            if ($loteId !== 0 && ! Lote::visiblesPara()->whereKey($loteId)->exists()) {
                $validator->errors()->add('lote_id', 'El lote indicado no está disponible para su usuario.');
            }

            if ($loteId !== 0 && $cicloId !== null && $cicloId !== '') {
                $pertenece = CicloCultivo::query()
                    ->whereKey($cicloId)
                    ->where('lote_id', $loteId)
                    ->exists();

                if (! $pertenece) {
                    $validator->errors()->add('ciclo_id', 'El ciclo seleccionado no pertenece al lote indicado.');
                }
            }

            OperarioService::validar($validator, $this->only([
                'lote_id', 'fecha', 'operario', 'operario_id',
            ]));

            if ($this->string('tipo')->toString() === 'riego') {
                if (! $this->filled('cantidad')) {
                    $validator->errors()->add('cantidad', 'El riego requiere la cantidad aplicada.');
                }

                if (! $this->filled('unidad_id')) {
                    $validator->errors()->add('unidad_id', 'El riego requiere la unidad de la cantidad aplicada.');
                }
            }

            if ($this->string('tipo')->toString() === 'control_calidad' && ! $this->filled('resultado')) {
                $validator->errors()->add('resultado', 'El control de calidad requiere un resultado.');
            }

            if ($this->filled('cantidad') && ! $this->filled('unidad_id')) {
                $validator->errors()->add('unidad_id', 'La unidad es obligatoria cuando se indica una cantidad.');
            }
        });
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'lote_id.required' => 'Debe seleccionar un lote.',
            'tipo.required' => 'Debe seleccionar el tipo de actividad.',
            'fecha.required' => 'La fecha es obligatoria.',
            'operario.required' => 'El operario es obligatorio.',
        ];
    }
}
