<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MandatoConsejero extends Model
{
    protected $table = 'mandato_consejero';
    protected $primaryKey = 'id_mandato';
    public $timestamps = false;
    protected $guarded = [];
}
