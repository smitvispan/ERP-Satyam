<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plant extends Model
{
    protected $fillable = [
        'code',
        'name',
        'location',
        'address',
        'gstin',
        'pan',
        'is_external_jobworker',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_external_jobworker' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
