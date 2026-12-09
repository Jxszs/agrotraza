<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MapaLoteRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:120'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'geojson' => ['required', 'string', 'max:2000000'],
            'activo' => ['boolean'],
            'motivo' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre del mapa es obligatorio.',
            'geojson.required' => 'Debe dibujar al menos una geometría en el mapa.',
            'geojson.string' => 'El GeoJSON del mapa no es válido.',
        ];
    }
}
