<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plants', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 120);
            $table->string('location', 120)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('gstin', 30)->nullable();
            $table->string('pan', 20)->nullable();
            $table->boolean('is_external_jobworker')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('departments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('plant_id')->constrained('plants');
            $table->string('code', 30)->unique();
            $table->string('name', 120);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('erp_roles', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 60)->unique();
            $table->string('name', 100);
            $table->string('description', 255)->nullable();
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });

        Schema::create('erp_permissions', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 80)->unique();
            $table->string('module', 60)->index();
            $table->string('label', 120);
            $table->timestamps();
        });

        Schema::create('erp_role_permission', function (Blueprint $table): void {
            $table->foreignId('erp_role_id')->constrained('erp_roles')->cascadeOnDelete();
            $table->foreignId('erp_permission_id')->constrained('erp_permissions')->cascadeOnDelete();
            $table->primary(['erp_role_id', 'erp_permission_id']);
        });

        Schema::create('erp_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 80)->unique();
            $table->text('value')->nullable();
            $table->string('group', 40)->default('general')->index();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('module', 60)->index();
            $table->unsignedBigInteger('record_id')->nullable()->index();
            $table->string('action', 40)->index();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('plant_id')->nullable()->constrained('plants')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('plant_id');
            $table->dropConstrainedForeignId('department_id');
            $table->dropColumn(['is_active', 'last_login_at', 'last_login_ip']);
        });
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('erp_settings');
        Schema::dropIfExists('erp_role_permission');
        Schema::dropIfExists('erp_permissions');
        Schema::dropIfExists('erp_roles');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('plants');
    }
};
