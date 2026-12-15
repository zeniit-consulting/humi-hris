<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->boolean('company_saving_enabled')->default(false);
            $table->decimal('company_saving_employee_amount', 15, 2)->default(0);
            $table->decimal('company_saving_company_amount', 15, 2)->default(0);
        });

        Schema::table('payroll_items', function (Blueprint $table) {
            $table->decimal('company_saving_deduction', 15, 2)->default(0);
            $table->decimal('company_saving_benefit', 15, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->dropColumn([
                'company_saving_enabled',
                'company_saving_employee_amount',
                'company_saving_company_amount',
            ]);
        });

        Schema::table('payroll_items', function (Blueprint $table) {
            $table->dropColumn([
                'company_saving_deduction',
                'company_saving_benefit',
            ]);
        });
    }
};
