<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $table): void {
            $table->boolean('early_leave_penalty_enabled')->default(false)->after('late_incremental_unit_minutes');
            $table->unsignedInteger('early_leave_tolerance_minutes')->default(0)->after('early_leave_penalty_enabled');
            $table->string('early_leave_penalty_type', 20)->default('tiered')->after('early_leave_tolerance_minutes');
            $table->json('early_leave_penalty_tiers')->nullable()->after('early_leave_penalty_type');
            $table->unsignedInteger('early_leave_base_penalty_minutes')->default(30)->after('early_leave_penalty_tiers');
            $table->decimal('early_leave_base_penalty_amount', 15, 2)->default(25000)->after('early_leave_base_penalty_minutes');
            $table->decimal('early_leave_incremental_penalty_amount', 15, 2)->default(15000)->after('early_leave_base_penalty_amount');
            $table->unsignedInteger('early_leave_incremental_unit_minutes')->default(30)->after('early_leave_incremental_penalty_amount');
        });

        Schema::table('employee_attendances', function (Blueprint $table): void {
            $table->unsignedInteger('early_leave_minutes')->nullable()->after('late_penalty');
            $table->decimal('early_leave_penalty', 15, 2)->default(0)->after('early_leave_minutes');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('company_settings', function (Blueprint $table): void {
            $table->dropColumn([
                'early_leave_penalty_enabled',
                'early_leave_tolerance_minutes',
                'early_leave_penalty_type',
                'early_leave_penalty_tiers',
                'early_leave_base_penalty_minutes',
                'early_leave_base_penalty_amount',
                'early_leave_incremental_penalty_amount',
                'early_leave_incremental_unit_minutes',
            ]);
        });

        Schema::table('employee_attendances', function (Blueprint $table): void {
            $table->dropColumn([
                'early_leave_minutes',
                'early_leave_penalty',
            ]);
        });
    }
};
