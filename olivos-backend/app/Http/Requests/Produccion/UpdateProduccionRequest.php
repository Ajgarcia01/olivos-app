<?php

namespace App\Http\Requests\Produccion;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProduccionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'parcela_id'     => ['sometimes', 'integer', 'exists:parcelas,id'],
            'campana'        => ['sometimes', 'string', 'max:20'],
            'kg'             => ['sometimes', 'numeric', 'min:0', 'max:999999.99'],
            'fecha_recogida' => ['nullable', 'date'],
            'notas'          => ['nullable', 'string'],
        ];
    }
}
