<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Acta extends Model
{
    protected $table = 'acta';
    protected $primaryKey = 'id_acta';
    public $timestamps = false;
    protected $guarded = [];
}
