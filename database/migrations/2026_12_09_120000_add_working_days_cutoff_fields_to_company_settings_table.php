<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->date('payroll_cutoff_anchor_date')->nullable()->after('payroll_period_start_day');
            $table->unsignedSmallInteger('payroll_cutoff_working_days')->nullable()->after('payroll_cutoff_anchor_date');
            $table->string('payroll_cutoff_workweek', 16)->nullable()->after('payroll_cutoff_working_days');
            $table->boolean('payroll_cutoff_skip_holidays')->default(true)->after('payroll_cutoff_workweek');
        });
    }

    public function down(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->dropColumn([
                'payroll_cutoff_anchor_date',
                'payroll_cutoff_working_days',
                'payroll_cutoff_workweek',
                'payroll_cutoff_skip_holidays',
            ]);
        });
    }
};
