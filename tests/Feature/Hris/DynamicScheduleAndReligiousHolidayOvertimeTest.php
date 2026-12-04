<?php

namespace Tests\Feature\Hris;

use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\EmployeeSchedule;
use App\Models\OvertimeRequest;
use App\Models\PayrollRun;
use App\Models\PublicHoliday;
use App\Models\User;
use App\Services\AutoOvertimeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DynamicScheduleAndReligiousHolidayOvertimeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_dynamic_shifts_and_apply_weekly_pattern(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $employee = Employee::factory()->create([
            'user_id' => $owner->id,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        // Ensure 5-hour shift (08:00-13:00), 6-hour shift (08:00-14:00), and minute-accurate shift (08:30-13:30)
        $this->actingAs($owner)
            ->post(route('hris.schedules.shifts.store'), [
                'name' => 'Shift 5 Jam',
                'start_time' => '08:00',
                'end_time' => '13:00',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->actingAs($owner)
            ->post(route('hris.schedules.shifts.store'), [
                'name' => 'Shift 6 Jam',
                'start_time' => '08:00',
                'end_time' => '14:00',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->actingAs($owner)
            ->post(route('hris.schedules.shifts.store'), [
                'name' => 'Shift Setengah Jam',
                'start_time' => '08:30',
                'end_time' => '13:30',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('work_shifts', ['user_id' => $owner->id, 'code' => '0813']);
        $this->assertDatabaseHas('work_shifts', ['user_id' => $owner->id, 'code' => '0814']);
        $this->assertDatabaseHas('work_shifts', ['user_id' => $owner->id, 'code' => '0830-1330']);

        // 2026-05-04 (Monday) to 2026-05-10 (Sunday)
        $this->actingAs($owner)
            ->post(route('hris.schedules.roster'), [
                'apply_scope' => 'single',
                'employee_id' => $employee->id,
                'start_date' => '2026-05-04',
                'end_date' => '2026-05-10',
                'pattern_mode' => 'weekly',
                'weekly_pattern' => [
                    '1' => '0813',
                    '2' => '0813',
                    '3' => '0813',
                    '4' => '0813',
                    '5' => '0813',
                    '6' => '0814',
                    '7' => 'OFF',
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertTrue(
            EmployeeSchedule::query()->where('employee_id', $employee->id)->whereDate('work_date', '2026-05-04')->where('shift_code', '0813')->where('is_day_off', false)->exists()
        );
        $this->assertTrue(
            EmployeeSchedule::query()->where('employee_id', $employee->id)->whereDate('work_date', '2026-05-08')->where('shift_code', '0813')->where('is_day_off', false)->exists()
        );
        $this->assertTrue(
            EmployeeSchedule::query()->where('employee_id', $employee->id)->whereDate('work_date', '2026-05-09')->where('shift_code', '0814')->where('is_day_off', false)->exists()
        );
        $this->assertTrue(
            EmployeeSchedule::query()->where('employee_id', $employee->id)->whereDate('work_date', '2026-05-10')->where('shift_code', 'OFF')->where('is_day_off', true)->exists()
        );
    }

    public function test_working_on_explicit_religious_holiday_pays_overtime_instead_of_daily_wage(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        CompanySetting::query()->create([
            'user_id' => $owner->id,
            'name' => 'PT Toleransi Agama',
            'working_days_type' => '5_days',
            'active_working_days' => 22,
            'overtime_calculation_mode' => 'hourly',
            'overtime_rate_type' => 'fixed',
            'overtime_fixed_rate_per_hour' => 25_000,
            'auto_overtime_from_attendance' => false,
        ]);

        $hinduDw = Employee::factory()->create([
            'user_id' => $owner->id,
            'hire_date' => '2026-01-01',
            'religion' => 'Hindu',
            'employment_type' => 'DW',
            'daily_wage' => 200_000,
            'base_salary' => 0,
            'pph21_method' => 'none',
            'pph21_enabled' => false,
            'bpjs_kesehatan_enabled' => false,
            'bpjs_ketenagakerjaan_enabled' => false,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        $muslimDw = Employee::factory()->create([
            'user_id' => $owner->id,
            'hire_date' => '2026-01-01',
            'religion' => 'Islam',
            'employment_type' => 'DW',
            'daily_wage' => 200_000,
            'base_salary' => 0,
            'pph21_method' => 'none',
            'pph21_enabled' => false,
            'bpjs_kesehatan_enabled' => false,
            'bpjs_ketenagakerjaan_enabled' => false,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        // Tag 2026-05-12 specifically as Hindu holiday; only Hindu employee receives auto OFF schedule.
        $this->actingAs($owner)
            ->post(route('hris.schedules.holidays.store'), [
                'date' => '2026-05-12',
                'name' => 'Hari Suci Galungan (Khusus Hindu)',
                'holiday_type' => 'national',
                'religion' => 'Hindu',
                'apply_to_schedule' => true,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertTrue(
            PublicHoliday::query()->where('user_id', $owner->id)->whereDate('date', '2026-05-12')->where('religion', 'Hindu')->exists()
        );
        $this->assertTrue(
            EmployeeSchedule::query()->where('employee_id', $hinduDw->id)->whereDate('work_date', '2026-05-12')->value('is_day_off') == true
        );
        $this->assertFalse(
            EmployeeSchedule::query()->where('employee_id', $muslimDw->id)->whereDate('work_date', '2026-05-12')->exists()
        );

        // Also create a general national holiday with NO explicit religion (must NOT trigger religious overtime per business rule)
        PublicHoliday::query()->create([
            'user_id' => $owner->id,
            'date' => '2026-05-01',
            'name' => 'Hari Buruh Umum',
            'holiday_type' => 'national',
            'religion' => null,
            'is_national_holiday' => true,
        ]);

        // Normal workday (2026-05-11) for both DW employees => daily_wage applies
        foreach ([$hinduDw, $muslimDw] as $emp) {
            EmployeeAttendance::query()->create([
                'user_id' => $owner->id,
                'employee_id' => $emp->id,
                'attendance_date' => '2026-05-11',
                'status' => 'present',
                'check_in_at' => '2026-05-11 08:00:00',
                'check_out_at' => '2026-05-11 16:00:00',
            ]);
        }

        // General national holiday work (2026-05-01, religion=null) => normal daily wage, NO auto religious overtime
        $generalHolidayAtt = EmployeeAttendance::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $hinduDw->id,
            'attendance_date' => '2026-05-01',
            'status' => 'present',
            'check_in_at' => '2026-05-01 08:00:00',
            'check_out_at' => '2026-05-01 12:00:00',
        ]);
        app(AutoOvertimeService::class)->syncFromAttendance($generalHolidayAtt, $owner->id);
        $this->assertDatabaseMissing('overtime_requests', [
            'employee_id' => $hinduDw->id,
            'work_date' => '2026-05-01',
        ]);

        // Both clock in & out on 2026-05-12 (08:00 - 12:00 = 4 hours) -> ONLY Hindu gets religious holiday overtime!
        $hinduHolidayAtt = EmployeeAttendance::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $hinduDw->id,
            'attendance_date' => '2026-05-12',
            'status' => 'present',
            'check_in_at' => '2026-05-12 08:00:00',
            'check_out_at' => '2026-05-12 12:00:00',
        ]);
        $muslimWorkAtt = EmployeeAttendance::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $muslimDw->id,
            'attendance_date' => '2026-05-12',
            'status' => 'present',
            'check_in_at' => '2026-05-12 08:00:00',
            'check_out_at' => '2026-05-12 12:00:00',
        ]);

        $autoService = app(AutoOvertimeService::class);
        $autoService->syncFromAttendance($hinduHolidayAtt, $owner->id);
        $autoService->syncFromAttendance($muslimWorkAtt, $owner->id);

        $this->assertTrue(
            OvertimeRequest::query()
                ->where('employee_id', $hinduDw->id)
                ->whereDate('work_date', '2026-05-12')
                ->where('status', 'approved')
                ->where('total_hours', 4.00)
                ->exists()
        );
        $this->assertFalse(
            OvertimeRequest::query()->where('employee_id', $muslimDw->id)->whereDate('work_date', '2026-05-12')->exists()
        );

        $this->actingAs($owner)
            ->post(route('hris.payrolls.generate'), ['period' => '2026-05'])
            ->assertRedirect();

        $run = PayrollRun::query()->where('user_id', $owner->id)->where('period', '2026-05')->latest('id')->firstOrFail();
        $hinduItem = $run->items()->where('employee_id', $hinduDw->id)->firstOrFail();
        $muslimItem = $run->items()->where('employee_id', $muslimDw->id)->firstOrFail();

        // Hindu DW: 2 regular attendance days (May 1 & May 11) * 200,000 = 400,000 (May 12 excluded from daily wage!), + 4h * 25,000 = 100,000 overtime
        $this->assertEquals(400_000.0, (float) $hinduItem->base_salary);
        $this->assertEquals(100_000.0, (float) $hinduItem->overtime_pay);

        // Muslim DW: 2 normal attendance days (May 11 & May 12) * 200,000 = 400,000, 0 overtime
        $this->assertEquals(400_000.0, (float) $muslimItem->base_salary);
        $this->assertEquals(0.0, (float) $muslimItem->overtime_pay);
    }
}
