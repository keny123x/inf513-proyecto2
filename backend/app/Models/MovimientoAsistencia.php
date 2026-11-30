<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MovimientoAsistencia extends Model
{
    protected $table = 'movimiento_asistencia';
    protected $primaryKey = 'id_movimiento_asistencia';
    public $timestamps = false;
    protected $guarded = [];
}
