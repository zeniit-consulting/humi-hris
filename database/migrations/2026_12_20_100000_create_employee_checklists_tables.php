<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('checklist_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20); // onboarding | offboarding
            $table->string('name');
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'type']);
        });

        Schema::create('checklist_template_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->constrained('checklist_templates')->cascadeOnDelete();
            $table->string('title');
            $table->string('category', 60)->default('Umum');
            $table->string('assigned_role', 60)->nullable();
            $table->string('auto_check_key', 60)->nullable();
            $table->boolean('is_required')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('employee_checklists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('template_id')->nullable()->constrained('checklist_templates')->nullOnDelete();
            $table->string('type', 20); // onboarding | offboarding
            $table->string('status', 20)->default('in_progress'); // in_progress | completed
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['employee_id', 'type']);
            $table->index(['user_id', 'type', 'status']);
        });

        Schema::create('employee_checklist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_checklist_id')->constrained('employee_checklists')->cascadeOnDelete();
            $table->foreignId('template_item_id')->nullable()->constrained('checklist_template_items')->nullOnDelete();
            $table->string('title');
            $table->string('category', 60)->default('Umum');
            $table->string('assigned_role', 60)->nullable();
            $table->string('auto_check_key', 60)->nullable();
            $table->boolean('is_required')->default(true);
            $table->boolean('is_completed')->default(false);
            $table->boolean('is_auto_completed')->default(false);
            $table->foreignId('completed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_checklist_items');
        Schema::dropIfExists('employee_checklists');
        Schema::dropIfExists('checklist_template_items');
        Schema::dropIfExists('checklist_templates');
    }
};
