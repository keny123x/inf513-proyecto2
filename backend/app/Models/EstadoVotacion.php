<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EstadoVotacion extends Model
{
    protected $table = 'estado_votacion';
    protected $primaryKey = 'id_estado_votacion';
    public $timestamps = false;
    protected $guarded = [];
}
