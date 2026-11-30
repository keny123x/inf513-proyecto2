<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Despacho extends Model
{
    protected $table = 'despacho';
    protected $primaryKey = 'id_despacho';
    public $timestamps = false;
    protected $guarded = [];
}
