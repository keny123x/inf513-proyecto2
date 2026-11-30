<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HabilitacionSuplente extends Model
{
    protected $table = 'habilitacion_suplente';
    protected $primaryKey = 'id_habilitacion_suplente';
    public $timestamps = false;
    protected $guarded = [];
}
