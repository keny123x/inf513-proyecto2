<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Votacion extends Model
{
    protected $table = 'votacion';
    protected $primaryKey = 'id_votacion';
    public $timestamps = false;
    protected $guarded = [];
}
