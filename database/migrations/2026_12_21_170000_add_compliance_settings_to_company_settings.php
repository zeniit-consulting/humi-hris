<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            // 1. Cuti Khusus UU Ketenagakerjaan & UU KIA
            $table->boolean('special_leave_enabled')->default(false);
            $table->json('special_leave_rules')->nullable();

            // 2. Peraturan Perusahaan (PP) / SOP + Read & Acknowledge
            $table->boolean('policy_acknowledgement_enabled')->default(false);
            $table->boolean('policy_require_acknowledgement')->default(false);

            // 3. Ekspor WLKP, XML Coretax & Adapter PJAP
            $table->boolean('wlkp_export_enabled')->default(false);
            $table->boolean('coretax_xml_export_enabled')->default(false);
            $table->boolean('pjap_enabled')->default(false);
            $table->string('pjap_provider', 60)->nullable();
            $table->string('pjap_api_url', 255)->nullable();
            $table->text('pjap_api_key')->nullable();

            // 4. Histori Pajak Awal Tahun (Bruto & PPh 21 Jan-Nov)
            $table->boolean('tax_opening_history_enabled')->default(false);

            // 5. Program JKP, Batas Bawah Upah (UMP/UMK) & Batas Usia Pensiun JP
            $table->boolean('bpjs_jkp_enabled')->default(false);
            $table->decimal('bpjs_jkp_wage_cap', 15, 2)->default(5000000);
            $table->decimal('bpjs_min_wage_floor', 15, 2)->nullable();
            $table->unsignedTinyInteger('bpjs_jp_retirement_age')->default(59);

            // 6. Pengingat Masa Berlaku Dokumen
            $table->boolean('document_expiry_reminder_enabled')->default(false);
            $table->unsignedSmallInteger('document_expiry_reminder_days')->default(30);
            $table->json('document_expiry_types')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->dropColumn([
                'special_leave_enabled',
                'special_leave_rules',
                'policy_acknowledgement_enabled',
                'policy_require_acknowledgement',
                'wlkp_export_enabled',
                'coretax_xml_export_enabled',
                'pjap_enabled',
                'pjap_provider',
                'pjap_api_url',
                'pjap_api_key',
                'tax_opening_history_enabled',
                'bpjs_jkp_enabled',
                'bpjs_jkp_wage_cap',
                'bpjs_min_wage_floor',
                'bpjs_jp_retirement_age',
                'document_expiry_reminder_enabled',
                'document_expiry_reminder_days',
                'document_expiry_types',
            ]);
        });
    }
};
