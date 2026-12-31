<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ErpInstrument extends Model
{
    protected $fillable = [
        'plant_id',
        'unique_no',
        'name',
        'range_spec',
        'least_count',
        'calibration_freq_days',
        'last_cal_date',
        'next_due_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'last_cal_date' => 'date',
            'next_due_date' => 'date',
        ];
    }

    public function plant(): BelongsTo
    {
        return $this->belongsTo(Plant::class);
    }
}
