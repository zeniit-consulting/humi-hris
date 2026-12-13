<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_attendances', function (Blueprint $table): void {
            $table->index(['employee_id', 'attendance_date'], 'emp_att_portal_employee_date_idx');
        });
    }

    public function down(): void
    {
        Schema::table('employee_attendances', function (Blueprint $table): void {
            $table->dropIndex('emp_att_portal_employee_date_idx');
        });
    }
};
