<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Correspondencia extends Model
{
    protected $table = 'correspondencia';
    protected $primaryKey = 'id_correspondencia';
    public $timestamps = false;
    protected $guarded = [];
}
