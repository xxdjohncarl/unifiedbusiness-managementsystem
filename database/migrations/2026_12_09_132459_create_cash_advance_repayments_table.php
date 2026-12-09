<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_advance_repayments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cash_advance_id')->constrained()->restrictOnDelete();
            $table->foreignId('payroll_id')->constrained('payroll')->restrictOnDelete();
            $table->decimal('amount', 14, 2);
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at');
            $table->timestamps();
            $table->unique(['cash_advance_id', 'payroll_id']);
            $table->index(['payroll_id', 'paid_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_advance_repayments');
    }
};
