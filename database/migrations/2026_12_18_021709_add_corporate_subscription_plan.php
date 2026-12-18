<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('subscription_plans')->updateOrInsert(
            ['slug' => 'corporate'],
            [
                'name' => 'Corporate',
                'price_per_employee' => 9900,
                'is_active' => true,
                'updated_at' => now(),
                'created_at' => now(),
            ],
        );
    }

    public function down(): void
    {
        DB::table('subscription_plans')->where('slug', 'corporate')->delete();
    }
};
