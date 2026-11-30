<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Directiva extends Model
{
    protected $table = 'directiva';
    protected $primaryKey = 'id_directiva';
    public $timestamps = false;
    protected $guarded = [];
}
