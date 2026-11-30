<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MiembroDirectiva extends Model
{
    protected $table = 'miembro_directiva';
    protected $primaryKey = 'id_miembro_directiva';
    public $timestamps = false;
    protected $guarded = [];
}
