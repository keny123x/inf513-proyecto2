<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AsignacionRol extends Model
{
    protected $table = 'asignacion_rol';
    protected $primaryKey = 'id_asignacion_rol';
    public $timestamps = false;
    protected $guarded = [];
}
