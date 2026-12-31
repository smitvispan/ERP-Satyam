<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn ($t) => $t->string('role')->default('Employee'));
        Schema::create('entries', function ($t) {
            $t->id();
            $t->string('area');
            $t->string('ref');
            $t->string('title');
            $t->integer('qty');
            $t->date('day');
            $t->date('until')->nullable();
            $t->text('notes')->nullable();
            $t->foreignId('owner')->constrained('users');
            $t->string('status');
            $t->timestamps();
            $t->unique(['area', 'ref']);
        });
        Schema::create('history', function ($t) {
            $t->id();
            $t->foreignId('entry_id')->constrained('entries');
            $t->foreignId('user_id')->constrained();
            $t->string('action');
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('history');
        Schema::dropIfExists('entries');
        Schema::table('users', fn ($t) => $t->dropColumn('role'));
    }
};
