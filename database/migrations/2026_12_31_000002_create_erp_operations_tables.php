<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('erp_items', function (Blueprint $table): void {
            $table->id();
            $table->string('item_code', 60)->unique();
            $table->string('name', 140);
            $table->string('frame_size', 60)->nullable();
            $table->string('material_grade', 60)->nullable();
            $table->decimal('casting_weight_kg', 10, 3)->default(0);
            $table->decimal('machining_weight_kg', 10, 3)->default(0);
            $table->string('uom', 20)->default('pcs');
            $table->string('hsn_code', 20)->nullable();
            $table->string('drawing_no', 80)->nullable();
            $table->string('revision_no', 20)->default('00');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('erp_customer_aliases', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('item_id')->constrained('erp_items')->cascadeOnDelete();
            $table->string('customer_name', 140);
            $table->string('customer_part_code', 60);
            $table->timestamps();
            $table->unique(['customer_name', 'customer_part_code']);
        });

        Schema::create('erp_machines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('plant_id')->constrained('plants');
            $table->string('code', 40)->unique();
            $table->string('name', 120);
            $table->string('machine_type', 60);
            $table->string('capacity', 60)->nullable();
            $table->string('status', 30)->default('Active');
            $table->timestamps();
        });

        Schema::create('erp_instruments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('plant_id')->constrained('plants');
            $table->string('unique_no', 60)->unique();
            $table->string('name', 140);
            $table->string('range_spec', 80)->nullable();
            $table->string('least_count', 40)->nullable();
            $table->integer('calibration_freq_days')->default(365);
            $table->date('last_cal_date')->nullable();
            $table->date('next_due_date')->nullable()->index();
            $table->string('status', 30)->default('Active');
            $table->timestamps();
        });

        Schema::create('erp_defect_types', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 100);
            $table->string('stage', 30)->default('Foundry');
            $table->timestamps();
        });

        Schema::create('erp_stock_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('plant_id')->constrained('plants');
            $table->foreignId('item_id')->constrained('erp_items');
            $table->string('location_stage', 30)->index();
            $table->string('direction', 10);
            $table->integer('qty');
            $table->string('reference_no', 60)->nullable()->index();
            $table->string('source_type', 40)->nullable();
            $table->string('remarks', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('erp_heat_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('plant_id')->constrained('plants');
            $table->foreignId('item_id')->constrained('erp_items');
            $table->string('heat_no', 60)->unique();
            $table->string('furnace', 60);
            $table->date('heat_date');
            $table->string('shift', 20)->default('Day');
            $table->string('material_grade', 60);
            $table->decimal('charge_weight_kg', 12, 3)->default(0);
            $table->integer('tapping_temp')->nullable();
            $table->string('lab_status', 30)->default('Pending');
            $table->integer('poured_qty')->default(0);
            $table->integer('good_qty')->default(0);
            $table->integer('rejected_qty')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('erp_job_cards', function (Blueprint $table): void {
            $table->id();
            $table->string('job_no', 60)->unique();
            $table->foreignId('heat_record_id')->nullable()->constrained('erp_heat_records')->nullOnDelete();
            $table->foreignId('machine_id')->constrained('erp_machines');
            $table->foreignId('item_id')->constrained('erp_items');
            $table->date('job_date');
            $table->string('shift', 20)->default('Day');
            $table->string('operation_type', 10)->default('F');
            $table->decimal('cycle_time_min', 8, 2)->default(0);
            $table->integer('std_qty')->default(0);
            $table->integer('actual_qty')->default(0);
            $table->integer('rework_qty')->default(0);
            $table->integer('cr_qty')->default(0);
            $table->integer('mr_qty')->default(0);
            $table->decimal('downtime_hrs', 6, 2)->default(0);
            $table->string('remarks', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('erp_rejections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('item_id')->constrained('erp_items');
            $table->foreignId('heat_record_id')->nullable()->constrained('erp_heat_records')->nullOnDelete();
            $table->foreignId('defect_type_id')->constrained('erp_defect_types');
            $table->date('rejection_date');
            $table->string('stage', 30)->default('Foundry');
            $table->integer('prod_qty');
            $table->integer('rej_qty');
            $table->integer('ok_qty');
            $table->decimal('rej_pct', 6, 2)->default(0);
            $table->decimal('rej_weight_kg', 12, 3)->default(0);
            $table->string('remarks', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('erp_import_batches', function (Blueprint $table): void {
            $table->id();
            $table->string('module', 60);
            $table->string('file_name', 200);
            $table->integer('total_rows')->default(0);
            $table->integer('imported_rows')->default(0);
            $table->integer('skipped_rows')->default(0);
            $table->integer('failed_rows')->default(0);
            $table->json('errors_json')->nullable();
            $table->foreignId('imported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('erp_import_batches');
        Schema::dropIfExists('erp_rejections');
        Schema::dropIfExists('erp_job_cards');
        Schema::dropIfExists('erp_heat_records');
        Schema::dropIfExists('erp_stock_movements');
        Schema::dropIfExists('erp_defect_types');
        Schema::dropIfExists('erp_instruments');
        Schema::dropIfExists('erp_machines');
        Schema::dropIfExists('erp_customer_aliases');
        Schema::dropIfExists('erp_items');
    }
};
