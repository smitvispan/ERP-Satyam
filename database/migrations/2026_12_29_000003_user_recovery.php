<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn ($t) => $t->string('recovery_hash')->nullable());
    }

    public function down(): void
    {
        Schema::table('users', fn ($t) => $t->dropColumn('recovery_hash'));
    }
};
