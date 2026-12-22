<?php

namespace App\Http\Requests\Recurrente;

use App\Http\Requests\Tratamiento\StoreTratamientoRequest;

/** Los mismos datos que un tratamiento, más cada cuánto se repite. */
class StoreRecurrenteRequest extends StoreTratamientoRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'cada_dias' => ['required', 'integer', 'between:1,365'],
        ];
    }
}
