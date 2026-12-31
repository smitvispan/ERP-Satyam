<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ErpPermission extends Model
{
    protected $fillable = [
        'key',
        'module',
        'label',
    ];

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(ErpRole::class, 'erp_role_permission', 'erp_permission_id', 'erp_role_id');
    }
}
