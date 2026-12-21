<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_checklists', function (Blueprint $table) {
            $table->timestamp('employee_submitted_at')->nullable();
            $table->foreignId('employee_submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('employee_submission_notes')->nullable();
            $table->timestamp('hr_verified_at')->nullable();
            $table->foreignId('hr_verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('hr_review_notes')->nullable();
            $table->json('review_log')->nullable();
        });
        foreach (['checklist_template_items', 'employee_checklist_items'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->boolean('employee_action_required')->default(false);
                $table->string('phase', 24)->default('before_offboarding');
            });
        }
        Schema::table('employee_checklist_items', function (Blueprint $table) {
            $table->boolean('employee_is_completed')->default(false);
            $table->text('employee_notes')->nullable();
        });
        $templates = DB::table('checklist_templates')->where('type', 'offboarding')->pluck('id');
        $checklists = DB::table('employee_checklists')->where('type', 'offboarding')->pluck('id');
        DB::table('checklist_template_items')->whereIn('template_id', $templates)->update(['employee_action_required' => true]);
        DB::table('employee_checklist_items')->whereIn('employee_checklist_id', $checklists)->update(['employee_action_required' => true]);
        foreach (['checklist_template_items', 'employee_checklist_items'] as $name) {
            DB::table($name)->whereIn('auto_check_key', ['portal_deactivated', 'saving_disbursed'])->update(['phase' => 'after_offboarding', 'employee_action_required' => false]);
        }
    }

    public function down(): void
    {
        Schema::table('employee_checklists', function (Blueprint $table) {
            $table->dropConstrainedForeignId('employee_submitted_by');
            $table->dropConstrainedForeignId('hr_verified_by');
            $table->dropColumn(['employee_submitted_at', 'employee_submission_notes', 'hr_verified_at', 'hr_review_notes', 'review_log']);
        });
        Schema::table('employee_checklist_items', fn (Blueprint $table) => $table->dropColumn(['employee_action_required', 'phase', 'employee_is_completed', 'employee_notes']));
        Schema::table('checklist_template_items', fn (Blueprint $table) => $table->dropColumn(['employee_action_required', 'phase']));
    }
};
