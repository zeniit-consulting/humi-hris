<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->decimal('weekly_work_hour_quota', 5, 2)->default(40.00)->after('active_working_days');
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->decimal('weekly_work_hour_quota', 5, 2)->nullable()->after('service_fee_points');
        });
    }

    public function down(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->dropColumn('weekly_work_hour_quota');
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn('weekly_work_hour_quota');
        });
    }
};
