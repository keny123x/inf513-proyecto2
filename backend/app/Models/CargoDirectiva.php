<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CargoDirectiva extends Model
{
    protected $table = 'cargo_directiva';
    protected $primaryKey = 'id_cargo_directiva';
    public $timestamps = false;
    protected $guarded = [];
}
