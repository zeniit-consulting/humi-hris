<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendance_correction_requests', fn (Blueprint $table) => $table->unsignedInteger('quota_early_leave_minutes')->nullable());
    }

    public function down(): void
    {
        Schema::table('attendance_correction_requests', fn (Blueprint $table) => $table->dropColumn('quota_early_leave_minutes'));
    }
};
