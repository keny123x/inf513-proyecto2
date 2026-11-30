<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ControlEmisionVoto extends Model
{
    protected $table = 'control_emision_voto';
    protected $primaryKey = 'id_control_emision_voto';
    public $timestamps = false;
    protected $guarded = [];
}
