<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('approval_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('approval_settings', 'sla_hours')) {
                $table->unsignedInteger('sla_hours')->nullable()->after('second_approver_employee_id');
            }
            if (! Schema::hasColumn('approval_settings', 'escalation_approver_employee_id')) {
                $table->foreignId('escalation_approver_employee_id')
                    ->nullable()
                    ->after('sla_hours')
                    ->constrained('employees')
                    ->nullOnDelete();
            }
        });

        Schema::create('approval_delegations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('delegator_employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('delegate_employee_id')->constrained('employees')->cascadeOnDelete();
            $table->json('request_types')->nullable(); // null or empty = all request types
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_active')->default(true);
            $table->string('reason', 255)->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'delegate_employee_id', 'is_active'], 'app_del_delegate_idx');
            $table->index(['user_id', 'delegator_employee_id', 'is_active'], 'app_del_delegator_idx');
        });

        Schema::create('approval_escalation_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('request_type', 30);
            $table->unsignedBigInteger('request_id');
            $table->unsignedTinyInteger('stage');
            $table->foreignId('from_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->foreignId('to_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->unsignedInteger('sla_hours');
            $table->timestamp('escalated_at');
            $table->timestamps();

            $table->index(['request_type', 'request_id', 'stage'], 'app_esc_req_idx');
            $table->index(['user_id', 'escalated_at'], 'app_esc_owner_idx');
        });

        foreach ([
            'attendance_correction_requests',
            'leave_requests',
            'overtime_requests',
            'shift_change_requests',
        ] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (! Schema::hasColumn($tableName, 'delegated_from_employee_id')) {
                    $table->foreignId('delegated_from_employee_id')->nullable();
                    $table->foreign('delegated_from_employee_id', "{$tableName}_delegated_from_fk")
                        ->references('id')
                        ->on('employees')
                        ->nullOnDelete();
                }
                if (! Schema::hasColumn($tableName, 'escalated_at')) {
                    $table->timestamp('escalated_at')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        foreach ([
            'attendance_correction_requests',
            'leave_requests',
            'overtime_requests',
            'shift_change_requests',
        ] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (Schema::hasColumn($tableName, 'delegated_from_employee_id')) {
                    $table->dropForeign("{$tableName}_delegated_from_fk");
                    $table->dropColumn('delegated_from_employee_id');
                }
                if (Schema::hasColumn($tableName, 'escalated_at')) {
                    $table->dropColumn('escalated_at');
                }
            });
        }

        Schema::dropIfExists('approval_escalation_logs');
        Schema::dropIfExists('approval_delegations');

        Schema::table('approval_settings', function (Blueprint $table) {
            if (Schema::hasColumn('approval_settings', 'escalation_approver_employee_id')) {
                $table->dropConstrainedForeignId('escalation_approver_employee_id');
            }
            if (Schema::hasColumn('approval_settings', 'sla_hours')) {
                $table->dropColumn('sla_hours');
            }
        });
    }
};
