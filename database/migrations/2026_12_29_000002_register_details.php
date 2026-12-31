<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('entries', function ($t) {
            $t->json('details')->nullable();
            $t->softDeletes();
        });
        Schema::table('users', fn ($t) => $t->softDeletes());
    }

    public function down(): void
    {
        Schema::table('entries', fn ($t) => $t->dropColumn(['details', 'deleted_at']));
        Schema::table('users', fn ($t) => $t->dropSoftDeletes());
    }
};
