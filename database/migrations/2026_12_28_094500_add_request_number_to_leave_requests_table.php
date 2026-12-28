<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leave_requests', function (Blueprint $table) {
            $table->unsignedBigInteger('request_number')->nullable()->after('user_id');
        });

        $rows = DB::table('leave_requests')
            ->select(['id', 'user_id'])
            ->orderBy('user_id')
            ->orderBy('id')
            ->get();

        $counters = [];
        foreach ($rows as $row) {
            $ownerKey = (int) $row->user_id;
            $counters[$ownerKey] = ($counters[$ownerKey] ?? 0) + 1;

            DB::table('leave_requests')
                ->where('id', $row->id)
                ->update(['request_number' => $counters[$ownerKey]]);
        }

        Schema::table('leave_requests', function (Blueprint $table) {
            $table->unique(['user_id', 'request_number'], 'leave_requests_user_request_number_unique');
        });
    }

    public function down(): void
    {
        Schema::table('leave_requests', function (Blueprint $table) {
            $table->dropUnique('leave_requests_user_request_number_unique');
            $table->dropColumn('request_number');
        });
    }
};
