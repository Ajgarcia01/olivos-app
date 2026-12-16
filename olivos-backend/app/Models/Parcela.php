<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Parcela extends Model
{
    protected $fillable = [
        'nombre',
        'descripcion',
        'hectareas',
        'fanegas',
        'tipo_tierra',
        'anio_plantacion',
        'latitud',
        'longitud',
        'via',
        'localidad',
        'municipio',
        'provincia',
        'codigo_postal',
        'perimetro',
    ];

    protected $casts = [
        'hectareas'       => 'decimal:2',
        'fanegas'         => 'decimal:2',
        'anio_plantacion' => 'integer',
        'latitud'         => 'float',
        'longitud'        => 'float',
        'perimetro'       => 'array',
    ];

    public function tratamientos(): HasMany
    {
        return $this->hasMany(Tratamiento::class);
    }

    public function producciones(): HasMany
    {
        return $this->hasMany(Produccion::class);
    }
}
