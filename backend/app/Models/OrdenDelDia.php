<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrdenDelDia extends Model
{
    protected $table = 'orden_del_dia';
    protected $primaryKey = 'id_orden_del_dia';
    public $timestamps = false;
    protected $guarded = [];
}
