<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->boolean('overtime_prompt_enabled')->default(true);
            $table->unsignedInteger('overtime_prompt_after_minutes')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('company_settings', fn (Blueprint $table) => $table->dropColumn(['overtime_prompt_enabled', 'overtime_prompt_after_minutes']));
    }
};
