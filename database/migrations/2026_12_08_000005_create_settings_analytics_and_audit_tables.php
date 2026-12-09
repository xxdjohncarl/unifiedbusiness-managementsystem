<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table): void {
            $table->id();
            $table->string('expense_number', 60)->unique();
            $table->string('category', 80);
            $table->string('description');
            $table->decimal('amount', 14, 2);
            $table->date('incurred_on');
            $table->string('supplier_name')->nullable();
            $table->string('status', 40)->default('approved');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['incurred_on', 'category']);
        });

        Schema::create('payroll_rules', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 80);
            $table->string('name');
            $table->string('calculation_type', 40);
            $table->decimal('rate', 12, 6)->nullable();
            $table->decimal('fixed_amount', 14, 2)->nullable();
            $table->decimal('salary_ceiling', 14, 2)->nullable();
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['code', 'effective_from']);
        });

        Schema::create('system_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('group', 80);
            $table->string('key', 120)->unique();
            $table->json('value')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('group');
        });

        Schema::create('forecasts', function (Blueprint $table): void {
            $table->id();
            $table->string('forecast_type', 60);
            $table->string('granularity', 30);
            $table->string('scope_key', 120)->nullable();
            $table->date('history_starts_on')->nullable();
            $table->date('history_ends_on')->nullable();
            $table->date('forecast_starts_on');
            $table->date('forecast_ends_on');
            $table->string('algorithm', 120);
            $table->decimal('confidence', 5, 2)->nullable();
            $table->text('limitations')->nullable();
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('generated_at');
            $table->timestamps();
            $table->index(['forecast_type', 'forecast_starts_on']);
        });

        Schema::create('forecast_details', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('forecast_id')->constrained()->cascadeOnDelete();
            $table->date('forecast_date');
            $table->decimal('predicted_value', 16, 2);
            $table->decimal('lower_bound', 16, 2)->nullable();
            $table->decimal('upper_bound', 16, 2)->nullable();
            $table->decimal('actual_value', 16, 2)->nullable();
            $table->timestamps();
            $table->unique(['forecast_id', 'forecast_date']);
        });

        Schema::create('analytics_insights', function (Blueprint $table): void {
            $table->id();
            $table->string('insight_type', 60);
            $table->string('title');
            $table->text('description');
            $table->text('recommended_action')->nullable();
            $table->decimal('confidence', 5, 2)->nullable();
            $table->json('evidence')->nullable();
            $table->string('status', 30)->default('active');
            $table->timestamp('generated_at');
            $table->timestamps();
            $table->index(['insight_type', 'generated_at']);
        });

        Schema::create('activity_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 120);
            $table->string('subject_type', 120)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('details')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();
            $table->index(['subject_type', 'subject_id']);
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('login_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('email')->index();
            $table->boolean('successful');
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_histories');
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('analytics_insights');
        Schema::dropIfExists('forecast_details');
        Schema::dropIfExists('forecasts');
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('payroll_rules');
        Schema::dropIfExists('expenses');
    }
};
