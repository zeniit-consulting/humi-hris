<?php

namespace Tests\Feature\Hris;

use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\EmployeeAllowance;
use App\Models\EmployeeAttendance;
use App\Models\User;
use App\Services\PayrollGenerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DailyAllowanceHalfPayTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_26_days_salary_with_late_or_early_departure_matches_half_day_example(): void
    {
        foreach (['late', 'early', 'both', 'exact_limit'] as $case) {
            $owner = User::factory()->create();
            $shift = \App\Models\WorkShift::query()->create(['user_id' => $owner->id, 'code' => 'DAY', 'name' => 'Day', 'start_time' => '08:00', 'end_time' => '17:00', 'is_day_off' => false]);
            CompanySetting::query()->create([
                'user_id' => $owner->id, 'working_days_type' => '6_days', 'active_working_days' => 26,
                'daily_allowance_half_pay_enabled' => true, 'daily_allowance_late_hours' => 2, 'daily_allowance_early_hours' => 2,
            ]);
            $employee = Employee::factory()->create([
                'user_id' => $owner->id, 'hire_date' => '2025-01-01', 'base_salary' => 2600000,
                'pph21_enabled' => false, 'pph21_method' => 'none', 'employment_type' => 'PKWTT',
                'employment_status' => 'active', 'is_active' => true, 'is_whitelisted' => false,
                'bpjs_kesehatan_enabled' => false, 'bpjs_ketenagakerjaan_enabled' => false,
            ]);
            foreach (['Tunjangan Makan', 'Tunjangan Transport'] as $name) {
                EmployeeAllowance::query()->create(['user_id' => $owner->id, 'employee_id' => $employee->id, 'name' => $name, 'calculation_type' => 'daily', 'amount' => 25000, 'is_active' => true]);
            }
            for ($day = Carbon::parse('2026-03-01'); $day->month === 3; $day->addDay()) {
                if ($day->isSunday()) {
                    continue;
                }
                $lateMinutes = $day->day === 2 ? (in_array($case, ['late', 'both'], true) ? 121 : ($case === 'exact_limit' ? 120 : 0)) : 0;
                $earlyMinutes = $day->day === 2 ? (in_array($case, ['early', 'both'], true) ? 121 : ($case === 'exact_limit' ? 120 : 0)) : 0;
                $attendance = EmployeeAttendance::query()->create([
                    'user_id' => $owner->id, 'employee_id' => $employee->id, 'attendance_date' => $day->toDateString(),
                    'shift_id' => $shift->id, 'timezone' => config('app.timezone'),
                    'status' => 'present', 'check_in_at' => $day->copy()->setTime(8, 0)->addMinutes($lateMinutes), 'check_out_at' => $day->copy()->setTime(17, 0)->subMinutes($earlyMinutes),
                ]);
                if ($day->day === 2) {
                    $attendance->updateQuietly([
                        'late_minutes' => in_array($case, ['late', 'both'], true) ? 121 : ($case === 'exact_limit' ? 120 : 0),
                        'early_leave_minutes' => in_array($case, ['early', 'both'], true) ? 121 : ($case === 'exact_limit' ? 120 : 0),
                    ]);
                }
            }
            $run = app(PayrollGenerationService::class)->generateForPeriod($owner->id, '2026-03', selectedEmployeeIds: [$employee->id]);
            $item = $run->items()->sole();
            $this->assertEquals(2600000, $item->base_salary, $case);
            $this->assertEquals(650000, $item->allowance_breakdown['Tunjangan Makan'], $case);
            $this->assertEquals(650000, $item->allowance_breakdown['Tunjangan Transport'], $case);
            $this->assertEquals($case === 'exact_limit' ? 0 : 50000, $item->denda_deduction, $case);
            $this->assertEquals($case === 'exact_limit' ? 0 : 25000, $item->manual_deduction_total, $case);
            $this->assertEquals($case === 'exact_limit' ? 3900000 : 3825000, $item->net_salary, $case);
        }
    }

    public function test_generated_payroll_keeps_allowance_full_and_adds_deduction_once_after_repeated_edits(): void
    {
        $owner = User::factory()->create();
        CompanySetting::query()->create([
            'user_id' => $owner->id, 'working_days_type' => '5_days', 'active_working_days' => 22,
            'daily_allowance_half_pay_enabled' => true, 'daily_allowance_late_hours' => 2, 'daily_allowance_early_hours' => 2,
        ]);
        $employee = Employee::factory()->create(['user_id' => $owner->id, 'hire_date' => '2025-01-01', 'pph21_method' => 'none', 'employment_type' => 'PKWTT', 'employment_status' => 'active', 'is_active' => true]);
        EmployeeAllowance::query()->create(['user_id' => $owner->id, 'employee_id' => $employee->id, 'name' => 'Tunjangan Makan', 'calculation_type' => 'daily', 'amount' => 20000, 'is_active' => true]);
        $attendance = EmployeeAttendance::query()->create([
            'user_id' => $owner->id, 'employee_id' => $employee->id, 'attendance_date' => '2026-03-02',
            'status' => 'present', 'check_in_at' => '2026-03-02 11:00:00', 'check_out_at' => '2026-03-02 17:00:00',
        ]);
        $attendance->updateQuietly(['late_minutes' => 121]);
        $run = app(PayrollGenerationService::class)->generateForPeriod($owner->id, '2026-03', selectedEmployeeIds: [$employee->id]);
        $item = $run->items()->sole();
        $label = 'Potongan 50% Tunjangan Makan (terlambat/pulang awal)';
        $this->assertEquals(20000, $item->allowance_breakdown['Tunjangan Makan']);
        $this->assertEquals(10000, $item->manual_deduction_breakdown[$label]);
        $adjustments = app(\App\Services\PayrollAdjustmentService::class);
        foreach ([2, 3] as $days) {
            $adjustments->update($item, ['proration_payable_days' => $days, 'manual_deductions' => [
                ['name' => $label, 'amount' => 10000], ['name' => 'Potongan Lain', 'amount' => 5000],
            ]]);
            $item->refresh();
            $this->assertEquals(20000 * $days, $item->allowance_breakdown['Tunjangan Makan']);
            $this->assertEquals(10000, $item->manual_deduction_breakdown[$label]);
            $this->assertEquals(15000, $item->manual_deduction_total);
        }
        $adjustments->update($item, ['proration_payable_days' => 0]);
        $this->assertEquals(5000, $item->fresh()->manual_deduction_total);
    }

    public function test_only_selected_daily_allowances_receive_half_pay_above_threshold_once_per_day(): void
    {
        $owner = User::factory()->create();
        $employee = Employee::factory()->create(['user_id' => $owner->id, 'hire_date' => '2025-01-01']);
        foreach (['Tunjangan Makan' => 'daily', 'Tunjangan Transport' => 'daily', 'Tunjangan Lain' => 'daily', 'Jabatan' => 'monthly'] as $name => $type) {
            EmployeeAllowance::query()->create(['user_id' => $owner->id, 'employee_id' => $employee->id, 'name' => $name, 'calculation_type' => $type, 'amount' => 20000, 'is_active' => true]);
        }
        foreach (['2026-12-01' => [120, 120], '2026-12-02' => [121, 0], '2026-12-03' => [0, 121], '2026-12-04' => [121, 121]] as $date => [$late, $early]) {
            $row = EmployeeAttendance::query()->create(['user_id' => $owner->id, 'employee_id' => $employee->id, 'attendance_date' => $date, 'status' => 'present']);
            $row->updateQuietly(['late_minutes' => $late, 'early_leave_minutes' => $early]);
        }
        $setting = new CompanySetting(['daily_allowance_half_pay_enabled' => true, 'daily_allowance_late_hours' => 2, 'daily_allowance_early_hours' => 2]);
        $method = new \ReflectionMethod(PayrollGenerationService::class, 'resolveAllowanceBreakdown');
        $dates = array_fill_keys(['2026-12-01', '2026-12-02', '2026-12-03', '2026-12-04'], true);
        $result = $method->invoke(app(PayrollGenerationService::class), $employee->load('allowances'), Carbon::parse('2026-12-01'), Carbon::parse('2026-12-31'), 1, $setting, $dates);
        $this->assertEquals(80000, $result['breakdown']['Tunjangan Makan']);
        $this->assertEquals(80000, $result['breakdown']['Tunjangan Transport']);
        $this->assertEquals(30000, $result['daily_details']['Tunjangan Makan']['half_pay_deduction']);
        $this->assertEquals(30000, $result['daily_details']['Tunjangan Transport']['half_pay_deduction']);
        $this->assertEquals(80000, $result['breakdown']['Tunjangan Lain']);
        $this->assertEquals(20000, $result['breakdown']['Jabatan']);
        $this->assertCount(3, $result['daily_details']['Tunjangan Makan']['half_pay_dates']);
        $setting->daily_allowance_half_pay_enabled = false;
        $result = $method->invoke(app(PayrollGenerationService::class), $employee, Carbon::parse('2026-12-01'), Carbon::parse('2026-12-31'), 1, $setting, $dates);
        $this->assertEquals(80000, $result['breakdown']['Tunjangan Makan']);
    }

    public function test_renaming_or_deleting_half_pay_deduction_in_editor_does_not_readd_system_label(): void
    {
        $owner = User::factory()->create();
        CompanySetting::query()->create([
            'user_id' => $owner->id, 'working_days_type' => '5_days', 'active_working_days' => 22,
            'daily_allowance_half_pay_enabled' => true, 'daily_allowance_late_hours' => 2, 'daily_allowance_early_hours' => 2,
        ]);
        $employee = Employee::factory()->create([
            'user_id' => $owner->id, 'hire_date' => '2025-01-01', 'pph21_method' => 'none',
            'employment_type' => 'PKWTT', 'employment_status' => 'active', 'is_active' => true,
        ]);
        EmployeeAllowance::query()->create([
            'user_id' => $owner->id, 'employee_id' => $employee->id,
            'name' => 'Tunjangan Makan', 'calculation_type' => 'daily', 'amount' => 25000, 'is_active' => true,
        ]);
        $attendance = EmployeeAttendance::query()->create([
            'user_id' => $owner->id, 'employee_id' => $employee->id, 'attendance_date' => '2026-03-02',
            'status' => 'present', 'check_in_at' => '2026-03-02 11:00:00', 'check_out_at' => '2026-03-02 17:00:00',
        ]);
        $attendance->updateQuietly(['late_minutes' => 121]);

        $run = app(PayrollGenerationService::class)->generateForPeriod($owner->id, '2026-03', selectedEmployeeIds: [$employee->id]);
        $item = $run->items()->sole();
        $systemLabel = 'Potongan 50% Tunjangan Makan (terlambat/pulang awal)';
        $renamedLabel = 'Potongan 50% Tunjangan Makan (Kerja setengah hari)';
        $this->assertArrayHasKey($systemLabel, $item->manual_deduction_breakdown);

        $adjustments = app(\App\Services\PayrollAdjustmentService::class);

        // 1. Rename label -> system label must NOT be re-added
        $adjustments->update($item, [
            'manual_deductions' => [
                ['name' => $renamedLabel, 'amount' => 12500],
            ],
        ]);
        $item->refresh();
        $this->assertArrayNotHasKey($systemLabel, $item->manual_deduction_breakdown);
        $this->assertEquals(12500, $item->manual_deduction_breakdown[$renamedLabel]);
        $this->assertEquals(12500, $item->manual_deduction_total);

        // 2. Delete row completely -> must stay deleted after save
        $adjustments->update($item, [
            'manual_deductions' => [],
        ]);
        $item->refresh();
        $this->assertSame([], $item->manual_deduction_breakdown);
        $this->assertEquals(0, $item->manual_deduction_total);
    }
}
