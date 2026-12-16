<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Produccion extends Model
{
    protected $table = 'producciones';

    protected $fillable = [
        'parcela_id',
        'campana',
        'kg',
        'fecha_recogida',
        'notas',
    ];

    protected $casts = [
        'fecha_recogida' => 'date',
        'kg'             => 'decimal:2',
    ];

    public function parcela(): BelongsTo
    {
        return $this->belongsTo(Parcela::class);
    }
}
