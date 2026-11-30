<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sesion extends Model
{
    protected $table = 'sesion';
    protected $primaryKey = 'id_sesion';
    public $timestamps = false;
    protected $guarded = [];
}
