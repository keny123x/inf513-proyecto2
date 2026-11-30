<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ObservacionHr extends Model
{
    protected $table = 'observacion_hr';
    protected $primaryKey = 'id_observacion_hr';
    public $timestamps = false;
    protected $guarded = [];
}
