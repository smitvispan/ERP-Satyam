<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ErpRejection extends Model
{
    protected $fillable = [
        'item_id',
        'heat_record_id',
        'defect_type_id',
        'rejection_date',
        'stage',
        'prod_qty',
        'rej_qty',
        'ok_qty',
        'rej_pct',
        'rej_weight_kg',
        'remarks',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'rejection_date' => 'date',
            'rej_pct' => 'decimal:2',
            'rej_weight_kg' => 'decimal:3',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ErpItem::class, 'item_id');
    }

    public function heat(): BelongsTo
    {
        return $this->belongsTo(ErpHeatRecord::class, 'heat_record_id');
    }

    public function defect(): BelongsTo
    {
        return $this->belongsTo(ErpDefectType::class, 'defect_type_id');
    }
}
