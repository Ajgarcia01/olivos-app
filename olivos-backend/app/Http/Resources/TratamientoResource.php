<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TratamientoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'parcela_id'      => $this->parcela_id,
            'tipo'            => $this->tipo,
            'productos'       => $this->productos ?? [],
            'fecha'           => $this->fecha->toDateString(),
            'coste'           => $this->coste,
            'notas'           => $this->notas,
            'responsable'          => $this->responsable,
            'tiempo_dedicado'      => $this->tiempo_dedicado,
            'recordatorio_activo'  => (bool) $this->recordatorio_activo,
            'frecuencia'           => $this->frecuencia,
            'proxima_fecha'        => $this->proxima_fecha?->toDateString(),
            'avisar_dia_antes'     => (bool) $this->avisar_dia_antes,
            'recurrente_id'        => $this->recurrente_id,
            'fecha_prevista'       => $this->fecha_prevista?->toDateString(),
            'parcela'              => new ParcelaResource($this->whenLoaded('parcela')),
            'created_at'           => $this->created_at->toDateString(),
        ];
    }
}
