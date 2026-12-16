<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ParcelaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'nombre'          => $this->nombre,
            'descripcion'     => $this->descripcion,
            'hectareas'       => $this->hectareas,
            'fanegas'         => $this->fanegas,
            'tipo_tierra'     => $this->tipo_tierra,
            'anio_plantacion' => $this->anio_plantacion,
            'latitud'         => $this->latitud,
            'longitud'        => $this->longitud,
            'via'             => $this->via,
            'localidad'       => $this->localidad,
            'municipio'       => $this->municipio,
            'provincia'       => $this->provincia,
            'codigo_postal'   => $this->codigo_postal,
            'perimetro'       => $this->perimetro,
            'created_at'      => $this->created_at->toDateString(),
        ];
    }
}
