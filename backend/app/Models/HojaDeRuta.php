<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HojaDeRuta extends Model
{
    protected $table = 'hoja_de_ruta';
    protected $primaryKey = 'id_hoja_ruta';
    public $timestamps = false;
    protected $guarded = [];
}
