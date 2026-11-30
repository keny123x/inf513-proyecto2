<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocVinculados extends Model
{
    protected $table = 'doc_vinculados';
    protected $primaryKey = 'id_doc_vinculado';
    public $timestamps = false;
    protected $guarded = [];
}
