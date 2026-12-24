<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RecurrenteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $ultima = $this->tratamientos()->max('fecha');

        return [
            'id'            => $this->id,
            'parcela_id'    => $this->parcela_id,
            'parcela'       => new ParcelaResource($this->whenLoaded('parcela')),
            'cada_dias'     => $this->cada_dias,
            'activo'        => $this->activo,
            'proxima_fecha' => $this->proxima_fecha->toDateString(),
            'aviso_desde'   => $this->aviso_desde->toDateString(),
            'plantilla'     => $this->plantilla,
            'ultima_fecha'  => $ultima ? substr($ultima, 0, 10) : null,
        ];
    }
}
