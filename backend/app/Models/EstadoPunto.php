<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EstadoPunto extends Model
{
    protected $table = 'estado_punto';
    protected $primaryKey = 'id_estado_punto';
    public $timestamps = false;
    protected $guarded = [];
}
