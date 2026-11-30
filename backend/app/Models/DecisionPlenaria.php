<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DecisionPlenaria extends Model
{
    protected $table = 'decision_plenaria';
    protected $primaryKey = 'id_decision_plenaria';
    public $timestamps = false;
    protected $guarded = [];
}
