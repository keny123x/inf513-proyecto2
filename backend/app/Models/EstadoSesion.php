<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EstadoSesion extends Model
{
    protected $table = 'estado_sesion';
    protected $primaryKey = 'id_estado_sesion';
    public $timestamps = false;
    protected $guarded = [];
}
