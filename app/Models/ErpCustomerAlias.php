<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ErpCustomerAlias extends Model
{
    protected $fillable = [
        'item_id',
        'customer_name',
        'customer_part_code',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(ErpItem::class, 'item_id');
    }
}
