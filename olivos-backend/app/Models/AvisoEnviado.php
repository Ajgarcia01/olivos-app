<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AvisoEnviado extends Model
{
    protected $table = 'avisos_enviados';

    protected $fillable = ['tratamiento_id', 'user_id', 'canal', 'fecha'];

    protected $casts = ['fecha' => 'date'];
}
