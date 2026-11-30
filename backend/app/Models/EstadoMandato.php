<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EstadoMandato extends Model
{
    protected $table = 'estado_mandato';
    protected $primaryKey = 'id_estado_mandato';
    public $timestamps = false;
    protected $guarded = [];
}
