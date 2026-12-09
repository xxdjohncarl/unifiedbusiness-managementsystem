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
            $table->string('customer_number', 60)->unique();
            $table->string('name');
            $table->string('email')->nullable()->index();
            $table->string('phone', 40)->nullable()->index();
            $table->text('address')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('services', function (Blueprint $table): void {
            $table->id();
            $table->string('service_code', 60)->unique();
            $table->string('name');
            $table->string('category', 80);
            $table->text('description')->nullable();
            $table->decimal('default_price', 14, 2)->default(0);
            $table->unsignedSmallInteger('estimated_minutes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['category', 'is_active']);
        });

        Schema::create('sales', function (Blueprint $table): void {
            $table->id();
            $table->string('sale_number', 60)->unique();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('cashier_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 40)->default('completed');
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('discount_amount', 14, 2)->default(0);
            $table->decimal('tax_amount', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);
            $table->string('payment_status', 40)->default('unpaid');
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['status', 'completed_at']);
            $table->index(['customer_id', 'completed_at']);
        });

        Schema::create('sale_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->string('item_type', 20);
            $table->foreignId('product_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('service_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('description');
            $table->decimal('quantity', 14, 3);
            $table->decimal('unit_price', 14, 2);
            $table->decimal('unit_cost', 14, 2)->default(0);
            $table->decimal('discount_amount', 14, 2)->default(0);
            $table->decimal('line_total', 14, 2);
            $table->timestamps();
            $table->index(['item_type', 'sale_id']);
        });

        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sale_id')->constrained()->restrictOnDelete();
            $table->string('method', 40);
            $table->decimal('amount', 14, 2);
            $table->string('reference_number', 120)->nullable();
            $table->string('status', 40)->default('completed');
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->index(['method', 'paid_at']);
        });

        Schema::create('service_jobs', function (Blueprint $table): void {
            $table->id();
            $table->string('job_number', 60)->unique();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('sale_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_contact', 40)->nullable();
            $table->string('device_type', 80);
            $table->string('device_brand', 100)->nullable();
            $table->string('device_model', 120)->nullable();
            $table->string('serial_number', 120)->nullable();
            $table->text('reported_problem');
            $table->text('requested_service')->nullable();
            $table->decimal('service_price', 14, 2)->default(0);
            $table->timestamp('expected_completion_at')->nullable();
            $table->string('status', 40)->default('pending');
            $table->string('payment_status', 40)->default('unpaid');
            $table->text('service_notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'expected_completion_at']);
            $table->index(['customer_id', 'created_at']);
        });

        Schema::create('service_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('service_job_id')->constrained()->cascadeOnDelete();
            $table->foreignId('technician_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at');
            $table->timestamp('ended_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['technician_id', 'ended_at']);
        });

        Schema::create('service_job_updates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('service_job_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 40)->nullable();
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['service_job_id', 'created_at']);
        });

        Schema::create('service_parts_used', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('service_job_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('inventory_movement_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('quantity', 14, 3);
            $table->decimal('unit_cost', 14, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_parts_used');
        Schema::dropIfExists('service_job_updates');
        Schema::dropIfExists('service_assignments');
        Schema::dropIfExists('service_jobs');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('sale_items');
        Schema::dropIfExists('sales');
        Schema::dropIfExists('services');
        Schema::dropIfExists('customers');
    }
};
