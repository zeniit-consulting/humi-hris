<?php

namespace Tests\Feature\Hris;

use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\User;
use App\Models\WorkShift;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BreakTrackingAndSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_break_tracking_is_disabled_by_default_and_can_be_toggled_in_attendance_settings(): void
    {
        $this->withoutVite();

        $owner = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($owner)
            ->get(route('settings.attendance.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('settings/attendance')
                ->where('settings.break_tracking_enabled', false)
            );

        $this->actingAs($owner)
            ->patch(route('settings.attendance.update'), [
                'missing_clock_out_request_days' => 2,
                'attendance_revision_cutoff_day' => 'end_of_month',
                'break_tracking_enabled' => true,
            ])
            ->assertRedirect(route('settings.attendance.edit'))
            ->assertSessionHasNoErrors();

        $this->assertTrue(
            (bool) CompanySetting::query()->where('user_id', $owner->id)->value('break_tracking_enabled'),
        );
    }

    public function test_dedicated_overtime_settings_page_and_update_work(): void
    {
        $this->withoutVite();

        $owner = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($owner)
            ->get(route('settings.overtime.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('settings/overtime'));

        $this->actingAs($owner)
            ->patch(route('settings.overtime.update'), [
                'active_working_days' => 22,
                'auto_deduct_leave_for_missing_checkout' => false,
                'overtime_calculation_mode' => 'minute_tiered',
                'overtime_rate_type' => 'minute_tiered',
                'overtime_minute_tiers' => [
                    ['from_minute' => 15, 'to_minute' => 45, 'nominal' => 25000, 'description' => 'Tier 15-45m'],
                ],
                'auto_overtime_from_attendance' => true,
                'auto_overtime_min_minutes' => 20,
            ])
            ->assertRedirect(route('settings.overtime.edit'))
            ->assertSessionHasNoErrors();

        $setting = CompanySetting::query()->where('user_id', $owner->id)->firstOrFail();
        $this->assertSame('minute_tiered', $setting->overtime_calculation_mode);
        $this->assertTrue((bool) $setting->auto_overtime_from_attendance);
        $this->assertSame(20, (int) $setting->auto_overtime_min_minutes);
    }

    public function test_portal_employee_break_start_and_end_respect_attendance_setting(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $setting = CompanySetting::query()->create([
            'user_id' => $owner->id,
            'name' => 'PT Break Test',
            'break_tracking_enabled' => false,
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $owner->id,
            'email' => 'karyawan.break@example.com',
            'timezone' => 'Asia/Jakarta',
            'is_active' => true,
        ]);
        $portalUser = User::factory()->create([
            'parent_user_id' => $owner->id,
            'role' => 'user',
            'email' => 'karyawan.break@example.com',
            'email_verified_at' => now(),
        ]);

        $shift = WorkShift::query()->create([
            'user_id' => $owner->id,
            'code' => 'SH-PAGI',
            'name' => 'Shift Pagi',
            'start_time' => '08:00:00',
            'end_time' => '17:00:00',
            'is_day_off' => false,
            'is_wfa' => true,
        ]);

        $attendance = EmployeeAttendance::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'shift_id' => $shift->id,
            'attendance_date' => now('Asia/Jakarta')->toDateString(),
            'check_in_at' => now()->subHours(2),
            'status' => 'present',
            'timezone' => 'Asia/Jakarta',
        ]);

        // Disabled by default: endpoint rejects & summary flags are false
        $this->actingAs($portalUser)
            ->getJson('/portal/api/summary')
            ->assertOk()
            ->assertJsonPath('data.quick_action.break_tracking_enabled', false)
            ->assertJsonPath('data.quick_action.can_start_break', false)
            ->assertJsonPath('data.quick_action.can_end_break', false);

        $this->actingAs($portalUser)
            ->postJson("/portal/api/attendances/{$attendance->id}/break-start")
            ->assertStatus(422);

        // Enable break tracking
        $setting->update(['break_tracking_enabled' => true]);

        $this->actingAs($portalUser)
            ->getJson('/portal/api/summary')
            ->assertOk()
            ->assertJsonPath('data.quick_action.break_tracking_enabled', true)
            ->assertJsonPath('data.quick_action.can_start_break', true)
            ->assertJsonPath('data.quick_action.can_end_break', false);

        // End before start fails
        $this->actingAs($portalUser)
            ->postJson("/portal/api/attendances/{$attendance->id}/break-end")
            ->assertStatus(422);

        // Start break
        Carbon::setTestNow($startBreakAt = now()->subMinutes(45));
        $this->actingAs($portalUser)
            ->postJson("/portal/api/attendances/{$attendance->id}/break-start")
            ->assertOk();

        // Duplicate start fails
        $this->actingAs($portalUser)
            ->postJson("/portal/api/attendances/{$attendance->id}/break-start")
            ->assertStatus(422);

        $this->actingAs($portalUser)
            ->getJson('/portal/api/summary')
            ->assertOk()
            ->assertJsonPath('data.quick_action.can_start_break', false)
            ->assertJsonPath('data.quick_action.can_end_break', true);

        // End break 45 minutes later
        Carbon::setTestNow($startBreakAt->copy()->addMinutes(45));
        $this->actingAs($portalUser)
            ->postJson("/portal/api/attendances/{$attendance->id}/break-end")
            ->assertOk()
            ->assertJsonPath('data.break_duration_minutes', 45);
        Carbon::setTestNow();

        $attendance->refresh();
        $this->assertNotNull($attendance->break_start_at);
        $this->assertNotNull($attendance->break_end_at);
        $this->assertSame(45, (int) $attendance->break_duration_minutes);
    }

    public function test_admin_can_record_break_times_on_hris_attendance(): void
    {
        $this->withoutVite();

        $owner = User::factory()->create(['email_verified_at' => now()]);
        CompanySetting::query()->create([
            'user_id' => $owner->id,
            'name' => 'PT HRIS Break',
            'break_tracking_enabled' => true,
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $owner->id,
            'timezone' => 'Asia/Jakarta',
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->withHeader('X-Timezone', 'Asia/Jakarta')
            ->post(route('hris.attendances.store'), [
                'employee_id' => $employee->id,
                'attendance_date' => '2026-04-12',
                'status' => 'present',
                'check_in_at' => '2026-04-12T08:00',
                'break_start_at' => '2026-04-12T12:00',
                'break_end_at' => '2026-04-12T13:00',
                'check_out_at' => '2026-04-12T17:00',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $attendance = EmployeeAttendance::query()
            ->where('employee_id', $employee->id)
            ->whereDate('attendance_date', '2026-04-12')
            ->firstOrFail();

        $this->assertSame(60, (int) $attendance->break_duration_minutes);
        $this->assertNotNull($attendance->break_start_at);
        $this->assertNotNull($attendance->break_end_at);

        $this->actingAs($owner)
            ->get(route('hris.attendances.index', ['date' => '2026-04-12']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('breakTrackingEnabled', true)
                ->where('attendances.data.0.break_duration_minutes', 60)
            );
    }
}
