<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProduccionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'parcela_id'     => $this->parcela_id,
            'campana'        => $this->campana,
            'kg'             => $this->kg,
            'fecha_recogida' => $this->fecha_recogida?->toDateString(),
            'notas'          => $this->notas,
            'parcela'        => new ParcelaResource($this->whenLoaded('parcela')),
            'created_at'     => $this->created_at->toDateString(),
        ];
    }
}
