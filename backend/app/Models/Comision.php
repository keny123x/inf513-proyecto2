<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Comision extends Model
{
    protected $table = 'comision';
    protected $primaryKey = 'id_comision';
    public $timestamps = false;
    protected $guarded = [];
}
