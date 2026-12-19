<?php

namespace Tests\Feature\Hris;

use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MonthlyAttendanceWorkQuotaTest extends TestCase
{
    use RefreshDatabase;

    public function test_monthly_total_and_full_week_quotas_respect_employee_override_and_month_boundaries(): void
    {
        $owner = User::factory()->create(['role' => 'admin']);
        CompanySetting::query()->create(['user_id' => $owner->id, 'work_hour_quota_enabled' => true, 'weekly_work_hour_quota' => 40, 'work_hour_quota_rounding' => 'none']);
        $employee = Employee::factory()->create(['user_id' => $owner->id, 'weekly_work_hour_quota' => 35, 'is_whitelisted' => false]);
        foreach (['2026-10-31', '2026-11-01', '2026-11-02', '2026-12-01'] as $date) {
            EmployeeAttendance::query()->create([
                'user_id' => $owner->id, 'employee_id' => $employee->id, 'attendance_date' => $date,
                'status' => 'present', 'check_in_at' => $date.' 08:00:00', 'check_out_at' => $date.' 17:00:00', 'break_duration_minutes' => 60,
            ]);
        }
        $this->actingAs($owner)->get('/hris/attendances/employees/'.$employee->id.'/monthly?period=2026-11')
            ->assertOk()->assertInertia(fn (Assert $page) => $page->component('hris/attendances/monthly')
            ->where('workHourQuota.enabled', true)->where('workHourQuota.month_worked_minutes', 960)
            ->has('workHourQuota.weeks', 6)
            ->where('workHourQuota.weeks.0.week_start', '2026-10-26')
            ->where('workHourQuota.weeks.0.worked_minutes', 960)
            ->where('workHourQuota.weeks.0.quota_minutes', 2100)
            ->where('workHourQuota.weeks.1.worked_minutes', 480)
            ->where('workHourQuota.weeks.2.worked_minutes', 0)
            ->where('workHourQuota.weeks.5.week_start', '2026-11-30')
            ->where('workHourQuota.weeks.5.worked_minutes', 480));
    }

    public function test_disabled_quota_and_whitelisted_employee_do_not_show_misleading_totals(): void
    {
        $owner = User::factory()->create(['role' => 'admin']);
        $setting = CompanySetting::query()->create(['user_id' => $owner->id, 'work_hour_quota_enabled' => false]);
        $employee = Employee::factory()->create(['user_id' => $owner->id, 'is_whitelisted' => false]);
        $url = '/hris/attendances/employees/'.$employee->id.'/monthly?period=2026-11';
        $this->actingAs($owner)->get($url)->assertInertia(fn (Assert $page) => $page
            ->where('workHourQuota.enabled', false)->where('workHourQuota.month_worked_minutes', null)->has('workHourQuota.weeks', 0));
        $setting->update(['work_hour_quota_enabled' => true]);
        $employee->update(['is_whitelisted' => true]);
        $this->get($url)->assertInertia(fn (Assert $page) => $page
            ->where('workHourQuota.enabled', true)->where('workHourQuota.exempt', true)->where('workHourQuota.month_worked_minutes', null)->has('workHourQuota.weeks', 0));
    }

    public function test_empty_month_keeps_company_quota_and_cross_account_access_is_rejected(): void
    {
        $owner = User::factory()->create(['role' => 'admin']);
        CompanySetting::query()->create(['user_id' => $owner->id, 'work_hour_quota_enabled' => true, 'weekly_work_hour_quota' => 40]);
        $employee = Employee::factory()->create(['user_id' => $owner->id, 'weekly_work_hour_quota' => null, 'is_whitelisted' => false]);
        $this->actingAs($owner)->get('/hris/attendances/employees/'.$employee->id.'/monthly?period=2026-11')
            ->assertInertia(fn (Assert $page) => $page->where('workHourQuota.month_worked_minutes', 0)
                ->has('workHourQuota.weeks', 6)->where('workHourQuota.weeks.0.quota_minutes', 2400)->where('workHourQuota.weeks.0.remaining_minutes', 2400));
        $other = Employee::factory()->create(['user_id' => User::factory()->create()->id]);
        $this->get('/hris/attendances/employees/'.$other->id.'/monthly?period=2026-11')->assertNotFound();
    }
}
