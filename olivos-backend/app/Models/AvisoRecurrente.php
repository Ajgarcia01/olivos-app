<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AvisoRecurrente extends Model
{
    protected $table = 'avisos_recurrentes';

    protected $fillable = ['recurrente_id', 'user_id', 'canal', 'paso'];
}
