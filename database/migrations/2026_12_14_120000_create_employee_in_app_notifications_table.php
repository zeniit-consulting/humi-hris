<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_in_app_notifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('source_key', 191);
            $table->string('type', 40);
            $table->string('title');
            $table->text('message');
            $table->string('url');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'employee_id', 'source_key'], 'employee_notification_source_unique');
            $table->index(['user_id', 'employee_id', 'read_at', 'created_at'], 'employee_notification_inbox_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_in_app_notifications');
    }
};
