<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EstadoVigencia extends Model
{
    protected $table = 'estado_vigencia';
    protected $primaryKey = 'id_estado_vigencia';
    public $timestamps = false;
    protected $guarded = [];
}
