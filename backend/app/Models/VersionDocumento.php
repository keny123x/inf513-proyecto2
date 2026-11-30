<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VersionDocumento extends Model
{
    protected $table = 'version_documento';
    protected $primaryKey = 'id_version_documento';
    public $timestamps = false;
    protected $guarded = [];
}
