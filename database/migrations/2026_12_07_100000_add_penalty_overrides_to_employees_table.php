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
        Schema::table('employees', function (Blueprint $table): void {
            $table->boolean('override_late_penalty')->default(false)->after('private_insurance_nominal');
            $table->boolean('late_penalty_enabled')->nullable()->after('override_late_penalty');
            $table->unsignedInteger('late_tolerance_minutes')->nullable()->after('late_penalty_enabled');
            $table->string('late_penalty_type', 20)->nullable()->after('late_tolerance_minutes');
            $table->json('late_penalty_tiers')->nullable()->after('late_penalty_type');
            $table->unsignedInteger('late_base_penalty_minutes')->nullable()->after('late_penalty_tiers');
            $table->decimal('late_base_penalty_amount', 15, 2)->nullable()->after('late_base_penalty_minutes');
            $table->decimal('late_incremental_penalty_amount', 15, 2)->nullable()->after('late_base_penalty_amount');
            $table->unsignedInteger('late_incremental_unit_minutes')->nullable()->after('late_incremental_penalty_amount');

            $table->boolean('override_early_leave_penalty')->default(false)->after('late_incremental_unit_minutes');
            $table->boolean('early_leave_penalty_enabled')->nullable()->after('override_early_leave_penalty');
            $table->unsignedInteger('early_leave_tolerance_minutes')->nullable()->after('early_leave_penalty_enabled');
            $table->string('early_leave_penalty_type', 20)->nullable()->after('early_leave_tolerance_minutes');
            $table->json('early_leave_penalty_tiers')->nullable()->after('early_leave_penalty_type');
            $table->unsignedInteger('early_leave_base_penalty_minutes')->nullable()->after('early_leave_penalty_tiers');
            $table->decimal('early_leave_base_penalty_amount', 15, 2)->nullable()->after('early_leave_base_penalty_minutes');
            $table->decimal('early_leave_incremental_penalty_amount', 15, 2)->nullable()->after('early_leave_base_penalty_amount');
            $table->unsignedInteger('early_leave_incremental_unit_minutes')->nullable()->after('early_leave_incremental_penalty_amount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table): void {
            $table->dropColumn([
                'override_late_penalty',
                'late_penalty_enabled',
                'late_tolerance_minutes',
                'late_penalty_type',
                'late_penalty_tiers',
                'late_base_penalty_minutes',
                'late_base_penalty_amount',
                'late_incremental_penalty_amount',
                'late_incremental_unit_minutes',
                'override_early_leave_penalty',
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
    }
};
