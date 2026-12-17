<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->string('document_signer_name')->nullable();
            $table->string('document_signer_position')->nullable();
            $table->string('document_signature_path')->nullable();
            $table->string('document_stamp_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('company_settings', fn (Blueprint $table) => $table->dropColumn([
            'document_signer_name', 'document_signer_position', 'document_signature_path', 'document_stamp_path',
        ]));
    }
};
