<?php

namespace Tests\Feature\Hris;

use App\Models\CompanySetting;
use App\Models\Division;
use App\Models\Employee;
use App\Models\EmployeeAllowance;
use App\Models\EmployeeAttendance;
use App\Models\LeaveRequest;
use App\Models\PayrollRun;
use App\Models\Position;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DailyFixedAllowancePayrollTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_store_and_update_monthly_and_daily_allowances(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $division = Division::factory()->create(['user_id' => $owner->id]);
        $position = Position::factory()->create([
            'user_id' => $owner->id,
            'division_id' => $division->id,
            'level' => '3',
        ]);

        $this->actingAs($owner)
            ->post(route('hris.employees.store'), [
                'employee_code' => 'EMP-ALLOW-01',
                'full_name' => 'Budi Santoso',
                'hire_date' => '2026-01-01',
                'employment_status' => 'active',
                'employment_type' => 'PKWTT',
                'pph21_method' => 'none',
                'division_id' => $division->id,
                'position_id' => $position->id,
                'base_salary' => 5_000_000,
                'is_active' => true,
                'fixed_allowances' => [
                    ['name' => 'Tunjangan Jabatan', 'amount' => '1.000.000', 'calculation_type' => 'monthly'],
                    ['name' => 'Uang Makan', 'amount' => '25.000', 'calculation_type' => 'daily'],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $employee = Employee::query()->where('employee_code', 'EMP-ALLOW-01')->firstOrFail();

        $this->assertDatabaseHas('employee_allowances', [
            'employee_id' => $employee->id,
            'name' => 'Tunjangan Jabatan',
            'amount' => 1_000_000,
            'calculation_type' => 'monthly',
        ]);
        $this->assertDatabaseHas('employee_allowances', [
            'employee_id' => $employee->id,
            'name' => 'Uang Makan',
            'amount' => 25_000,
            'calculation_type' => 'daily',
        ]);

        $this->actingAs($owner)
            ->post(route('hris.employees.allowances.store', $employee), [
                'name' => 'Uang Transport',
                'amount' => '30000',
                'calculation_type' => 'daily',
                'is_active' => true,
            ])
            ->assertRedirect();

        $transport = EmployeeAllowance::query()
            ->where('employee_id', $employee->id)
            ->where('name', 'Uang Transport')
            ->firstOrFail();
        $this->assertSame('daily', $transport->calculation_type);

        $this->actingAs($owner)
            ->put(route('hris.employees.allowances.update', [$employee, $transport]), [
                'name' => 'Uang Transport',
                'amount' => '450000',
                'calculation_type' => 'monthly',
                'is_active' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('employee_allowances', [
            'id' => $transport->id,
            'amount' => 450_000,
            'calculation_type' => 'monthly',
        ]);
    }

    public function test_daily_allowance_calculates_by_effective_working_days_excluding_absent_and_unpaid_leave(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);

        // March 2026 has 22 weekdays (Mon-Fri): 2..6, 9..13, 16..20, 23..27, 30..31.
        CompanySetting::query()->create([
            'user_id' => $owner->id,
            'name' => 'PT Uji Tunjangan',
            'working_days_type' => '5_days',
            'active_working_days' => 22,
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $owner->id,
            'hire_date' => '2026-01-01',
            'base_salary' => 4_400_000,
            'pph21_method' => 'none',
            'pph21_enabled' => false,
            'bpjs_kesehatan_enabled' => false,
            'bpjs_ketenagakerjaan_enabled' => false,
            'is_active' => true,
            'employment_status' => 'active',
            'employment_type' => 'PKWTT',
        ]);

        EmployeeAllowance::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'name' => 'Tunjangan Tetap',
            'amount' => 1_100_000,
            'calculation_type' => 'monthly',
            'is_active' => true,
        ]);

        EmployeeAllowance::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'name' => 'Uang Makan',
            'amount' => 25_000,
            'calculation_type' => 'daily',
            'is_active' => true,
            'effective_start_date' => '2026-03-01',
            'effective_end_date' => '2026-03-31',
        ]);

        // 1 absent day on weekday 2026-03-04 (Wednesday)
        EmployeeAttendance::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'attendance_date' => '2026-03-04',
            'status' => 'absent',
        ]);

        // 2 approved unpaid leave weekdays: 2026-03-11 (Wed) & 2026-03-12 (Thu)
        LeaveRequest::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'leave_type' => 'unpaid',
            'start_date' => '2026-03-11',
            'end_date' => '2026-03-12',
            'days_count' => 2,
            'status' => 'approved',
        ]);

        // 1 approved annual leave weekday (2026-03-18) -> still eligible!
        LeaveRequest::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'leave_type' => 'annual',
            'start_date' => '2026-03-18',
            'end_date' => '2026-03-18',
            'days_count' => 1,
            'status' => 'approved',
        ]);

        // 22 weekdays - 1 absent - 2 unpaid leave = 19 eligible working days => 19 * 25,000 = 475,000
        $this->actingAs($owner)
            ->post(route('hris.payrolls.generate'), ['period' => '2026-03'])
            ->assertRedirect();

        $run = PayrollRun::query()->where('user_id', $owner->id)->where('period', '2026-03')->latest('id')->firstOrFail();
        $item = $run->items()->where('employee_id', $employee->id)->firstOrFail();

        $this->assertEquals(1_100_000.0, (float) $item->allowance_breakdown['Tunjangan Tetap']);
        $this->assertEquals(475_000.0, (float) $item->allowance_breakdown['Uang Makan']);
        $this->assertEquals(1_575_000.0, (float) $item->allowances_total);

        // Unpaid leave deduction only uses monthly components (4,400,000 + 1,100,000) / 22 * 2 = 500,000
        $this->assertEquals(500_000.0, (float) $item->unpaid_leave_deduction);
        $this->assertEquals(['Uang Makan' => 475_000.0], $item->calculation_basis['daily_allowances']);
    }
}
