<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->boolean('work_hour_quota_enabled')->default(true)->after('weekly_work_hour_quota');
            $table->string('work_hour_quota_rounding', 20)->default('30_minutes')->after('work_hour_quota_enabled');
        });
    }

    public function down(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->dropColumn([
                'work_hour_quota_enabled',
                'work_hour_quota_rounding',
            ]);
        });
    }
};
