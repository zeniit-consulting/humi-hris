<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leave_policies', function (Blueprint $table) {
            $table->json('policy_type_by_employment_type')->nullable()->after('policy_type');
            $table->decimal('pkwtt_conversion_bonus_days', 6, 2)->default(0)->after('yearly_days');
        });
    }

    public function down(): void
    {
        Schema::table('leave_policies', function (Blueprint $table) {
            $table->dropColumn(['policy_type_by_employment_type', 'pkwtt_conversion_bonus_days']);
        });
    }
};
