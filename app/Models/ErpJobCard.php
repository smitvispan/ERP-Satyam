<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ErpJobCard extends Model
{
    protected $fillable = [
        'job_no',
        'heat_record_id',
        'machine_id',
        'item_id',
        'job_date',
        'shift',
        'operation_type',
        'cycle_time_min',
        'std_qty',
        'actual_qty',
        'rework_qty',
        'cr_qty',
        'mr_qty',
        'downtime_hrs',
        'remarks',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'job_date' => 'date',
            'cycle_time_min' => 'decimal:2',
            'downtime_hrs' => 'decimal:2',
        ];
    }

    public function heat(): BelongsTo
    {
        return $this->belongsTo(ErpHeatRecord::class, 'heat_record_id');
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(ErpMachine::class, 'machine_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ErpItem::class, 'item_id');
    }
}
