<?php

namespace App\Http\Requests;

use App\Models\Actividad;
use App\Models\User;
use App\Services\OperarioService;
use App\Support\Catalogos;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CorreccionActividadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->user()?->esAdministrador() ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'motivo' => ['required', 'string', 'max:500'],
            'operario' => ['nullable', 'string', 'max:120'],
            'operario_id' => ['nullable', 'exists:operarios,id'],
            'responsable_id' => ['nullable', 'exists:users,id'],
            'fecha' => ['nullable', 'date'],
            'hora' => ['nullable', 'date_format:H:i'],
            'cantidad' => ['nullable', 'numeric', 'min:0'],
            'unidad_id' => ['nullable', 'exists:unidades_medida,id'],
            'resultado' => ['nullable', Rule::in(array_keys(Catalogos::RESULTADOS_CONTROL_CALIDAD))],
            'estado' => ['nullable', Rule::in(array_keys(Catalogos::ESTADOS_ACTIVIDAD))],
            'observaciones' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $parametro = $this->route('actividad');
            $actividad = $parametro instanceof Actividad ? $parametro : null;

            if ($actividad === null) {
                return;
            }

            $datos = array_merge([
                'lote_id' => $actividad->lote_id,
                'fecha' => $actividad->fecha->toDateString(),
                'operario' => $actividad->operario,
                'operario_id' => $actividad->operario_id,
            ], $this->only(['fecha', 'operario', 'operario_id']));

            OperarioService::validar($validator, $datos);

            if ($this->filled('responsable_id')
                && ! User::query()->whereKey($this->integer('responsable_id'))->exists()) {
                $validator->errors()->add('responsable_id', 'El responsable indicado no existe.');
            }
        });
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'motivo.required' => 'Debe explicar el motivo de la corrección.',
        ];
    }
}
