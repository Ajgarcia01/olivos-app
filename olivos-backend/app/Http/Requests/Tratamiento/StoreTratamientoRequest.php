<?php

namespace App\Http\Requests\Tratamiento;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTratamientoRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'parcela_id'             => ['required', 'integer', 'exists:parcelas,id'],
            'tipo'                   => ['required', 'string', Rule::exists('tipos_tratamiento', 'nombre')],
            'productos'              => ['nullable', 'array'],
            'productos.*.nombre'     => ['required', 'string', 'max:150'],
            'productos.*.dosis'      => ['nullable', 'string', 'max:100'],
            'productos.*.producto_id'=> ['nullable', 'integer', 'exists:productos,id'],
            'fecha'                  => ['required', 'date'],
            'coste'                  => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'notas'                  => ['nullable', 'string'],
            'responsable'            => ['nullable', 'string', 'max:100'],
            'tiempo_dedicado'        => ['nullable', 'numeric', 'min:0'],
            'recordatorio_activo'    => ['boolean'],
            'frecuencia'             => ['nullable', 'string', Rule::in(['semanal', 'quincenal', 'mensual', 'trimestral', 'anual'])],
            'proxima_fecha'          => ['nullable', 'date'],
            'avisar_dia_antes'       => ['boolean'],
            // Para recuperar un tratamiento borrado de una serie
            'recurrente_id'          => ['nullable', 'integer',
                Rule::exists('recurrentes', 'id')->where('parcela_id', $this->integer('parcela_id'))],
            'fecha_prevista'         => ['nullable', 'date'],
        ];
    }
}
