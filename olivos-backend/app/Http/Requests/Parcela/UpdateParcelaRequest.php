<?php

namespace App\Http\Requests\Parcela;

use Illuminate\Foundation\Http\FormRequest;

class UpdateParcelaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre'          => ['sometimes', 'string', 'max:100'],
            'descripcion'     => ['nullable', 'string'],
            'hectareas'       => ['nullable', 'numeric', 'min:0'],
            'fanegas'         => ['nullable', 'numeric', 'min:0'],
            'tipo_tierra'     => ['nullable', 'string', 'max:100'],
            'anio_plantacion' => ['nullable', 'integer', 'min:1800', 'max:' . date('Y')],
            'latitud'         => ['nullable', 'numeric', 'between:-90,90'],
            'longitud'        => ['nullable', 'numeric', 'between:-180,180'],
            'via'             => ['nullable', 'string', 'max:200'],
            'localidad'       => ['nullable', 'string', 'max:100'],
            'municipio'       => ['nullable', 'string', 'max:100'],
            'provincia'       => ['nullable', 'string', 'max:100'],
            'codigo_postal'   => ['nullable', 'string', 'max:10'],
            'perimetro'       => ['nullable', 'array'],
            'perimetro.*'     => ['array', 'size:2'],
            'perimetro.*.*'   => ['numeric'],
        ];
    }
}
