<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Recurrente extends Model
{
    protected $fillable = ['parcela_id', 'cada_dias', 'activo', 'proxima_fecha', 'aviso_desde', 'plantilla'];

    protected $casts = [
        'cada_dias'     => 'integer',
        'activo'        => 'boolean',
        'proxima_fecha' => 'date',
        'aviso_desde'   => 'date',
        'plantilla'     => 'array',
    ];

    public function parcela(): BelongsTo
    {
        return $this->belongsTo(Parcela::class);
    }

    public function tratamientos(): HasMany
    {
        return $this->hasMany(Tratamiento::class);
    }
}
