<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('error_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('level', 32)->default('error')->index();
            $table->string('source', 64)->default('app')->index();
            $table->string('exception_class')->nullable();
            $table->text('message');
            $table->string('file')->nullable();
            $table->unsignedInteger('line')->nullable();
            $table->text('url')->nullable();
            $table->string('http_method', 16)->nullable();
            $table->unsignedSmallInteger('status_code')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->json('context')->nullable();
            $table->longText('stack_trace')->nullable();
            $table->timestamps();

            $table->index(['created_at', 'level']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('error_audit_logs');
    }
};
