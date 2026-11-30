<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PuntoOrdenDia extends Model
{
    protected $table = 'punto_orden_dia';
    protected $primaryKey = 'id_punto_orden_dia';
    public $timestamps = false;
    protected $guarded = [];
}
