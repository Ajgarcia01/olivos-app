<?php

namespace App\Http\Requests\Tratamiento;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTratamientoRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'parcela_id'             => ['sometimes', 'integer', 'exists:parcelas,id'],
            'tipo'                   => ['sometimes', 'string', Rule::exists('tipos_tratamiento', 'nombre')],
            'productos'              => ['nullable', 'array'],
            'productos.*.nombre'     => ['required', 'string', 'max:150'],
            'productos.*.dosis'      => ['nullable', 'string', 'max:100'],
            'productos.*.producto_id'=> ['nullable', 'integer', 'exists:productos,id'],
            'fecha'                  => ['sometimes', 'date'],
            'coste'                  => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'notas'                  => ['nullable', 'string'],
            'responsable'            => ['nullable', 'string', 'max:100'],
            'tiempo_dedicado'        => ['nullable', 'numeric', 'min:0'],
            'recordatorio_activo'    => ['sometimes', 'boolean'],
            'frecuencia'             => ['nullable', 'string', Rule::in(['semanal', 'quincenal', 'mensual', 'trimestral', 'anual'])],
            'proxima_fecha'          => ['nullable', 'date'],
            'avisar_dia_antes'       => ['sometimes', 'boolean'],
        ];
    }
}
