<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class PlantScope
{
    public static function entries(bool $alias = false): Builder
    {
        $q = DB::table($alias ? 'entries as e' : 'entries');
        $user = auth()->user();
        if ($user?->role !== 'Admin') {
            $q->where($alias ? 'e.plant_id' : 'plant_id', $user?->plant_id);
        }

        return $q;
    }

    public static function assigned(): ?int
    {
        $u = auth()->user();

        return $u?->role === 'Admin' ? null : $u?->plant_id;
    }
}
