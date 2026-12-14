<?php

namespace Tests\Feature\Hris;

use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\EmployeeSchedule;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\PayrollRun;
use App\Models\PublicHoliday;
use App\Models\User;
use App\Models\WorkShift;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScheduledDailyPayrollTest extends TestCase
{
    use RefreshDatabase;

    public function test_schedule_scheme_pays_leave_excludes_off_alpha_unpaid_and_adds_national_holiday_bonus(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        CompanySetting::query()->updateOrCreate(['user_id' => $owner->id], ['name' => 'Schedule payroll', 'use_scheduled_daily_payroll' => true, 'active_working_days' => 26, 'working_days_type' => 'fixed', 'late_penalty_enabled' => false, 'late_half_day_enabled' => false, 'early_leave_penalty_enabled' => false]);
        $employee = Employee::factory()->create(['user_id' => $owner->id, 'hire_date' => '2026-01-01', 'employment_type' => 'PKWTT', 'employment_status' => 'active', 'is_active' => true, 'base_salary' => 4654000, 'pph21_enabled' => false, 'pph21_method' => 'none', 'bpjs_kesehatan_enabled' => false, 'bpjs_ketenagakerjaan_enabled' => false]);
        $shift = WorkShift::query()->create(['user_id' => $owner->id, 'code' => 'DAY7', 'name' => '7 jam', 'start_time' => '09:00', 'end_time' => '16:00', 'is_day_off' => false]);
        foreach (['Makan', 'Transport'] as $name) {
            $employee->allowances()->create(['user_id' => $owner->id, 'name' => $name, 'calculation_type' => 'daily', 'amount' => 25000, 'is_active' => true]);
        }
        for ($day = 1; $day <= 31; $day++) {
            $date = sprintf('2026-03-%02d', $day);
            EmployeeSchedule::query()->create(['user_id' => $owner->id, 'employee_id' => $employee->id, 'work_date' => $date, 'shift_code' => $shift->code, 'is_day_off' => $day > 26]);
            if ($day <= 26 && ! in_array($day, [5, 6, 7])) {
                EmployeeAttendance::query()->create(['user_id' => $owner->id, 'employee_id' => $employee->id, 'attendance_date' => $date, 'shift_id' => $shift->id, 'status' => 'present', 'timezone' => 'Asia/Makassar', 'check_in_at' => \Illuminate\Support\Carbon::parse($date.' 09:00', 'Asia/Makassar')->utc(), 'check_out_at' => \Illuminate\Support\Carbon::parse($date.' 16:00', 'Asia/Makassar')->utc()]);
            }
        }
        EmployeeAttendance::query()->create(['user_id' => $owner->id, 'employee_id' => $employee->id, 'attendance_date' => '2026-03-07', 'status' => 'absent']);
        foreach ([5 => 'sick', 6 => 'unpaid'] as $day => $type) {
            LeaveRequest::query()->create(['user_id' => $owner->id, 'employee_id' => $employee->id, 'leave_type' => $type, 'start_date' => '2026-03-0'.$day, 'end_date' => '2026-03-0'.$day, 'total_days' => 1, 'status' => 'approved']);
        }
        PublicHoliday::query()->create(['user_id' => $owner->id, 'date' => '2026-03-10', 'name' => 'Libur nasional', 'holiday_type' => 'national', 'is_national_holiday' => true]);
        foreach ([['2026-03-11', '17:00', '18:59', 1.98], ['2026-03-12', '17:00', '21:01', 4.02], ['2026-03-13', '17:00', '17:20', 0.33], ['2026-03-13', '18:00', '18:20', 0.33]] as [$date,$from,$to,$hours]) {
            OvertimeRequest::query()->create(['user_id' => $owner->id, 'employee_id' => $employee->id, 'work_date' => $date, 'start_time' => $from, 'end_time' => $to, 'total_hours' => $hours, 'is_event' => false, 'status' => 'approved']);
        }
        OvertimeRequest::query()->create(['user_id' => $owner->id, 'employee_id' => $employee->id, 'work_date' => '2026-03-10', 'start_time' => '09:00', 'end_time' => '16:00', 'total_hours' => 7, 'is_event' => false, 'status' => 'approved', 'reason' => 'Lembur masuk hari libur keagamaan (National holiday)']);
        $this->actingAs($owner)->post(route('hris.payrolls.generate'), ['period' => '2026-03'])->assertRedirect()->assertSessionHasNoErrors();
        $run = PayrollRun::query()->where('user_id', $owner->id)->where('period', '2026-03')->firstOrFail();
        $item = $run->items()->firstOrFail();
        $this->assertSame(26, $item->proration_working_days);
        $this->assertSame(24, $item->proration_payable_days);
        $this->assertEquals(4296000, $item->base_salary);
        $this->assertEquals(575000, $item->allowance_breakdown['Makan']);
        $this->assertEquals(575000, $item->allowance_breakdown['Transport']);
        $this->assertEquals(229000, array_sum($item->bonus_breakdown));
        $this->assertEquals(130000, $item->overtime_pay);
        $this->assertEquals(0, $item->unpaid_leave_deduction);
        $this->assertEquals(0, $item->denda_deduction);
        $this->assertEquals(5805000, $item->net_salary);
        $this->put(route('hris.payrolls.items.update', [$run, $item]), ['proration_payable_days' => 24])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertEquals(575000, $item->fresh()->allowance_breakdown['Makan']);
        $this->put(route('hris.payrolls.items.update', [$run, $item]), ['proration_payable_days' => 20])->assertRedirect()->assertSessionHasNoErrors();
        $item->refresh();
        $this->assertEquals(500000, $item->allowance_breakdown['Makan']);
        $this->assertEquals(500000, $item->allowance_breakdown['Transport']);
        $this->assertEquals(229000, array_sum($item->bonus_breakdown));
        $this->assertEquals(0, $item->unpaid_leave_deduction);
    }

    public function test_scheme_rounding_overtime_cap_and_maximum_payable_days(): void
    {
        $this->assertEquals(26000, \App\Support\ScheduledPayrollRules::hourlyRate(4654000));
        $this->assertEquals(25500, \App\Support\ScheduledPayrollRules::hourlyRate(4568200));
        $this->assertEquals(25000, \App\Support\ScheduledPayrollRules::hourlyRate(4550000));
        $entries = \App\Support\ScheduledPayrollRules::overtimeEntries([
            ['date' => 'A', 'minutes' => 29], ['date' => 'B', 'minutes' => 30], ['date' => 'C', 'minutes' => 90],
            ['date' => 'D', 'minutes' => 181], ['date' => 'E', 'minutes' => 20], ['date' => 'E', 'minutes' => 20],
        ]);
        $this->assertEquals([0, 0.5, 1.5, 3, 0.5], array_column($entries, 'hours'));
        $employee = new Employee;
        $schedules = new \Illuminate\Database\Eloquent\Collection;
        for ($day = 1; $day <= 31; $day++) {
            $schedules->push(new EmployeeSchedule(['work_date' => sprintf('2026-03-%02d', $day), 'is_day_off' => false]));
        }
        $employee->setRelation('schedules', $schedules);
        $employee->setRelation('leaveRequests', new \Illuminate\Database\Eloquent\Collection);
        $summary = ['valid_dates' => [], 'alpha_dates' => []];
        $from = \Illuminate\Support\Carbon::parse('2026-03-01');
        $to = \Illuminate\Support\Carbon::parse('2026-03-31');
        $this->assertSame(26, \App\Support\ScheduledPayrollRules::days($employee, $from, $to, $summary, [])['payable_days']);
        foreach ($schedules->take(10) as $schedule) {
            $schedule->is_day_off = true;
        }
        $this->assertSame(21, \App\Support\ScheduledPayrollRules::days($employee, $from, $to, $summary, [])['payable_days']);
    }

    public function test_admin_can_enable_schedule_scheme_and_it_forces_a_fixed_26_day_basis(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $this->actingAs($owner)->patch(route('settings.payroll.update'), [
            'active_working_days' => 22, 'working_days_type' => '5_days',
            'use_scheduled_daily_payroll' => true, 'auto_deduct_leave_for_missing_checkout' => false,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $setting = CompanySetting::query()->where('user_id', $owner->id)->firstOrFail();
        $this->assertTrue($setting->use_scheduled_daily_payroll);
        $this->assertSame(26, $setting->active_working_days);
        $this->assertSame('fixed', $setting->working_days_type);
    }

    public function test_working_a_national_holiday_on_the_last_day_adds_bonus_even_when_scheduled_off(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        CompanySetting::query()->updateOrCreate(['user_id' => $owner->id], ['name' => 'Holiday payroll', 'use_scheduled_daily_payroll' => true, 'working_days_type' => 'fixed', 'active_working_days' => 26]);
        $employee = Employee::factory()->create(['user_id' => $owner->id, 'hire_date' => '2026-01-01', 'base_salary' => 4654000, 'employment_type' => 'PKWTT', 'employment_status' => 'active', 'is_active' => true, 'pph21_method' => 'none', 'pph21_enabled' => false, 'bpjs_kesehatan_enabled' => false, 'bpjs_ketenagakerjaan_enabled' => false]);
        foreach (['Makan', 'Transport'] as $name) {
            $employee->allowances()->create(['user_id' => $owner->id, 'name' => $name, 'calculation_type' => 'daily', 'amount' => 25000, 'is_active' => true]);
        }
        EmployeeSchedule::query()->create(['user_id' => $owner->id, 'employee_id' => $employee->id, 'work_date' => '2026-03-31', 'shift_code' => 'OFF', 'is_day_off' => true]);
        EmployeeAttendance::query()->create(['user_id' => $owner->id, 'employee_id' => $employee->id, 'attendance_date' => '2026-03-31', 'status' => 'present', 'check_in_at' => '2026-03-31 09:00:00', 'check_out_at' => '2026-03-31 16:00:00']);
        PublicHoliday::query()->create(['user_id' => $owner->id, 'date' => '2026-03-31', 'name' => 'National holiday', 'holiday_type' => 'national', 'is_national_holiday' => true]);
        $this->actingAs($owner)->post(route('hris.payrolls.generate'), ['period' => '2026-03'])->assertRedirect()->assertSessionHasNoErrors();
        $item = PayrollRun::query()->where('user_id', $owner->id)->where('period', '2026-03')->firstOrFail()->items()->firstOrFail();
        $this->assertEquals(179000, $item->base_salary);
        $this->assertEquals(229000, array_sum($item->bonus_breakdown));
        $this->assertEquals(458000, $item->net_salary);
    }
}
