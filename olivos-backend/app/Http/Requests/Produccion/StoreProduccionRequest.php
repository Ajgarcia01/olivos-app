<?php

namespace App\Http\Requests\Produccion;

use Illuminate\Foundation\Http\FormRequest;

class StoreProduccionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'parcela_id'     => ['required', 'integer', 'exists:parcelas,id'],
            'campana'        => ['required', 'string', 'max:20'],
            'kg'             => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'fecha_recogida' => ['nullable', 'date'],
            'notas'          => ['nullable', 'string'],
        ];
    }
}
