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
            $table->json('overtime_minute_tiers')->nullable()->after('overtime_fixed_rate_per_hour');
        });

        Schema::table('public_holidays', function (Blueprint $table): void {
            $table->string('religion', 50)->nullable()->after('holiday_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('company_settings', function (Blueprint $table): void {
            $table->dropColumn('overtime_minute_tiers');
        });

        Schema::table('public_holidays', function (Blueprint $table): void {
            $table->dropColumn('religion');
        });
    }
};
