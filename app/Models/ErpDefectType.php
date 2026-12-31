<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ErpDefectType extends Model
{
    protected $fillable = [
        'code',
        'name',
        'stage',
    ];
}
