<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ErpImportBatch extends Model
{
    protected $fillable = [
        'module',
        'file_name',
        'total_rows',
        'imported_rows',
        'skipped_rows',
        'failed_rows',
        'errors_json',
        'imported_by',
    ];

    protected function casts(): array
    {
        return [
            'errors_json' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'imported_by');
    }
}
