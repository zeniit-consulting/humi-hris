<?php

namespace Tests\Feature\Hris;

use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\EmployeeSchedule;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\User;
use App\Models\WorkShift;
use App\Services\AttendanceStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EarlyLeavePenaltyTest extends TestCase
{
    use RefreshDatabase;

    public function test_tiered_early_leave_stops_at_the_last_rule_without_progressive_additions(): void
    {
        $setting = new CompanySetting([
            'early_leave_penalty_enabled' => true, 'early_leave_penalty_type' => 'tiered',
            'early_leave_penalty_tiers' => [
                ['from_minute' => 1, 'to_minute' => 60, 'penalty_amount' => 25000],
                ['from_minute' => 61, 'to_minute' => 180, 'penalty_amount' => 75000],
            ],
            'early_leave_base_penalty_amount' => 25000,
            'early_leave_incremental_penalty_amount' => 15000,
            'early_leave_incremental_unit_minutes' => 30,
        ]);
        $service = app(AttendanceStatusService::class);
        foreach ([180, 181, 1003] as $minutes) {
            $this->assertSame(75000.0, $service->calculateEarlyLeavePenalty($minutes, $setting));
        }
    }

    public function test_admin_can_configure_early_leave_penalty_settings(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($owner)
            ->patch('/settings/attendance', [
                'missing_clock_out_request_days' => 2,
                'attendance_revision_cutoff_day' => 'end_of_month',
                'early_leave_penalty_enabled' => true,
                'early_leave_tolerance_minutes' => 15,
                'early_leave_penalty_type' => 'tiered',
                'early_leave_penalty_tiers' => [
                    ['from_minute' => 1, 'to_minute' => 60, 'penalty_amount' => 25000, 'description' => 'Pulang awal 1-60m'],
                    ['from_minute' => 61, 'to_minute' => 180, 'penalty_amount' => 75000, 'description' => 'Pulang awal 1-3 jam'],
                ],
                'early_leave_base_penalty_minutes' => 30,
                'early_leave_base_penalty_amount' => 20000,
                'early_leave_incremental_penalty_amount' => 15000,
                'early_leave_incremental_unit_minutes' => 60,
            ])
            ->assertRedirect(route('settings.attendance.edit'));

        $setting = CompanySetting::query()->where('user_id', $owner->id)->firstOrFail();
        $this->assertTrue((bool) $setting->early_leave_penalty_enabled);
        $this->assertSame(15, (int) $setting->early_leave_tolerance_minutes);
        $this->assertSame('tiered', $setting->early_leave_penalty_type);
        $this->assertCount(2, $setting->early_leave_penalty_tiers);
    }

    public function test_early_leave_tiered_tolerance_and_overnight_shift_calculation(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        CompanySetting::query()->create([
            'user_id' => $owner->id,
            'name' => 'PT Disiplin',
            'early_leave_penalty_enabled' => true,
            'early_leave_tolerance_minutes' => 15,
            'early_leave_penalty_type' => 'tiered',
            'early_leave_penalty_tiers' => [
                ['from_minute' => 1, 'to_minute' => 60, 'penalty_amount' => 25_000, 'description' => '1-60m'],
                ['from_minute' => 61, 'to_minute' => 180, 'penalty_amount' => 75_000, 'description' => '61-180m'],
            ],
        ]);

        $dayShift = WorkShift::query()->create([
            'user_id' => $owner->id,
            'code' => 'PAGI-TEST',
            'name' => 'Shift Pagi',
            'start_time' => '08:00:00',
            'end_time' => '17:00:00',
            'is_day_off' => false,
            'is_wfa' => false,
        ]);

        $nightShift = WorkShift::query()->create([
            'user_id' => $owner->id,
            'code' => 'MALAM-TEST',
            'name' => 'Shift Malam',
            'start_time' => '22:00:00',
            'end_time' => '06:00:00',
            'is_day_off' => false,
            'is_wfa' => false,
        ]);

        $service = app(AttendanceStatusService::class);

        // Within tolerance (16:46 WIB on 17:00 shift with 15 min tolerance => 14 min early => not penalized)
        $withinTolerance = $service->resolveStatusAttributes([
            'shift_id' => $dayShift->id,
            'attendance_date' => '2026-04-06',
            'status' => 'present',
            'check_in_at' => '2026-04-06 08:00:00+07:00',
            'check_out_at' => '2026-04-06 16:46:00+07:00',
        ], $owner->id, 'Asia/Jakarta');

        $this->assertNull($withinTolerance['early_leave_minutes']);
        $this->assertEquals(0.0, $withinTolerance['early_leave_penalty']);

        // Leaving 2 hours early (15:00 WIB on 17:00 shift => 120 minutes => 75,000)
        $twoHoursEarly = $service->resolveStatusAttributes([
            'shift_id' => $dayShift->id,
            'attendance_date' => '2026-04-07',
            'status' => 'present',
            'check_in_at' => '2026-04-07 08:00:00+07:00',
            'check_out_at' => '2026-04-07 15:00:00+07:00',
        ], $owner->id, 'Asia/Jakarta');

        $this->assertSame(120, $twoHoursEarly['early_leave_minutes']);
        $this->assertEquals(75_000.0, $twoHoursEarly['early_leave_penalty']);

        // Overnight shift 22:00..06:00 WIB, check-out at 04:00 WIB next day => 120 minutes early
        $nightEarly = $service->resolveStatusAttributes([
            'shift_id' => $nightShift->id,
            'attendance_date' => '2026-04-08',
            'status' => 'present',
            'check_in_at' => '2026-04-08 22:00:00+07:00',
            'check_out_at' => '2026-04-09 04:00:00+07:00',
        ], $owner->id, 'Asia/Jakarta');

        $this->assertSame(120, $nightEarly['early_leave_minutes']);
        $this->assertEquals(75_000.0, $nightEarly['early_leave_penalty']);
    }

    public function test_early_leave_progressive_penalty_syncs_and_enters_payroll_denda_breakdown(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        CompanySetting::query()->create([
            'user_id' => $owner->id,
            'name' => 'PT Payroll Pulang Awal',
            'working_days_type' => '5_days',
            'active_working_days' => 22,
            'early_leave_penalty_enabled' => true,
            'early_leave_tolerance_minutes' => 0,
            'early_leave_penalty_type' => 'progressive',
            'early_leave_base_penalty_minutes' => 30,
            'early_leave_base_penalty_amount' => 25_000,
            'early_leave_incremental_penalty_amount' => 15_000,
            'early_leave_incremental_unit_minutes' => 30,
        ]);

        $shift = WorkShift::query()->create([
            'user_id' => $owner->id,
            'code' => 'REG-TEST',
            'name' => 'Shift Reguler',
            'start_time' => '08:00:00',
            'end_time' => '17:00:00',
            'is_day_off' => false,
            'is_wfa' => false,
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $owner->id,
            'hire_date' => '2026-01-01',
            'timezone' => 'Asia/Jakarta',
            'base_salary' => 5_000_000,
            'pph21_method' => 'none',
            'pph21_enabled' => false,
            'bpjs_kesehatan_enabled' => false,
            'bpjs_ketenagakerjaan_enabled' => false,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        EmployeeSchedule::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'work_shift_id' => $shift->id,
            'work_date' => '2026-04-10',
            'shift_code' => $shift->code,
            'is_day_off' => false,
        ]);

        // Initial check-in at 08:00 without check-out yet
        $attendance = EmployeeAttendance::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'shift_id' => $shift->id,
            'attendance_date' => '2026-04-10',
            'timezone' => 'Asia/Jakarta',
            'status' => 'present',
            'check_in_at' => '2026-04-10 08:00:00',
        ]);

        // Clock-out 2 hours early via HRIS update endpoint -> 120m => 25,000 + floor(90/30)*15,000 = 70,000
        $this->actingAs($owner)
            ->withHeader('X-Timezone', 'Asia/Jakarta')
            ->put(route('hris.attendances.update', $attendance), [
                'employee_id' => $employee->id,
                'shift_id' => $shift->id,
                'attendance_date' => '2026-04-10',
                'status' => 'present',
                'check_in_at' => '2026-04-10 08:00:00',
                'check_out_at' => '2026-04-10 15:00:00',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $attendance->refresh();
        $this->assertSame(120, $attendance->early_leave_minutes);
        $this->assertEquals(70_000.0, (float) $attendance->early_leave_penalty);

        $this->actingAs($owner)
            ->post(route('hris.payrolls.generate'), ['period' => '2026-04'])
            ->assertRedirect();

        $run = PayrollRun::query()->where('user_id', $owner->id)->where('period', '2026-04')->latest('id')->firstOrFail();
        /** @var PayrollItem $item */
        $item = $run->items()->where('employee_id', $employee->id)->firstOrFail();

        $this->assertEquals(70_000.0, (float) $item->denda_deduction);
        $earlyEntry = collect($item->denda_breakdown)->firstWhere('id', 'early_'.$attendance->id);
        $this->assertNotNull($earlyEntry);
        $this->assertSame('early_leave_attendance', $earlyEntry['type']);
        $this->assertEquals(70_000.0, (float) $earlyEntry['amount']);

        // Revert single denda item works through existing PayrollController::revertDenda endpoint
        $this->actingAs($owner)
            ->post(route('hris.payrolls.items.revert-denda', [$run, $item]), [
                'denda_id' => 'early_'.$attendance->id,
                'action' => 'revert',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $item->refresh();
        $this->assertEquals(0.0, (float) $item->denda_deduction);
    }
}
