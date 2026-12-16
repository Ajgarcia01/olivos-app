<?php

namespace App\Http\Requests\Producto;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProductoRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'nombre'        => ['required', 'string', 'max:150'],
            'descripcion'   => ['nullable', 'string', 'max:300'],
            'unidad_medida' => ['nullable', 'string', 'max:50'],
        ];
    }
}
