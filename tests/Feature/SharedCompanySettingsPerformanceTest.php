<?php

namespace Tests\Feature;

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\CompanySetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SharedCompanySettingsPerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_presentation_settings_are_read_once_per_request_and_refresh_on_the_next_request(): void
    {
        $user = User::factory()->create();
        $setting = CompanySetting::query()->updateOrCreate(['user_id' => $user->id], [
            'name' => 'Settings', 'show_sub_company_menu' => false,
        ]);
        $request = Request::create('/portal');
        $request->setUserResolver(fn () => $user);
        $middleware = app(HandleInertiaRequests::class);
        $props = $middleware->share($request);
        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->assertNull(($props['companyLogoUrl'])());
        $this->assertFalse(($props['companyFeatures'])()['show_sub_company_menu']);
        ($props['companyFeatures'])();
        $queries = collect(DB::getQueryLog())->filter(fn ($query) => str_contains($query['query'], 'from "company_settings"'));
        DB::disableQueryLog();
        $this->assertCount(1, $queries);
        $setting->update(['show_sub_company_menu' => true]);
        $nextRequest = Request::create('/portal');
        $nextRequest->setUserResolver(fn () => $user);
        $nextProps = $middleware->share($nextRequest);
        $this->assertTrue(($nextProps['companyFeatures'])()['show_sub_company_menu']);
    }
}
