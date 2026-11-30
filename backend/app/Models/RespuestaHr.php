<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RespuestaHr extends Model
{
    protected $table = 'respuesta_hr';
    protected $primaryKey = 'id_respuesta_hr';
    public $timestamps = false;
    protected $guarded = [];
}
