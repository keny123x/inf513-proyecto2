<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EstadoEmision extends Model
{
    protected $table = 'estado_emision';
    protected $primaryKey = 'id_estado_emision';
    public $timestamps = false;
    protected $guarded = [];
}
