<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->boolean('business_travel_enabled')->default(false);
            $table->boolean('medical_benefits_enabled')->default(false);
        });
        Schema::create('travel_allowance_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('city', 100);
            $table->string('city_key', 100);
            $table->string('position_level', 3)->default('*');
            $table->decimal('daily_amount', 15, 2)->default(0);
            $table->decimal('pocket_amount', 15, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['user_id', 'city_key', 'position_level']);
        });
        Schema::create('business_trips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->string('number')->nullable()->unique();
            $table->string('destination', 100);
            $table->text('purpose');
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedInteger('days');
            $table->json('rate_snapshot');
            $table->decimal('allowance_total', 15, 2);
            $table->decimal('estimated_expenses', 15, 2)->default(0);
            $table->decimal('advance_requested', 15, 2)->default(0);
            $table->decimal('advance_paid', 15, 2)->default(0);
            $table->timestamp('advance_paid_at')->nullable();
            $table->foreignId('advance_paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('advance_reference')->nullable();
            $table->string('status', 24)->default('pending');
            $table->unsignedTinyInteger('approval_levels')->default(1);
            $table->unsignedTinyInteger('approval_stage')->default(0);
            $table->foreignId('first_approver_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->foreignId('second_approver_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->foreignId('first_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('first_approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->unsignedTinyInteger('rejection_stage')->nullable();
            $table->foreignId('delegated_from_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->timestamp('escalated_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->string('settlement_status', 24)->nullable();
            $table->json('expenses')->nullable();
            $table->decimal('actual_expenses', 15, 2)->default(0);
            $table->unsignedInteger('actual_days')->nullable();
            $table->decimal('actual_total', 15, 2)->default(0);
            $table->decimal('refund_due', 15, 2)->default(0);
            $table->decimal('additional_due', 15, 2)->default(0);
            $table->timestamp('settlement_submitted_at')->nullable();
            $table->foreignId('settlement_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('settlement_approved_at')->nullable();
            $table->text('settlement_notes')->nullable();
            $table->decimal('refund_received', 15, 2)->default(0);
            $table->decimal('additional_paid', 15, 2)->default(0);
            $table->string('settlement_reference')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'employee_id', 'status']);
        });
        Schema::create('medical_benefit_policies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('name', 150);
            $table->string('category', 24);
            $table->string('position_level', 3)->default('*');
            $table->string('ptkp_category', 8)->default('*');
            $table->unsignedTinyInteger('min_dependents')->default(0);
            $table->unsignedTinyInteger('max_dependents')->default(20);
            $table->decimal('annual_limit', 15, 2);
            $table->boolean('covers_dependents')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['user_id', 'category', 'is_active']);
        });
        Schema::table('reimbursement_requests', function (Blueprint $table) {
            $table->foreignId('medical_benefit_policy_id')->nullable()->constrained('medical_benefit_policies')->restrictOnDelete();
            $table->string('benefit_category', 24)->nullable();
            $table->unsignedSmallInteger('benefit_year')->nullable();
            $table->decimal('benefit_limit_snapshot', 15, 2)->nullable();
            $table->string('beneficiary_type', 16)->nullable();
            $table->string('beneficiary_name', 150)->nullable();
            $table->date('expense_date')->nullable();
            $table->string('receipt_storage_disk', 16)->default('public');
            $table->index(['user_id', 'employee_id', 'benefit_category', 'benefit_year'], 'reimbursement_medical_usage');
        });
    }

    public function down(): void
    {
        Schema::table('reimbursement_requests', function (Blueprint $table) {
            $table->dropIndex('reimbursement_medical_usage');
            $table->dropConstrainedForeignId('medical_benefit_policy_id');
            $table->dropColumn(['benefit_category', 'benefit_year', 'benefit_limit_snapshot', 'beneficiary_type', 'beneficiary_name', 'expense_date', 'receipt_storage_disk']);
        });
        Schema::dropIfExists('medical_benefit_policies');
        Schema::dropIfExists('business_trips');
        Schema::dropIfExists('travel_allowance_rates');
        Schema::table('company_settings', fn (Blueprint $table) => $table->dropColumn(['business_travel_enabled', 'medical_benefits_enabled']));
    }
};
