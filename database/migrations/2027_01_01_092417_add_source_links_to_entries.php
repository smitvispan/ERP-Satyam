<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('entries', function (Blueprint $table): void {
            $table->foreignId('source_id')->nullable()->constrained('entries')->restrictOnDelete();
            $table->uuid('order_group')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('entries', function (Blueprint $table): void {
            $table->dropColumn('order_group');
            $table->dropConstrainedForeignId('source_id');
        });
    }
};
