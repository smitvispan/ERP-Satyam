<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ErpItem extends Model
{
    protected $fillable = [
        'item_code',
        'name',
        'frame_size',
        'material_grade',
        'casting_weight_kg',
        'machining_weight_kg',
        'uom',
        'hsn_code',
        'drawing_no',
        'revision_no',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'casting_weight_kg' => 'decimal:3',
            'machining_weight_kg' => 'decimal:3',
            'is_active' => 'boolean',
        ];
    }

    public function aliases(): HasMany
    {
        return $this->hasMany(ErpCustomerAlias::class, 'item_id');
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(ErpStockMovement::class, 'item_id');
    }
}
