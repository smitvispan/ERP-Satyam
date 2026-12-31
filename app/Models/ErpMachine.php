<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ErpMachine extends Model
{
    protected $fillable = [
        'plant_id',
        'code',
        'name',
        'machine_type',
        'capacity',
        'status',
    ];

    public function plant(): BelongsTo
    {
        return $this->belongsTo(Plant::class);
    }
}
