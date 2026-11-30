<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EstadoActa extends Model
{
    protected $table = 'estado_acta';
    protected $primaryKey = 'id_estado_acta';
    public $timestamps = false;
    protected $guarded = [];
}
