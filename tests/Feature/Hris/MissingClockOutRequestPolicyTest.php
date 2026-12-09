<?php

namespace Tests\Feature\Hris;

use App\Models\CompanySetting;
use App\Models\User;
use App\Services\MissingClockOutRequestPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MissingClockOutRequestPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_deadline_uses_the_earlier_of_h_plus_two_and_monthly_cutoff(): void
    {
        $owner = User::factory()->create();
        $setting = CompanySetting::query()->create([
            'user_id' => $owner->id,
            'name' => 'Humi',
            'missing_clock_out_request_days' => 2,
            'attendance_revision_cutoff_day' => '2',
        ]);

        $deadline = app(MissingClockOutRequestPolicy::class)
            ->deadlineFor($setting, Carbon::parse('2026-07-01', 'Asia/Makassar'));

        $this->assertSame('2026-07-02', $deadline->toDateString());
    }

    public function test_end_of_month_cutoff_uses_leap_year_february(): void
    {
        $owner = User::factory()->create();
        $setting = CompanySetting::query()->create([
            'user_id' => $owner->id,
            'name' => 'Humi',
            'missing_clock_out_request_days' => 31,
            'attendance_revision_cutoff_day' => 'end_of_month',
        ]);

        $deadline = app(MissingClockOutRequestPolicy::class)
            ->deadlineFor($setting, Carbon::parse('2028-02-01', 'Asia/Makassar'));

        $this->assertSame('2028-02-29', $deadline->toDateString());
    }

    public function test_eom_minus_offset_cutoff_rolls_dates_after_cutoff_to_next_cycle(): void
    {
        $owner = User::factory()->create();
        $setting = CompanySetting::query()->create([
            'user_id' => $owner->id,
            'name' => 'Humi',
            'missing_clock_out_request_days' => 10,
            'attendance_revision_cutoff_day' => 'eom_minus_3',
        ]);

        $policy = app(MissingClockOutRequestPolicy::class);

        // 2026-05-25 is within May's cutoff (2026-05-28)
        $this->assertSame(
            '2026-05-28',
            $policy->deadlineFor($setting, Carbon::parse('2026-05-25', 'Asia/Makassar'))->toDateString(),
        );

        // 2026-05-29 belongs to June's cycle (closes 2026-06-27), capped at H+10 -> 2026-06-08
        $this->assertSame(
            '2026-06-08',
            $policy->deadlineFor($setting, Carbon::parse('2026-05-29', 'Asia/Makassar'))->toDateString(),
        );
    }

    public function test_working_days_anchor_cutoff_rolls_dates_after_anchor_to_next_working_days_cycle(): void
    {
        $owner = User::factory()->create();
        $setting = CompanySetting::query()->create([
            'user_id' => $owner->id,
            'name' => 'Humi',
            'missing_clock_out_request_days' => 40,
            'attendance_revision_cutoff_day' => 'working_days',
            'payroll_cutoff_day' => 'working_days',
            'payroll_cutoff_anchor_date' => '2026-11-27',
            'payroll_cutoff_working_days' => 22,
            'payroll_cutoff_workweek' => '5_days',
            'payroll_cutoff_skip_holidays' => true,
        ]);

        \App\Models\PublicHoliday::query()->create([
            'user_id' => $owner->id,
            'date' => '2026-12-25',
            'name' => 'Hari Raya Natal',
            'holiday_type' => 'national',
            'is_national_holiday' => true,
        ]);

        $policy = app(MissingClockOutRequestPolicy::class);

        $this->assertSame(
            '2026-11-27',
            $policy->deadlineFor($setting, Carbon::parse('2026-11-25', 'Asia/Makassar'))->toDateString(),
        );

        $this->assertSame(
            '2026-12-30',
            $policy->deadlineFor($setting, Carbon::parse('2026-11-28', 'Asia/Makassar'))->toDateString(),
        );
    }
}
