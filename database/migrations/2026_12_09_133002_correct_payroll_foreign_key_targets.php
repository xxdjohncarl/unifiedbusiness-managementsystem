<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payroll_details', function (Blueprint $table): void {
            $table->dropForeign(['payroll_id']);
            $table->foreign('payroll_id')->references('id')->on('payroll')->cascadeOnDelete();
        });

        Schema::table('cash_advances', function (Blueprint $table): void {
            $table->dropForeign(['payroll_id']);
            $table->foreign('payroll_id')->references('id')->on('payroll')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('cash_advances', function (Blueprint $table): void {
            $table->dropForeign(['payroll_id']);
        });

        Schema::table('payroll_details', function (Blueprint $table): void {
            $table->dropForeign(['payroll_id']);
        });
    }
};
