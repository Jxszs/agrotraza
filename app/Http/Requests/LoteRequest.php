<?php

namespace App\Http\Requests;

use App\Services\SuperficieService;
use App\Support\Catalogos;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class LoteRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $parametro = $this->route('lote');
        $id = $parametro instanceof Model ? $parametro->getKey() : null;
        $sectorId = $this->input('sector_id');

        return [
            'sector_id' => ['required', 'exists:sectores,id'],
            'nombre' => [
                'required',
                'string',
                'max:120',
                Rule::unique('lotes', 'nombre')
                    ->where(fn ($query) => $query->where('sector_id', $sectorId))
                    ->ignore($id),
            ],
            'superficie' => ['nullable', 'numeric', 'min:0'],
            'estado' => ['required', Rule::in(array_keys(Catalogos::ESTADOS_LOTE))],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (! $this->filled('sector_id') || ! $this->filled('superficie')) {
                return;
            }

            $parametro = $this->route('lote');
            $id = $parametro instanceof Model ? $parametro->getKey() : null;

            if (! SuperficieService::cabeLote(
                $this->integer('sector_id'),
                (float) $this->input('superficie'),
                $id !== null ? (int) $id : null,
            )) {
                $validator->errors()->add('superficie', 'La suma de lotes supera la superficie del sector.');
            }
        });
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'sector_id.required' => 'Debe seleccionar un sector.',
            'nombre.required' => 'El nombre del lote es obligatorio.',
            'nombre.unique' => 'Ya existe un lote con ese nombre en el sector.',
            'superficie.numeric' => 'La superficie debe ser un número.',
        ];
    }
}
