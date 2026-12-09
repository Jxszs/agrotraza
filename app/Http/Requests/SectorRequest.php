<?php

namespace App\Http\Requests;

use App\Services\SuperficieService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SectorRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $parametro = $this->route('sector');
        $id = $parametro instanceof Model ? $parametro->getKey() : null;
        $predioId = $this->input('predio_id');

        return [
            'predio_id' => ['required', 'exists:predios,id'],
            'nombre' => [
                'required',
                'string',
                'max:120',
                Rule::unique('sectores', 'nombre')
                    ->where(fn ($query) => $query->where('predio_id', $predioId))
                    ->ignore($id),
            ],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'superficie' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (! $this->filled('predio_id') || ! $this->filled('superficie')) {
                return;
            }

            $parametro = $this->route('sector');
            $id = $parametro instanceof Model ? $parametro->getKey() : null;

            if (! SuperficieService::cabeSector(
                $this->integer('predio_id'),
                (float) $this->input('superficie'),
                $id !== null ? (int) $id : null,
            )) {
                $validator->errors()->add('superficie', 'La suma de sectores supera la superficie del predio.');
            }
        });
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'predio_id.required' => 'Debe seleccionar un predio.',
            'nombre.required' => 'El nombre del sector es obligatorio.',
            'nombre.unique' => 'Ya existe un sector con ese nombre en el predio.',
        ];
    }
}
