<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 140);
            $table->string('legal_name', 180)->nullable();
            $table->string('contact_person', 120)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email', 160)->nullable();
            $table->string('gstin', 30)->nullable();
            $table->string('pan', 20)->nullable();
            $table->string('state_code', 40)->nullable();
            $table->string('billing_address', 255)->nullable();
            $table->string('shipping_address', 255)->nullable();
            $table->string('payment_terms', 80)->nullable();
            $table->string('status', 30)->default('Active');
            $table->timestamps();
        });

        Schema::create('suppliers', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 140);
            $table->string('scope_of_work', 120)->nullable();
            $table->string('contact_person', 120)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email', 160)->nullable();
            $table->string('gstin', 30)->nullable();
            $table->string('office_address', 255)->nullable();
            $table->string('factory_address', 255)->nullable();
            $table->string('payment_terms', 80)->nullable();
            $table->string('rating_grade', 5)->nullable();
            $table->string('status', 30)->default('Approved');
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->string('sku', 60)->unique();
            $table->string('name', 140);
            $table->string('drawing_no', 80)->nullable();
            $table->string('revision_no', 20)->default('00');
            $table->string('material_grade', 60)->nullable();
            $table->string('uom', 20)->default('pcs');
            $table->string('hsn_code', 20)->nullable();
            $table->decimal('casting_weight_kg', 10, 3)->default(0);
            $table->decimal('machining_weight_kg', 10, 3)->default(0);
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->string('status', 30)->default('Active');
            $table->timestamps();
        });

        Schema::create('sales_orders', function (Blueprint $table): void {
            $table->id();
            $table->string('order_no', 60)->unique();
            $table->foreignId('plant_id')->constrained('plants');
            $table->foreignId('customer_id')->constrained('customers');
            $table->string('po_number', 80)->nullable()->index();
            $table->date('po_date')->nullable();
            $table->date('due_date')->nullable();
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->string('status', 30)->default('Open');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('sales_order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sales_order_id')->constrained('sales_orders')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products');
            $table->integer('ordered_qty');
            $table->integer('dispatched_qty')->default(0);
            $table->integer('pending_qty');
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->decimal('line_total', 14, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('purchase_orders', function (Blueprint $table): void {
            $table->id();
            $table->string('po_no', 60)->unique();
            $table->foreignId('plant_id')->constrained('plants');
            $table->foreignId('supplier_id')->constrained('suppliers');
            $table->date('po_date');
            $table->date('due_date')->nullable();
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->string('status', 30)->default('Open');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('purchase_order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('material_name', 140);
            $table->decimal('ordered_qty', 12, 3);
            $table->decimal('received_qty', 12, 3)->default(0);
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('dispatches', function (Blueprint $table): void {
            $table->id();
            $table->string('challan_no', 60)->unique();
            $table->foreignId('plant_id')->constrained('plants');
            $table->foreignId('customer_id')->constrained('customers');
            $table->foreignId('sales_order_id')->nullable()->constrained('sales_orders')->nullOnDelete();
            $table->date('dispatch_date');
            $table->string('vehicle_no', 40)->nullable();
            $table->string('transporter', 120)->nullable();
            $table->string('destination', 160)->nullable();
            $table->string('status', 30)->default('Dispatched');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('dispatch_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('dispatch_id')->constrained('dispatches')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products');
            $table->integer('qty');
            $table->decimal('weight_kg', 12, 3)->default(0);
            $table->timestamps();
        });

        Schema::create('invoices', function (Blueprint $table): void {
            $table->id();
            $table->string('invoice_no', 60)->unique();
            $table->foreignId('plant_id')->constrained('plants');
            $table->foreignId('customer_id')->constrained('customers');
            $table->foreignId('sales_order_id')->nullable()->constrained('sales_orders')->nullOnDelete();
            $table->foreignId('dispatch_id')->nullable()->constrained('dispatches')->nullOnDelete();
            $table->date('invoice_date');
            $table->date('due_date')->nullable();
            $table->date('delivery_date')->nullable();
            $table->string('payment_terms', 120)->nullable();
            $table->string('tax_mode', 20)->default('split');
            $table->unsignedBigInteger('subtotal_paise')->default(0);
            $table->unsignedBigInteger('tax_paise')->default(0);
            $table->unsignedBigInteger('grand_total_paise')->default(0);
            $table->string('status', 30)->default('Open');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('invoice_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('particulars', 140);
            $table->string('hsn_code', 20)->nullable();
            $table->integer('qty');
            $table->string('uom', 20)->default('pcs');
            $table->unsignedBigInteger('unit_price_paise')->default(0);
            $table->decimal('gst_rate', 5, 2)->default(18);
            $table->unsignedBigInteger('amount_paise')->default(0);
            $table->timestamps();
        });

        Schema::create('customer_complaints', function (Blueprint $table): void {
            $table->id();
            $table->string('complaint_no', 60)->unique();
            $table->date('receipt_date');
            $table->foreignId('customer_id')->constrained('customers');
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('batch_no', 60)->nullable();
            $table->string('complaint_type', 40)->default('Technical');
            $table->text('description');
            $table->boolean('material_return')->default(false);
            $table->boolean('is_repeated')->default(false);
            $table->string('assigned_to', 120)->nullable();
            $table->date('due_date')->nullable();
            $table->string('status', 30)->default('Open');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('capa_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('complaint_id')->constrained('customer_complaints')->cascadeOnDelete();
            $table->string('report_no', 60)->unique();
            $table->text('contingency_plan')->nullable();
            $table->text('root_cause')->nullable();
            $table->text('corrective_action')->nullable();
            $table->date('implementation_date')->nullable();
            $table->date('effective_date')->nullable();
            $table->text('effectiveness_summary')->nullable();
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('maintenance_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('ticket_no', 60)->unique();
            $table->foreignId('plant_id')->constrained('plants');
            $table->foreignId('machine_id')->nullable()->constrained('erp_machines')->nullOnDelete();
            $table->string('maintenance_type', 30)->default('Breakdown');
            $table->text('fault_description');
            $table->string('technician', 120)->nullable();
            $table->date('due_date')->nullable();
            $table->decimal('downtime_hrs', 6, 2)->default(0);
            $table->decimal('cost', 12, 2)->default(0);
            $table->string('status', 30)->default('Open');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('employees', function (Blueprint $table): void {
            $table->id();
            $table->string('employee_code', 40)->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('plant_id')->constrained('plants');
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('name', 120);
            $table->string('designation', 100)->nullable();
            $table->date('joining_date')->nullable();
            $table->string('employment_type', 40)->default('Permanent');
            $table->string('phone', 40)->nullable();
            $table->string('emergency_contact', 40)->nullable();
            $table->string('status', 30)->default('Active');
            $table->timestamps();
        });

        Schema::create('leave_types', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 80);
            $table->decimal('annual_quota', 5, 2)->default(0);
            $table->boolean('carry_forward')->default(false);
            $table->boolean('is_paid')->default(true);
            $table->timestamps();
        });

        Schema::create('leave_applications', function (Blueprint $table): void {
            $table->id();
            $table->string('sr_no', 60)->unique();
            $table->foreignId('employee_id')->constrained('employees');
            $table->foreignId('leave_type_id')->constrained('leave_types');
            $table->date('from_date');
            $table->date('to_date');
            $table->string('duration_type', 20)->default('Full');
            $table->decimal('total_days', 5, 2);
            $table->boolean('is_emergency')->default(false);
            $table->string('reliever_name', 120)->nullable();
            $table->date('expected_return')->nullable();
            $table->text('reason')->nullable();
            $table->string('status', 30)->default('Pending');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decision_at')->nullable();
            $table->timestamps();
        });

        Schema::create('leave_ledger', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees');
            $table->foreignId('leave_type_id')->constrained('leave_types');
            $table->integer('year');
            $table->decimal('delta_days', 6, 2);
            $table->string('source_type', 40);
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('remarks', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_ledger');
        Schema::dropIfExists('leave_applications');
        Schema::dropIfExists('leave_types');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('maintenance_requests');
        Schema::dropIfExists('capa_records');
        Schema::dropIfExists('customer_complaints');
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('dispatch_items');
        Schema::dropIfExists('dispatches');
        Schema::dropIfExists('purchase_order_items');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('sales_order_items');
        Schema::dropIfExists('sales_orders');
        Schema::dropIfExists('products');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('customers');
    }
};
