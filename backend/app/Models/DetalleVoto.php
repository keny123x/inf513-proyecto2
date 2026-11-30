<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetalleVoto extends Model
{
    protected $table = 'detalle_voto';
    protected $primaryKey = 'id_detalle_voto';
    public $timestamps = false;
    protected $guarded = [];
}
