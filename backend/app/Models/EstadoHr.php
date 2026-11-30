<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EstadoHr extends Model
{
    protected $table = 'estado_hr';
    protected $primaryKey = 'id_estado_hr';
    public $timestamps = false;
    protected $guarded = [];
}
