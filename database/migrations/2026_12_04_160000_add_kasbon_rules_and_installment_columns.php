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
            $table->decimal('kasbon_max_salary_percentage', 5, 2)->default(50.00)->after('portal_kasbon_enabled');
            $table->unsignedInteger('kasbon_max_installments')->default(12)->after('kasbon_max_salary_percentage');
        });

        Schema::table('employee_deductions', function (Blueprint $table): void {
            $table->string('installment_group_id', 64)->nullable()->index()->after('notes');
            $table->unsignedInteger('installment_number')->default(1)->after('installment_group_id');
            $table->unsignedInteger('installment_count')->default(1)->after('installment_number');
            $table->decimal('total_amount', 15, 2)->nullable()->after('installment_count');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('company_settings', function (Blueprint $table): void {
            $table->dropColumn([
                'kasbon_max_salary_percentage',
                'kasbon_max_installments',
            ]);
        });

        Schema::table('employee_deductions', function (Blueprint $table): void {
            $table->dropIndex(['installment_group_id']);
            $table->dropColumn([
                'installment_group_id',
                'installment_number',
                'installment_count',
                'total_amount',
            ]);
        });
    }
};
