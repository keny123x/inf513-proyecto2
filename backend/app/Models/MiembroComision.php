<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MiembroComision extends Model
{
    protected $table = 'miembro_comision';
    protected $primaryKey = 'id_miembro_comision';
    public $timestamps = false;
    protected $guarded = [];
}
