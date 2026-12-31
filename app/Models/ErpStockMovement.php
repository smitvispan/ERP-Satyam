<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ErpStockMovement extends Model
{
    protected $fillable = [
        'plant_id',
        'item_id',
        'location_stage',
        'direction',
        'qty',
        'reference_no',
        'source_type',
        'remarks',
        'created_by',
    ];

    public function plant(): BelongsTo
    {
        return $this->belongsTo(Plant::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ErpItem::class, 'item_id');
    }
}
