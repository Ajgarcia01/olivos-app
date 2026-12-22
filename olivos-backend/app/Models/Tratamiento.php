<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tratamiento extends Model
{
    protected $fillable = [
        'parcela_id',
        'tipo',
        'productos',
        'fecha',
        'coste',
        'notas',
        'responsable',
        'tiempo_dedicado',
        'recordatorio_activo',
        'frecuencia',
        'proxima_fecha',
        'avisar_dia_antes',
        'recurrente_id',
        'fecha_prevista',
    ];

    protected $casts = [
        'fecha'                => 'date',
        'coste'                => 'decimal:2',
        'productos'            => 'array',
        'tiempo_dedicado'      => 'float',
        'recordatorio_activo'  => 'boolean',
        'proxima_fecha'        => 'date',
        'avisar_dia_antes'     => 'boolean',
        'fecha_prevista'       => 'date',
    ];

    public function parcela(): BelongsTo
    {
        return $this->belongsTo(Parcela::class);
    }
}
