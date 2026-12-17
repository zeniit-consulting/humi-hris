<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->boolean('daily_allowance_half_pay_enabled')->default(false);
            $table->decimal('daily_allowance_late_hours', 5, 2)->default(2);
            $table->decimal('daily_allowance_early_hours', 5, 2)->default(2);
            $table->json('daily_allowance_half_pay_names')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('company_settings', fn (Blueprint $table) => $table->dropColumn([
            'daily_allowance_half_pay_enabled', 'daily_allowance_late_hours',
            'daily_allowance_early_hours', 'daily_allowance_half_pay_names',
        ]));
    }
};
