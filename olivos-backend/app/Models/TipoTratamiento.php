<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TipoTratamiento extends Model
{
    protected $table = 'tipos_tratamiento';

    protected $fillable = [
        'nombre',
    ];
}
