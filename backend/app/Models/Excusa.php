<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Excusa extends Model
{
    protected $table = 'excusa';
    protected $primaryKey = 'id_excusa';
    public $timestamps = false;
    protected $guarded = [];
}
