<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Consejero extends Model
{
    protected $table = 'consejero';
    protected $primaryKey = 'id_consejero';
    public $timestamps = false;
    protected $guarded = [];
}
