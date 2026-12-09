<?php

namespace App\Http\Requests;

use App\Support\Catalogos;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UsuarioRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $parametro = $this->route('usuario');
        $id = $parametro instanceof Model ? $parametro->getKey() : null;

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($id)],
            'role' => ['required', Rule::in(array_keys(Catalogos::ROLES))],
            'activo' => ['sometimes', 'boolean'],
            'password' => [
                $this->isMethod('post') ? 'required' : 'nullable',
                'string',
                Password::min(8),
            ],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'El nombre es obligatorio.',
            'email.required' => 'El correo es obligatorio.',
            'email.unique' => 'Ya existe un usuario con ese correo.',
        ];
    }
}
