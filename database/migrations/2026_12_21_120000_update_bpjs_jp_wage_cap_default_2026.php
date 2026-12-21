<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('company_settings', 'bpjs_jp_wage_cap')) {
            return;
        }

        Schema::table('company_settings', function (Blueprint $table) {
            $table->decimal('bpjs_jp_wage_cap', 15, 2)->default(11086300)->change();
        });

        DB::table('company_settings')
            ->where('bpjs_jp_wage_cap', 10042300)
            ->update(['bpjs_jp_wage_cap' => 11086300]);
    }

    public function down(): void
    {
        if (! Schema::hasColumn('company_settings', 'bpjs_jp_wage_cap')) {
            return;
        }

        Schema::table('company_settings', function (Blueprint $table) {
            $table->decimal('bpjs_jp_wage_cap', 15, 2)->default(10042300)->change();
        });

        DB::table('company_settings')
            ->where('bpjs_jp_wage_cap', 11086300)
            ->update(['bpjs_jp_wage_cap' => 10042300]);
    }
};
