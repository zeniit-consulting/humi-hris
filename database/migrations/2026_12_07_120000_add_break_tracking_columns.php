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
            $table->boolean('break_tracking_enabled')->default(false)->after('backup_attendance_enabled');
        });

        Schema::table('employee_attendances', function (Blueprint $table): void {
            $table->timestamp('break_start_at')->nullable()->after('check_in_photo_url');
            $table->timestamp('break_end_at')->nullable()->after('break_start_at');
            $table->unsignedInteger('break_duration_minutes')->nullable()->after('break_end_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('company_settings', function (Blueprint $table): void {
            $table->dropColumn('break_tracking_enabled');
        });

        Schema::table('employee_attendances', function (Blueprint $table): void {
            $table->dropColumn([
                'break_start_at',
                'break_end_at',
                'break_duration_minutes',
            ]);
        });
    }
};
