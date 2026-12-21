<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['free', 'core', 'plus'] as $slug) {
            $plan = DB::table('subscription_plans')->where('slug', $slug)->first();
            if (! $plan) {
                continue;
            }
            $locked = json_decode((string) ($plan->locked_features ?? '[]'), true);
            $locked = is_array($locked) ? $locked : [];
            if (! in_array('corporate_customization', $locked, true)) {
                $locked[] = 'corporate_customization';
            }
            DB::table('subscription_plans')
                ->where('id', $plan->id)
                ->update([
                    'locked_features' => json_encode(array_values(array_unique($locked))),
                    'updated_at' => now(),
                ]);
        }

        DB::table('subscription_plans')->updateOrInsert(
            ['slug' => 'corporate'],
            [
                'name' => 'Corporate',
                'price_per_employee' => 9900,
                'locked_features' => json_encode([]),
                'is_active' => true,
                'updated_at' => now(),
                'created_at' => now(),
            ],
        );
    }

    public function down(): void
    {
        foreach (['free', 'core', 'plus'] as $slug) {
            $plan = DB::table('subscription_plans')->where('slug', $slug)->first();
            if (! $plan) {
                continue;
            }
            $locked = json_decode((string) ($plan->locked_features ?? '[]'), true);
            $locked = is_array($locked) ? $locked : [];
            $locked = array_values(array_filter(
                $locked,
                fn (mixed $feature): bool => $feature !== 'corporate_customization',
            ));
            DB::table('subscription_plans')
                ->where('id', $plan->id)
                ->update([
                    'locked_features' => json_encode($locked),
                    'updated_at' => now(),
                ]);
        }
    }
};
