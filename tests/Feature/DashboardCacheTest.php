<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_reuses_the_snapshot_until_three_hours_then_rebuilds_it(): void
    {
        config(['cache.stores.array.serialize' => true]);
        $this->travelTo(now()->startOfDay()->addHours(8));
        $user = User::factory()->create(['email_verified_at' => now()]);
        $this->actingAs($user)->get(route('dashboard'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('stats.total_employees', 0));
        Employee::factory()->create(['user_id' => $user->id]);
        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->get(route('dashboard'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('stats.total_employees', 0)->has('dashboardCache.generated_at'));
        $queries = collect(DB::getQueryLog())->pluck('query')->implode("\n");
        DB::disableQueryLog();
        $this->assertStringNotContainsString('from "employee_attendances"', $queries);
        $this->travel(179)->minutes();
        $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->where('stats.total_employees', 0));
        $this->travel(2)->minutes();
        $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->where('stats.total_employees', 1));
    }

    public function test_dashboard_cache_is_isolated_by_owner_and_filters(): void
    {
        $first = User::factory()->create(['email_verified_at' => now()]);
        $second = User::factory()->create(['email_verified_at' => now()]);
        Employee::factory()->create(['user_id' => $first->id]);
        $this->actingAs($first)->get(route('dashboard', ['range' => 'today']))
            ->assertInertia(fn (Assert $page) => $page->where('stats.total_employees', 1)->where('filters.range', 'today'));
        $this->actingAs($second)->get(route('dashboard', ['range' => 'today']))
            ->assertInertia(fn (Assert $page) => $page->where('stats.total_employees', 0));
        $this->actingAs($first)->get(route('dashboard', ['range' => 'this_month']))
            ->assertInertia(fn (Assert $page) => $page->where('filters.range', 'this_month'));
    }

    public function test_suspension_is_enforced_even_when_dashboard_is_cached(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $this->actingAs($user)->get(route('dashboard'))->assertOk();
        $user->update(['suspended_at' => now()]);
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
