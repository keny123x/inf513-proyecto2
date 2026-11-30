<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TipoVoto extends Model
{
    protected $table = 'tipo_voto';
    protected $primaryKey = 'id_tipo_voto';
    public $timestamps = false;
    protected $guarded = [];
}
