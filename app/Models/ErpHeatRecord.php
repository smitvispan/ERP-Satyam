<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ErpHeatRecord extends Model
{
    protected $fillable = [
        'plant_id',
        'item_id',
        'heat_no',
        'furnace',
        'heat_date',
        'shift',
        'material_grade',
        'charge_weight_kg',
        'tapping_temp',
        'lab_status',
        'poured_qty',
        'good_qty',
        'rejected_qty',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'heat_date' => 'date',
            'charge_weight_kg' => 'decimal:3',
        ];
    }

    public function plant(): BelongsTo
    {
        return $this->belongsTo(Plant::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ErpItem::class, 'item_id');
    }
}
