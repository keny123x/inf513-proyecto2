<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TipoSesion extends Model
{
    protected $table = 'tipo_sesion';
    protected $primaryKey = 'id_tipo_sesion';
    public $timestamps = false;
    protected $guarded = [];
}
