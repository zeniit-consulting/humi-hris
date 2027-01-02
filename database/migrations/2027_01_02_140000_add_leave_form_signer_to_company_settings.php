<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('company_settings', 'leave_form_signer_name')) {
                $table->string('leave_form_signer_name')->nullable();
            }

            if (! Schema::hasColumn('company_settings', 'leave_form_signer_position')) {
                $table->string('leave_form_signer_position')->nullable()->default('Direktur Utama');
            }
        });
    }

    public function down(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $columns = array_values(array_filter([
                Schema::hasColumn('company_settings', 'leave_form_signer_name') ? 'leave_form_signer_name' : null,
                Schema::hasColumn('company_settings', 'leave_form_signer_position') ? 'leave_form_signer_position' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
