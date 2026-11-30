<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Convocatoria extends Model
{
    protected $table = 'convocatoria';
    protected $primaryKey = 'id_convocatoria';
    public $timestamps = false;
    protected $guarded = [];
}
