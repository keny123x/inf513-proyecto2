<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PuntoHr extends Model
{
    protected $table = 'punto_hr';
    protected $primaryKey = 'id_punto_hr';
    public $timestamps = false;
    protected $guarded = [];
}
