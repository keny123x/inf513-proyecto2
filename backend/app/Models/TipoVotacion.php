<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TipoVotacion extends Model
{
    protected $table = 'tipo_votacion';
    protected $primaryKey = 'id_tipo_votacion';
    public $timestamps = false;
    protected $guarded = [];
}
