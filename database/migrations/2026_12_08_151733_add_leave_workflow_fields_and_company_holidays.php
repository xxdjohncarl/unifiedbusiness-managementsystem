<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table): void {
            $table->foreignId('manager_user_id')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
        });

        Schema::table('leave_requests', function (Blueprint $table): void {
            $table->json('requested_days_by_year')->nullable()->after('requested_days');
            $table->foreignId('manager_reviewed_by')->nullable()->after('reviewed_by')->constrained('users')->nullOnDelete();
            $table->timestamp('manager_reviewed_at')->nullable()->after('manager_reviewed_by');
            $table->text('manager_review_notes')->nullable()->after('manager_reviewed_at');
            $table->foreignId('hr_reviewed_by')->nullable()->after('manager_review_notes')->constrained('users')->nullOnDelete();
            $table->timestamp('hr_reviewed_at')->nullable()->after('hr_reviewed_by');
            $table->text('hr_review_notes')->nullable()->after('hr_reviewed_at');
            $table->index(['employee_id', 'leave_type_id', 'status']);
        });

        Schema::table('leave_types', function (Blueprint $table): void {
            $table->boolean('is_paid')->default(false)->change();
        });

        Schema::create('leave_holidays', function (Blueprint $table): void {
            $table->id();
            $table->date('holiday_date')->unique();
            $table->string('name', 160);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_holidays');

        Schema::table('leave_types', function (Blueprint $table): void {
            $table->boolean('is_paid')->default(true)->change();
        });

        Schema::table('leave_requests', function (Blueprint $table): void {
            $table->dropIndex(['employee_id', 'leave_type_id', 'status']);
            $table->dropConstrainedForeignId('hr_reviewed_by');
            $table->dropConstrainedForeignId('manager_reviewed_by');
            $table->dropColumn([
                'requested_days_by_year',
                'manager_reviewed_at',
                'manager_review_notes',
                'hr_reviewed_at',
                'hr_review_notes',
            ]);
        });

        Schema::table('employees', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('manager_user_id');
        });
    }
};
