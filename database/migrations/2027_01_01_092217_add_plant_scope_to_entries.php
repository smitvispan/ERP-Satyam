<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('entries', function (Blueprint $table): void {
            $table->foreignId('plant_id')->nullable()->constrained('plants')->restrictOnDelete();
            $table->index(['plant_id', 'area', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('entries', function (Blueprint $table): void {
            $table->dropIndex(['plant_id', 'area', 'status']);
            $table->dropConstrainedForeignId('plant_id');
        });
    }
};
