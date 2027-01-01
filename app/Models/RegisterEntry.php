<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

abstract class RegisterEntry extends Model
{
    use SoftDeletes;

    protected $table = 'entries';

    protected function casts(): array
    {
        return ['details' => 'array'];
    }

    public static function records(): Builder
    {
        $query = static::query()->where('area', static::AREA);
        if (auth()->user()?->role !== 'Admin') {
            $query->where('plant_id', auth()->user()?->plant_id);
        }

        return $query;
    }
}
