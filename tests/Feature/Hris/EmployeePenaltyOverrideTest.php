<?php

namespace Tests\Feature\Hris;

use App\Models\CompanySetting;
use App\Models\Division;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\Position;
use App\Models\User;
use App\Models\WorkShift;
use App\Services\AttendanceStatusService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EmployeePenaltyOverrideTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_store_update_and_clear_employee_penalty_overrides(): void
    {
        $this->withoutVite();

        $owner = User::factory()->create(['email_verified_at' => now()]);
        CompanySetting::query()->create([
            'user_id' => $owner->id,
            'name' => 'PT Override Test',
            'late_penalty_enabled' => true,
            'late_tolerance_minutes' => 15,
            'early_leave_penalty_enabled' => true,
            'early_leave_tolerance_minutes' => 0,
        ]);

        $division = Division::factory()->create([
            'user_id' => $owner->id,
            'code' => 'OPS',
        ]);
        $position = Position::factory()->create([
            'user_id' => $owner->id,
            'division_id' => $division->id,
            'code' => 'STF',
            'level' => '4',
        ]);

        $this->actingAs($owner)
            ->post(route('hris.employees.store'), [
                'full_name' => 'Andi Override',
                'hire_date' => '2026-04-01',
                'employment_status' => 'active',
                'employment_type' => 'PKWTT',
                'pph21_enabled' => false,
                'pph21_method' => 'none',
                'pph21_rate' => 0,
                'division_id' => $division->id,
                'position_id' => $position->id,
                'base_salary' => '6000000',
                'is_active' => true,
                'override_late_penalty' => true,
                'late_penalty_enabled' => true,
                'late_tolerance_minutes' => 5,
                'late_penalty_type' => 'tiered',
                'late_penalty_tiers' => [
                    ['from_minute' => 1, 'to_minute' => 30, 'penalty_amount' => 45000, 'description' => 'Terlambat khusus 1-30m'],
                ],
                'override_early_leave_penalty' => true,
                'early_leave_penalty_enabled' => true,
                'early_leave_tolerance_minutes' => 10,
                'early_leave_penalty_type' => 'progressive',
                'early_leave_base_penalty_minutes' => 20,
                'early_leave_base_penalty_amount' => 30000,
                'early_leave_incremental_penalty_amount' => 15000,
                'early_leave_incremental_unit_minutes' => 30,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $employee = Employee::query()->where('first_name', 'Andi Override')->firstOrFail();
        $this->assertTrue((bool) $employee->override_late_penalty);
        $this->assertTrue((bool) $employee->late_penalty_enabled);
        $this->assertSame(5, (int) $employee->late_tolerance_minutes);
        $this->assertSame('tiered', $employee->late_penalty_type);
        $this->assertSame(45000.0, (float) $employee->late_penalty_tiers[0]['penalty_amount']);

        $this->assertTrue((bool) $employee->override_early_leave_penalty);
        $this->assertTrue((bool) $employee->early_leave_penalty_enabled);
        $this->assertSame(10, (int) $employee->early_leave_tolerance_minutes);
        $this->assertSame('progressive', $employee->early_leave_penalty_type);
        $this->assertSame(20, (int) $employee->early_leave_base_penalty_minutes);
        $this->assertSame(30000.0, (float) $employee->early_leave_base_penalty_amount);

        $this->actingAs($owner)
            ->get(route('hris.employees.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('employees.data.0.override_late_penalty', true)
                ->where('employees.data.0.late_tolerance_minutes', 5)
                ->where('employees.data.0.override_early_leave_penalty', true)
                ->where('employees.data.0.early_leave_tolerance_minutes', 10)
                ->where('defaultPenaltySettings.late.tolerance_minutes', 15)
                ->where('defaultPenaltySettings.early_leave.penalty_type', 'tiered')
            );

        $this->actingAs($owner)
            ->put(route('hris.employees.update', $employee), [
                'full_name' => 'Andi Override',
                'employee_code' => $employee->employee_code,
                'hire_date' => '2026-04-01',
                'employment_status' => 'active',
                'employment_type' => 'PKWTT',
                'pph21_enabled' => false,
                'pph21_method' => 'none',
                'pph21_rate' => 0,
                'division_id' => $division->id,
                'position_id' => $position->id,
                'base_salary' => '6000000',
                'is_active' => true,
                'override_late_penalty' => false,
                'override_early_leave_penalty' => false,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $employee->refresh();
        $this->assertFalse((bool) $employee->override_late_penalty);
        $this->assertNull($employee->late_penalty_tiers);
        $this->assertFalse((bool) $employee->override_early_leave_penalty);
        $this->assertNull($employee->early_leave_base_penalty_amount);
    }

    public function test_attendance_and_sync_lateness_respect_per_employee_penalty_overrides(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        CompanySetting::query()->create([
            'user_id' => $owner->id,
            'name' => 'PT Multi Rule',
            'late_penalty_enabled' => true,
            'late_tolerance_minutes' => 15,
            'late_penalty_type' => 'tiered',
            'late_penalty_tiers' => [
                ['from_minute' => 1, 'to_minute' => 60, 'penalty_amount' => 25000, 'description' => 'Default Late'],
            ],
            'late_half_day_enabled' => true,
            'late_half_day_cutoff_minutes' => 60,
            'late_half_day_penalty_type' => 'nominal',
            'late_half_day_penalty_amount' => 100000,
            'early_leave_penalty_enabled' => true,
            'early_leave_tolerance_minutes' => 10,
            'early_leave_penalty_type' => 'tiered',
            'early_leave_penalty_tiers' => [
                ['from_minute' => 1, 'to_minute' => 120, 'penalty_amount' => 20000, 'description' => 'Default Early Leave'],
            ],
        ]);

        $shift = WorkShift::query()->create([
            'user_id' => $owner->id,
            'code' => 'REG-08',
            'name' => 'Shift Regular',
            'start_time' => '08:00:00',
            'end_time' => '17:00:00',
            'late_tolerance_minutes' => 15,
            'is_day_off' => false,
            'is_wfa' => false,
        ]);

        $defaultEmployee = Employee::factory()->create([
            'user_id' => $owner->id,
            'first_name' => 'Default',
            'last_name' => 'Staff',
            'override_late_penalty' => false,
            'override_early_leave_penalty' => false,
        ]);

        $customEmployee = Employee::factory()->create([
            'user_id' => $owner->id,
            'first_name' => 'Custom',
            'last_name' => 'Staff',
            'override_late_penalty' => true,
            'late_penalty_enabled' => true,
            'late_tolerance_minutes' => 30,
            'late_penalty_type' => 'tiered',
            'late_penalty_tiers' => [
                ['from_minute' => 1, 'to_minute' => 60, 'penalty_amount' => 90000, 'description' => 'Custom Late'],
            ],
            'override_early_leave_penalty' => true,
            'early_leave_penalty_enabled' => true,
            'early_leave_tolerance_minutes' => 0,
            'early_leave_penalty_type' => 'progressive',
            'early_leave_base_penalty_minutes' => 30,
            'early_leave_base_penalty_amount' => 50000,
            'early_leave_incremental_penalty_amount' => 10000,
            'early_leave_incremental_unit_minutes' => 30,
        ]);

        $exemptEmployee = Employee::factory()->create([
            'user_id' => $owner->id,
            'first_name' => 'Exempt',
            'last_name' => 'Lead',
            'override_late_penalty' => true,
            'late_penalty_enabled' => false,
            'late_tolerance_minutes' => 15,
            'override_early_leave_penalty' => true,
            'early_leave_penalty_enabled' => false,
            'early_leave_tolerance_minutes' => 0,
        ]);

        $service = app(AttendanceStatusService::class);

        // 08:25 WIB check-in (25m late): Default => late (25,000); Custom (30m tol) => present (0)
        $defaultAt0825 = $service->resolveStatusAttributes([
            'employee_id' => $defaultEmployee->id,
            'shift_id' => $shift->id,
            'attendance_date' => '2026-04-06',
            'check_in_at' => '2026-04-06 08:25:00+07:00',
            'check_out_at' => '2026-04-06 16:00:00+07:00',
        ], $owner->id, 'Asia/Jakarta');

        $this->assertSame('late', $defaultAt0825['status']);
        $this->assertSame(25000.0, (float) $defaultAt0825['late_penalty']);
        $this->assertSame(60, $defaultAt0825['early_leave_minutes']);
        $this->assertSame(20000.0, (float) $defaultAt0825['early_leave_penalty']);

        $customAt0825 = $service->resolveStatusAttributes([
            'employee_id' => $customEmployee->id,
            'shift_id' => $shift->id,
            'attendance_date' => '2026-04-06',
            'check_in_at' => '2026-04-06 08:25:00+07:00',
            'check_out_at' => '2026-04-06 16:00:00+07:00',
        ], $owner->id, 'Asia/Jakarta');

        $this->assertSame('present', $customAt0825['status']);
        $this->assertSame(0.0, (float) $customAt0825['late_penalty']);
        // 60m early: base 30m = 50,000 + ceil((60-30)/30)*10,000 = 60,000
        $this->assertSame(60, $customAt0825['early_leave_minutes']);
        $this->assertSame(60000.0, (float) $customAt0825['early_leave_penalty']);

        // 09:05 WIB check-in (65m late, hits company half-day cutoff) for Exempt => late status but 0 penalty
        $exemptAt0905 = $service->resolveStatusAttributes([
            'employee_id' => $exemptEmployee->id,
            'shift_id' => $shift->id,
            'attendance_date' => '2026-04-06',
            'check_in_at' => '2026-04-06 09:05:00+07:00',
            'check_out_at' => '2026-04-06 16:00:00+07:00',
        ], $owner->id, 'Asia/Jakarta');

        $this->assertSame('late', $exemptAt0905['status']);
        $this->assertSame(0.0, (float) $exemptAt0905['late_penalty']);
        $this->assertSame(0.0, (float) $exemptAt0905['early_leave_penalty']);

        // Verify syncLateness applies each employee's effective rule independently in batch
        EmployeeAttendance::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $defaultEmployee->id,
            'shift_id' => $shift->id,
            'attendance_date' => '2026-04-07',
            'check_in_at' => Carbon::parse('2026-04-07 08:40:00', 'Asia/Jakarta')->utc(),
            'check_out_at' => Carbon::parse('2026-04-07 16:00:00', 'Asia/Jakarta')->utc(),
            'status' => 'present',
            'timezone' => 'Asia/Jakarta',
        ]);
        EmployeeAttendance::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $customEmployee->id,
            'shift_id' => $shift->id,
            'attendance_date' => '2026-04-07',
            'check_in_at' => Carbon::parse('2026-04-07 08:40:00', 'Asia/Jakarta')->utc(),
            'check_out_at' => Carbon::parse('2026-04-07 16:00:00', 'Asia/Jakarta')->utc(),
            'status' => 'present',
            'timezone' => 'Asia/Jakarta',
        ]);
        EmployeeAttendance::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $exemptEmployee->id,
            'shift_id' => $shift->id,
            'attendance_date' => '2026-04-07',
            'check_in_at' => Carbon::parse('2026-04-07 09:05:00', 'Asia/Jakarta')->utc(),
            'check_out_at' => Carbon::parse('2026-04-07 16:00:00', 'Asia/Jakarta')->utc(),
            'status' => 'late',
            'late_penalty' => 25000,
            'early_leave_penalty' => 20000,
            'timezone' => 'Asia/Jakarta',
        ]);

        $service->syncLateness($owner->id, '2026-04-07', '2026-04-07');

        $this->assertSame(25000.0, (float) EmployeeAttendance::query()->where('employee_id', $defaultEmployee->id)->whereDate('attendance_date', '2026-04-07')->value('late_penalty'));
        $this->assertSame(20000.0, (float) EmployeeAttendance::query()->where('employee_id', $defaultEmployee->id)->whereDate('attendance_date', '2026-04-07')->value('early_leave_penalty'));
        $this->assertSame(90000.0, (float) EmployeeAttendance::query()->where('employee_id', $customEmployee->id)->whereDate('attendance_date', '2026-04-07')->value('late_penalty'));
        $this->assertSame(60000.0, (float) EmployeeAttendance::query()->where('employee_id', $customEmployee->id)->whereDate('attendance_date', '2026-04-07')->value('early_leave_penalty'));
        $this->assertSame(0.0, (float) EmployeeAttendance::query()->where('employee_id', $exemptEmployee->id)->whereDate('attendance_date', '2026-04-07')->value('late_penalty'));
        $this->assertSame(0.0, (float) EmployeeAttendance::query()->where('employee_id', $exemptEmployee->id)->whereDate('attendance_date', '2026-04-07')->value('early_leave_penalty'));
    }

    public function test_payroll_generation_applies_employee_penalty_overrides(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        CompanySetting::query()->create([
            'user_id' => $owner->id,
            'name' => 'PT Payroll Override',
            'payroll_cutoff_day' => 'end_of_month',
            'late_penalty_enabled' => true,
            'late_tolerance_minutes' => 15,
            'late_penalty_type' => 'tiered',
            'late_penalty_tiers' => [
                ['from_minute' => 1, 'to_minute' => 60, 'penalty_amount' => 25000, 'description' => 'Default Late'],
            ],
            'early_leave_penalty_enabled' => true,
            'early_leave_tolerance_minutes' => 0,
            'early_leave_penalty_type' => 'tiered',
            'early_leave_penalty_tiers' => [
                ['from_minute' => 1, 'to_minute' => 120, 'penalty_amount' => 30000, 'description' => 'Default Early Leave'],
            ],
        ]);

        $shift = WorkShift::query()->create([
            'user_id' => $owner->id,
            'code' => 'PAY-09',
            'name' => 'Shift Payroll',
            'start_time' => '09:00:00',
            'end_time' => '18:00:00',
            'late_tolerance_minutes' => 15,
            'is_day_off' => false,
            'is_wfa' => false,
        ]);

        $regularEmployee = Employee::factory()->create([
            'user_id' => $owner->id,
            'first_name' => 'Regular',
            'last_name' => 'One',
            'hire_date' => '2026-01-01',
            'timezone' => 'Asia/Jakarta',
            'base_salary' => 5_000_000,
            'pph21_enabled' => false,
            'pph21_method' => 'none',
            'bpjs_kesehatan_enabled' => false,
            'bpjs_ketenagakerjaan_enabled' => false,
            'employment_status' => 'active',
            'is_active' => true,
        ]);

        $customEmployee = Employee::factory()->create([
            'user_id' => $owner->id,
            'first_name' => 'Overridden',
            'last_name' => 'Two',
            'hire_date' => '2026-01-01',
            'timezone' => 'Asia/Jakarta',
            'base_salary' => 5_000_000,
            'pph21_enabled' => false,
            'pph21_method' => 'none',
            'bpjs_kesehatan_enabled' => false,
            'bpjs_ketenagakerjaan_enabled' => false,
            'employment_status' => 'active',
            'is_active' => true,
            'override_late_penalty' => true,
            'late_penalty_enabled' => true,
            'late_tolerance_minutes' => 10,
            'late_penalty_type' => 'tiered',
            'late_penalty_tiers' => [
                ['from_minute' => 1, 'to_minute' => 60, 'penalty_amount' => 70000, 'description' => 'Custom Late'],
            ],
            'override_early_leave_penalty' => true,
            'early_leave_penalty_enabled' => false,
            'early_leave_tolerance_minutes' => 0,
        ]);

        $attendances = [];
        foreach ([$regularEmployee, $customEmployee] as $emp) {
            $attendances[$emp->id] = EmployeeAttendance::query()->create([
                'user_id' => $owner->id,
                'employee_id' => $emp->id,
                'shift_id' => $shift->id,
                'attendance_date' => '2026-04-08',
                'check_in_at' => Carbon::parse('2026-04-08 09:20:00', 'Asia/Jakarta')->utc(),
                'check_out_at' => Carbon::parse('2026-04-08 17:00:00', 'Asia/Jakarta')->utc(),
                'status' => 'late',
                'late_minutes' => 20,
                'early_leave_minutes' => 60,
                'timezone' => 'Asia/Jakarta',
            ]);
        }

        $this->actingAs($owner)
            ->post(route('hris.payrolls.generate'), [
                'period' => '2026-04',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $run = PayrollRun::query()->where('user_id', $owner->id)->latest('id')->firstOrFail();

        $regularItem = PayrollItem::query()
            ->where('payroll_run_id', $run->id)
            ->where('employee_id', $regularEmployee->id)
            ->firstOrFail();
        $customItem = PayrollItem::query()
            ->where('payroll_run_id', $run->id)
            ->where('employee_id', $customEmployee->id)
            ->firstOrFail();

        $regularLate = collect($regularItem->denda_breakdown)->firstWhere('id', 'late_'.$attendances[$regularEmployee->id]->id);
        $regularEarly = collect($regularItem->denda_breakdown)->firstWhere('id', 'early_'.$attendances[$regularEmployee->id]->id);
        $this->assertSame(55000.0, (float) $regularItem->denda_deduction);
        $this->assertSame(25000.0, (float) ($regularLate['amount'] ?? 0));
        $this->assertSame(30000.0, (float) ($regularEarly['amount'] ?? 0));

        $customLate = collect($customItem->denda_breakdown)->firstWhere('id', 'late_'.$attendances[$customEmployee->id]->id);
        $customEarly = collect($customItem->denda_breakdown)->firstWhere('id', 'early_'.$attendances[$customEmployee->id]->id);
        $this->assertSame(70000.0, (float) $customItem->denda_deduction);
        $this->assertSame(70000.0, (float) ($customLate['amount'] ?? 0));
        $this->assertNull($customEarly);
    }
}
