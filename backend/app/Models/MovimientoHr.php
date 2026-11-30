<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MovimientoHr extends Model
{
    protected $table = 'movimiento_hr';
    protected $primaryKey = 'id_movimiento_hr';
    public $timestamps = false;
    protected $guarded = [];
}
