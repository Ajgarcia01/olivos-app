<?php

namespace App\Http\Requests\TipoTratamiento;

use Illuminate\Foundation\Http\FormRequest;

class StoreTipoTratamientoRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:50', 'unique:tipos_tratamiento,nombre'],
        ];
    }
}
