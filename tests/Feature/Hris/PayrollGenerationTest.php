<?php

namespace Tests\Feature\Hris;

use App\Jobs\SendPayslipToEmail;
use App\Mail\PayslipMail;
use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\EmployeeAllowance;
use App\Models\EmployeeAttendance;
use App\Models\EmployeeBankAccount;
use App\Models\EmployeeDeduction;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\SubCompany;
use App\Models\User;
use App\Services\PayrollGenerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PayrollGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_users_can_open_payroll_page()
    {
        $this->withoutVite();

        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user)->get(route('hris.payrolls.index'))->assertOk();
    }

    public function test_payroll_can_be_auto_generated_from_salary_allowances_and_deductions()
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'base_salary' => 5_000_000,
            'pph21_method' => 'gross',
            'pph21_rate' => 50_500,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        EmployeeAllowance::query()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'name' => 'Tunjangan Tetap',
            'name' => 'Tunjangan Transport',
            'amount' => 500_000,
            'is_active' => true,
            'effective_start_date' => '2026-02-01',
            'effective_end_date' => null,
        ]);

        EmployeeAllowance::query()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'name' => 'Tunjangan Makan',
            'amount' => 300_000,
            'is_active' => true,
            'effective_start_date' => '2026-01-01',
            'effective_end_date' => null,
        ]);

        EmployeeDeduction::query()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'type' => 'kasbon',
            'amount' => 250_000,
            'deduction_date' => '2026-02-10',
        ]);

        EmployeeDeduction::query()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'type' => 'denda',
            'amount' => 50_000,
            'deduction_date' => '2026-02-15',
        ]);

        $this->actingAs($user)
            ->post(route('hris.payrolls.generate'), [
                'period' => '2026-02',
            ])
            ->assertRedirect(route('hris.payrolls.index', ['period' => '2026-02', 'type' => 'regular', 'run_id' => PayrollRun::query()->latest('id')->value('id')]));

        $this->assertDatabaseHas('payroll_runs', [
            'period' => '2026-02',
            'employees_count' => 1,
            'total_base_salary' => 5000000.00,
            'total_allowances' => 800000.00,
            'total_deductions' => 350500.00,
            'total_net_salary' => 5449500.00,
        ]);

        $this->assertDatabaseHas('payroll_items', [
            'employee_id' => $employee->id,
            'base_salary' => 5000000.00,
            'allowances_total' => 800000.00,
            'pph21_method' => 'gross',
            'pph21_rate' => 50500.00,
            'pph21_deduction' => 50500.00,
            'kasbon_deduction' => 250000.00,
            'denda_deduction' => 50000.00,
            'deductions_total' => 350500.00,
            'net_salary' => 5449500.00,
        ]);
    }

    public function test_service_fee_is_distributed_by_employee_points(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $senior = Employee::factory()->create([
            'user_id' => $user->id,
            'base_salary' => 5_000_000,
            'service_fee_points' => 3,
            'pph21_rate' => 0,
        ]);
        $junior = Employee::factory()->create([
            'user_id' => $user->id,
            'base_salary' => 4_000_000,
            'service_fee_points' => 1,
            'pph21_rate' => 0,
        ]);

        $this->actingAs($user)->post(route('hris.payrolls.generate'), [
            'period' => '2026-02',
            'service_fee_total' => 1_000_000,
        ])->assertRedirect();

        $this->assertDatabaseHas('payroll_runs', [
            'user_id' => $user->id,
            'period' => '2026-02',
            'service_fee_total' => 1_000_000,
        ]);
        $this->assertDatabaseHas('payroll_items', [
            'employee_id' => $senior->id,
            'allowances_total' => 750_000,
            'net_salary' => 5_750_000,
        ]);
        $this->assertDatabaseHas('payroll_items', [
            'employee_id' => $junior->id,
            'allowances_total' => 250_000,
            'net_salary' => 4_250_000,
        ]);
    }

    public function test_resigned_employee_receives_prorated_salary_in_their_final_month(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'hire_date' => '2025-01-01',
            'offboarded_at' => '2026-02-13',
            'base_salary' => 6_000_000,
            'pph21_method' => 'gross',
            'pph21_rate' => 0,
            'is_active' => false,
            'employment_status' => 'resigned',
        ]);

        EmployeeAllowance::query()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'name' => 'Tunjangan Tetap',
            'amount' => 600_000,
            'is_active' => true,
            'effective_start_date' => '2025-01-01',
            'effective_end_date' => null,
        ]);

        $this->actingAs($user)
            ->post(route('hris.payrolls.generate'), [
                'period' => '2026-02',
            ])
            ->assertRedirect(route('hris.payrolls.index', ['period' => '2026-02', 'type' => 'regular', 'run_id' => PayrollRun::query()->latest('id')->value('id')]));

        $this->assertDatabaseHas('payroll_runs', [
            'user_id' => $user->id,
            'period' => '2026-02',
            'employees_count' => 1,
            'total_base_salary' => 2_727_272.73,
            'total_allowances' => 272_727.27,
            'total_net_salary' => 3_000_000,
        ]);

        $this->assertDatabaseHas('payroll_items', [
            'employee_id' => $employee->id,
            'base_salary' => 2_727_272.73,
            'allowances_total' => 272_727.27,
            'net_salary' => 3_000_000,
            'is_prorated' => true,
            'proration_working_days' => 22,
            'proration_payable_days' => 10,
            'proration_factor' => 0.454545,
        ]);
    }

    public function test_proration_uses_configured_working_days_without_reducing_full_period_salary(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        CompanySetting::query()->create([
            'user_id' => $user->id,
            'name' => 'Test Company',
            'active_working_days' => 26,
            'working_days_type' => 'fixed',
        ]);

        $resigned = Employee::factory()->create([
            'user_id' => $user->id,
            'hire_date' => '2025-01-01',
            'offboarded_at' => '2026-02-17',
            'base_salary' => 2_600_000,
            'pph21_method' => 'gross',
            'pph21_rate' => 0,
            'is_active' => false,
            'employment_status' => 'resigned',
        ]);
        $fullPeriod = Employee::factory()->create([
            'user_id' => $user->id,
            'hire_date' => '2025-01-01',
            'base_salary' => 2_600_000,
            'pph21_method' => 'gross',
            'pph21_rate' => 0,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        $run = app(PayrollGenerationService::class)->generateForPeriod($user->id, '2026-02', $user->id);
        $resignedItem = $run->items()->where('employee_id', $resigned->id)->firstOrFail();
        $fullPeriodItem = $run->items()->where('employee_id', $fullPeriod->id)->firstOrFail();

        $this->assertSame(26, $resignedItem->proration_working_days);
        $this->assertSame(12, $resignedItem->proration_payable_days);
        $this->assertEqualsWithDelta(12 / 26, (float) $resignedItem->proration_factor, 0.000001);
        $this->assertEquals(1_200_000, (float) $resignedItem->base_salary);

        $this->assertSame(26, $fullPeriodItem->proration_working_days);
        $this->assertSame(26, $fullPeriodItem->proration_payable_days);
        $this->assertEquals(1, (float) $fullPeriodItem->proration_factor);
        $this->assertEquals(2_600_000, (float) $fullPeriodItem->base_salary);
    }

    public function test_pph21_gross_up_adds_tax_allowance_and_equal_tax_deduction(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'base_salary' => 4_000_000,
            'pph21_method' => 'gross_up',
            'pph21_rate' => 5,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        $this->actingAs($user)
            ->post(route('hris.payrolls.generate'), [
                'period' => '2026-02',
            ])
            ->assertRedirect(route('hris.payrolls.index', ['period' => '2026-02', 'type' => 'regular', 'run_id' => PayrollRun::query()->latest('id')->value('id')]));

        $this->assertDatabaseHas('payroll_items', [
            'employee_id' => $employee->id,
            'pph21_method' => 'gross_up',
            'pph21_allowance' => 5.00,
            'pph21_deduction' => 5.00,
            'net_salary' => 4000000.00,
        ]);
    }

    public function test_payroll_can_be_generated_for_parent_company_employees_only(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $subCompany = SubCompany::query()->create([
            'user_id' => $user->id,
            'code' => 'CLIENT-A',
            'name' => 'Client A',
            'is_active' => true,
        ]);

        $parentEmployee = Employee::factory()->create([
            'user_id' => $user->id,
            'sub_company_id' => null,
            'base_salary' => 5_000_000,
            'pph21_method' => 'gross',
            'pph21_rate' => 0,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        $subCompanyEmployee = Employee::factory()->create([
            'user_id' => $user->id,
            'sub_company_id' => $subCompany->id,
            'base_salary' => 4_000_000,
            'pph21_method' => 'gross',
            'pph21_rate' => 0,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        $this->actingAs($user)
            ->post(route('hris.payrolls.generate'), [
                'period' => '2026-02',
                'employee_scope' => 'parent_only',
            ])
            ->assertRedirect(route('hris.payrolls.index', ['period' => '2026-02', 'type' => 'regular', 'run_id' => PayrollRun::query()->latest('id')->value('id')]));

        $this->assertDatabaseHas('payroll_runs', [
            'period' => '2026-02',
            'employees_count' => 1,
            'total_base_salary' => 5000000.00,
            'total_net_salary' => 5000000.00,
        ]);

        $this->assertDatabaseHas('payroll_items', [
            'employee_id' => $parentEmployee->id,
            'base_salary' => 5000000.00,
            'net_salary' => 5000000.00,
        ]);

        $this->assertDatabaseMissing('payroll_items', [
            'employee_id' => $subCompanyEmployee->id,
        ]);
    }

    public function test_payroll_generate_can_exclude_specific_employees(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $includedEmployee = Employee::factory()->create([
            'user_id' => $user->id,
            'base_salary' => 5_000_000,
            'pph21_method' => 'gross',
            'pph21_rate' => 0,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        $excludedEmployee = Employee::factory()->create([
            'user_id' => $user->id,
            'base_salary' => 4_000_000,
            'pph21_method' => 'gross',
            'pph21_rate' => 0,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        $this->actingAs($user)
            ->post(route('hris.payrolls.generate'), [
                'period' => '2026-02',
                'excluded_employee_ids' => [$excludedEmployee->id],
            ])
            ->assertRedirect(route('hris.payrolls.index', ['period' => '2026-02', 'type' => 'regular', 'run_id' => PayrollRun::query()->latest('id')->value('id')]));

        $this->assertDatabaseHas('payroll_runs', [
            'period' => '2026-02',
            'employees_count' => 1,
            'total_base_salary' => 5000000.00,
            'total_net_salary' => 5000000.00,
        ]);

        $this->assertDatabaseHas('payroll_items', [
            'employee_id' => $includedEmployee->id,
            'base_salary' => 5000000.00,
            'net_salary' => 5000000.00,
        ]);

        $this->assertDatabaseMissing('payroll_items', [
            'employee_id' => $excludedEmployee->id,
        ]);
    }

    public function test_pph21_gross_up_matches_konsulin_dio_payroll_baseline(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'first_name' => 'Dio Restu Saputra',
            'last_name' => null,
            'hire_date' => '2026-01-01',
            'base_salary' => 6_500_000,
            'pph21_method' => 'gross_up',
            'pph21_rate' => 84_250,
            'ptkp_category' => 'K/1',
            'is_active' => true,
            'employment_status' => 'active',
            'bpjs_kesehatan_enabled' => false,
            'bpjs_ketenagakerjaan_enabled' => false,
        ]);

        EmployeeAllowance::query()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'name' => 'Tunjangan Jabatan',
            'amount' => 500_000,
            'is_active' => true,
            'effective_start_date' => '2026-04-01',
        ]);

        EmployeeAllowance::query()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'name' => 'Tunjangan Kinerja',
            'amount' => 300_000,
            'is_active' => true,
            'effective_start_date' => '2026-04-01',
        ]);

        $this->actingAs($user)
            ->post(route('hris.payrolls.generate'), [
                'period' => '2026-04',
            ])
            ->assertRedirect(route('hris.payrolls.index', ['period' => '2026-04', 'type' => 'regular', 'run_id' => PayrollRun::query()->latest('id')->value('id')]));

        $this->assertDatabaseHas('payroll_items', [
            'employee_id' => $employee->id,
            'base_salary' => 6500000.00,
            'allowances_total' => 800000.00,
            'pph21_method' => 'gross_up',
            'pph21_rate' => 84250.00,
            'pph21_allowance' => 84250.00,
            'pph21_deduction' => 84250.00,
            'deductions_total' => 84250.00,
            'net_salary' => 7300000.00,
        ]);
    }

    public function test_pph21_gross_up_uses_minimum_floor_rupiah_tax_allowance(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'first_name' => 'Anisha Taniawati',
            'last_name' => null,
            'base_salary' => 12_000_000,
            'pph21_method' => 'gross_up',
            'pph21_rate' => 850_000,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        EmployeeAllowance::query()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'name' => 'Tunjangan Jabatan',
            'amount' => 1_000_000,
            'is_active' => true,
            'effective_start_date' => '2026-04-01',
        ]);

        EmployeeAllowance::query()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'name' => 'Tunjangan Kinerja',
            'amount' => 1_000_000,
            'is_active' => true,
            'effective_start_date' => '2026-04-01',
        ]);

        $this->actingAs($user)
            ->post(route('hris.payrolls.generate'), [
                'period' => '2026-04',
            ])
            ->assertRedirect(route('hris.payrolls.index', ['period' => '2026-04', 'type' => 'regular', 'run_id' => PayrollRun::query()->latest('id')->value('id')]));

        $this->assertDatabaseHas('payroll_items', [
            'employee_id' => $employee->id,
            'pph21_method' => 'gross_up',
            'pph21_rate' => 850000.00,
            'pph21_allowance' => 850000.00,
            'pph21_deduction' => 850000.00,
            'net_salary' => 14000000.00,
        ]);
    }

    public function test_pph21_net_is_company_borne_and_not_cut_from_take_home_pay(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'hire_date' => '2026-01-01',
            'base_salary' => 4_000_000,
            'pph21_method' => 'net',
            'pph21_rate' => 200_000,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        $this->actingAs($user)
            ->post(route('hris.payrolls.generate'), [
                'period' => '2026-02',
            ])
            ->assertRedirect(route('hris.payrolls.index', ['period' => '2026-02', 'type' => 'regular', 'run_id' => PayrollRun::query()->latest('id')->value('id')]));

        $this->assertDatabaseHas('payroll_items', [
            'employee_id' => $employee->id,
            'pph21_method' => 'net',
            'pph21_company_borne' => 200000.00,
            'pph21_deduction' => 0.00,
            'net_salary' => 4000000.00,
        ]);
    }

    public function test_pph21_ter_harian_calculates_daily_tax_based_on_attendance(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'base_salary' => 3_000_000,
            'pph21_method' => 'ter_harian',
            'pph21_rate' => 60_000,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        EmployeeAttendance::factory()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'attendance_date' => '2026-02-03',
            'status' => 'present',
        ]);

        EmployeeAttendance::factory()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'attendance_date' => '2026-02-04',
            'status' => 'late',
        ]);

        $this->actingAs($user)
            ->post(route('hris.payrolls.generate'), [
                'period' => '2026-02',
            ])
            ->assertRedirect(route('hris.payrolls.index', ['period' => '2026-02', 'type' => 'regular', 'run_id' => PayrollRun::query()->latest('id')->value('id')]));

        $this->assertDatabaseHas('payroll_items', [
            'employee_id' => $employee->id,
            'pph21_method' => 'ter_harian',
            'pph21_deduction' => 60000.00,
            'deductions_total' => 60000.00,
            'net_salary' => 2940000.00,
        ]);
    }

    public function test_daily_worker_payroll_uses_paid_attendance_days_and_daily_wage(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'employment_type' => 'DW',
            'base_salary' => 0,
            'daily_wage' => 150_000,
            'hire_date' => '2026-01-01',
            'pph21_method' => 'gross',
            'pph21_rate' => 0,
        ]);

        foreach (['2026-02-03' => 'present', '2026-02-04' => 'late', '2026-02-05' => 'absent'] as $date => $status) {
            EmployeeAttendance::factory()->create([
                'user_id' => $user->id,
                'employee_id' => $employee->id,
                'attendance_date' => $date,
                'status' => $status,
            ]);
        }

        $this->actingAs($user)->post(route('hris.payrolls.generate'), ['period' => '2026-02']);

        $this->assertDatabaseHas('payroll_items', [
            'employee_id' => $employee->id,
            'base_salary' => 300000.00,
            'net_salary' => 300000.00,
        ]);
    }

    public function test_overtime_threshold_mode_pays_eight_hours_for_each_completed_threshold(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        CompanySetting::query()->create([
            'user_id' => $user->id,
            'overtime_calculation_mode' => 'threshold_daily',
            'overtime_threshold_hours' => 10,
        ]);
        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'base_salary' => 1_730_000,
            'pph21_method' => 'gross',
            'pph21_rate' => 0,
        ]);
        OvertimeRequest::factory()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'work_date' => '2026-02-03',
            'total_hours' => 10,
            'status' => 'approved',
        ]);

        $this->actingAs($user)->post(route('hris.payrolls.generate'), ['period' => '2026-02']);

        $this->assertDatabaseHas('payroll_items', [
            'employee_id' => $employee->id,
            'overtime_hours' => 8.00,
            'overtime_pay' => 155000.00,
        ]);
    }

    public function test_approved_unpaid_leave_deducts_daily_base_salary_and_fixed_allowances(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        CompanySetting::query()->create([
            'user_id' => $user->id,
            'active_working_days' => 22,
        ]);
        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'base_salary' => 4_400_000,
            'pph21_method' => 'gross',
            'pph21_rate' => 0,
        ]);
        EmployeeAllowance::query()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'name' => 'Tunjangan Tetap',
            'amount' => 2_200_000,
            'is_active' => true,
        ]);
        LeaveRequest::factory()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'leave_type' => 'unpaid',
            'status' => 'approved',
            'start_date' => '2026-02-10',
            'end_date' => '2026-02-11',
            'total_days' => 2,
        ]);

        $this->actingAs($user)->post(route('hris.payrolls.generate'), ['period' => '2026-02']);

        $this->assertDatabaseHas('payroll_items', [
            'employee_id' => $employee->id,
            'unpaid_leave_deduction' => 400000.00,
            'deductions_total' => 400000.00,
            'net_salary' => 6000000.00,
        ]);
    }

    public function test_generated_payroll_can_be_saved()
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $run = PayrollRun::factory()->create([
            'user_id' => $user->id,
            'period' => '2026-02',
            'is_saved' => false,
            'saved_at' => null,
            'saved_by' => null,
        ]);

        $this->actingAs($user)
            ->post(route('hris.payrolls.save', $run))
            ->assertRedirect(route('hris.payrolls.index', ['period' => '2026-02', 'type' => 'regular', 'run_id' => PayrollRun::query()->latest('id')->value('id')]));

        $this->assertDatabaseHas('payroll_runs', [
            'id' => $run->id,
            'is_saved' => true,
            'saved_by' => $user->id,
        ]);
    }

    public function test_generated_payroll_item_can_be_edited_before_saved(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'base_salary' => 5_000_000,
            'pph21_method' => 'gross',
            'pph21_rate' => 0,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        $this->actingAs($user)
            ->post(route('hris.payrolls.generate'), [
                'period' => '2026-02',
            ]);

        $run = PayrollRun::query()->where('user_id', $user->id)->where('period', '2026-02')->firstOrFail();
        $item = PayrollItem::query()->where('payroll_run_id', $run->id)->where('employee_id', $employee->id)->firstOrFail();

        $this->actingAs($user)
            ->put(route('hris.payrolls.items.update', [$run, $item]), [
                'base_salary' => '4.500.000',
                'allowances_total' => '750.000',
                'overtime_pay' => '250.000',
                'pph21_deduction' => '100.000',
                'kasbon_deduction' => '200.000',
                'denda_deduction' => '50.000',
            ])
            ->assertRedirect(route('hris.payrolls.index', ['period' => '2026-02', 'type' => 'regular', 'run_id' => PayrollRun::query()->latest('id')->value('id')]));

        $this->assertDatabaseHas('payroll_items', [
            'id' => $item->id,
            'base_salary' => 4500000.00,
            'allowances_total' => 750000.00,
            'overtime_pay' => 250000.00,
            'pph21_deduction' => 100000.00,
            'kasbon_deduction' => 200000.00,
            'denda_deduction' => 50000.00,
            'deductions_total' => 350000.00,
            'net_salary' => 5150000.00,
        ]);

        $this->assertDatabaseHas('payroll_runs', [
            'id' => $run->id,
            'employees_count' => 1,
            'total_base_salary' => 4500000.00,
            'total_allowances' => 750000.00,
            'total_deductions' => 350000.00,
            'total_net_salary' => 5150000.00,
        ]);
    }

    public function test_draft_payroll_accepts_variable_allowances_and_bonuses(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'hire_date' => '2025-01-01',
            'base_salary' => 5_000_000,
            'pph21_method' => 'gross',
            'pph21_rate' => 0,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        $this->actingAs($user)->post(route('hris.payrolls.generate'), [
            'period' => '2026-02',
        ]);

        $run = PayrollRun::query()->where('user_id', $user->id)->where('period', '2026-02')->firstOrFail();
        $item = PayrollItem::query()->where('payroll_run_id', $run->id)->where('employee_id', $employee->id)->firstOrFail();

        $this->actingAs($user)
            ->put(route('hris.payrolls.items.update', [$run, $item]), [
                'variable_allowances' => [
                    ['name' => 'Uang Makan Kehadiran', 'amount' => '500.000'],
                    ['name' => 'Insentif Shift', 'amount' => '250.000'],
                ],
                'bonuses' => [
                    ['name' => 'Bonus Target', 'amount' => '1.000.000'],
                ],
            ])
            ->assertRedirect(route('hris.payrolls.index', ['period' => '2026-02', 'type' => 'regular', 'run_id' => PayrollRun::query()->latest('id')->value('id')]))
            ->assertSessionHasNoErrors();

        $item->refresh();

        $this->assertSame('1750000.00', $item->allowances_total);
        $this->assertSame('6750000.00', $item->net_salary);
        $this->assertSame([
            'Uang Makan Kehadiran' => 500_000,
            'Insentif Shift' => 250_000,
        ], $item->variable_allowance_breakdown);
        $this->assertSame(['Bonus Target' => 1_000_000], $item->bonus_breakdown);
    }

    public function test_draft_payroll_accepts_manual_deductions_and_updates_net_salary(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'hire_date' => '2025-01-01',
            'base_salary' => 5_000_000,
            'pph21_method' => 'gross',
            'pph21_rate' => 0,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        $this->actingAs($user)->post(route('hris.payrolls.generate'), [
            'period' => '2026-02',
        ]);

        $run = PayrollRun::query()->where('user_id', $user->id)->where('period', '2026-02')->firstOrFail();
        $item = PayrollItem::query()->where('payroll_run_id', $run->id)->where('employee_id', $employee->id)->firstOrFail();

        $this->actingAs($user)
            ->put(route('hris.payrolls.items.update', [$run, $item]), [
                'manual_deductions' => [
                    ['name' => 'Potongan Koperasi', 'amount' => '150.000'],
                    ['name' => 'Potongan Inventaris', 'amount' => '50.000'],
                ],
            ])
            ->assertRedirect(route('hris.payrolls.index', ['period' => '2026-02', 'type' => 'regular', 'run_id' => PayrollRun::query()->latest('id')->value('id')]))
            ->assertSessionHasNoErrors();

        $item->refresh();

        $this->assertSame('200000.00', $item->manual_deduction_total);
        $this->assertSame([
            'Potongan Koperasi' => 150_000,
            'Potongan Inventaris' => 50_000,
        ], $item->manual_deduction_breakdown);
        $this->assertSame('200000.00', $item->deductions_total);
        $this->assertSame('4800000.00', $item->net_salary);
    }

    public function test_saved_payroll_item_cannot_be_edited(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $run = PayrollRun::factory()->create([
            'user_id' => $user->id,
            'period' => '2026-02',
            'is_saved' => true,
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
        ]);

        $item = PayrollItem::query()->create([
            'user_id' => $user->id,
            'payroll_run_id' => $run->id,
            'employee_id' => $employee->id,
            'base_salary' => 5_000_000,
            'allowances_total' => 0,
            'deductions_total' => 0,
            'net_salary' => 5_000_000,
            'allowance_breakdown' => [],
        ]);

        $this->actingAs($user)
            ->put(route('hris.payrolls.items.update', [$run, $item]), [
                'base_salary' => '4.000.000',
            ])
            ->assertSessionHas('error', 'Payroll yang sudah disimpan tidak bisa diedit.');

        $this->assertDatabaseHas('payroll_items', [
            'id' => $item->id,
            'base_salary' => 5000000.00,
        ]);
    }

    public function test_saved_payroll_cannot_be_recalculated_from_artisan_command(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'hire_date' => '2026-01-01',
            'base_salary' => 5_000_000,
            'pph21_method' => 'gross',
            'pph21_rate' => 12_500,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        $run = PayrollRun::factory()->create([
            'user_id' => $user->id,
            'period' => '2026-02',
            'is_saved' => true,
            'saved_at' => now(),
            'saved_by' => $user->id,
            'employees_count' => 1,
            'total_base_salary' => 1,
            'total_allowances' => 1,
            'total_deductions' => 1,
            'total_net_salary' => 1,
        ]);

        PayrollItem::query()->create([
            'user_id' => $user->id,
            'payroll_run_id' => $run->id,
            'employee_id' => $employee->id,
            'base_salary' => 1,
            'allowances_total' => 1,
            'pph21_method' => 'gross',
            'pph21_rate' => 0,
            'pph21_allowance' => 0,
            'pph21_deduction' => 0,
            'pph21_company_borne' => 0,
            'kasbon_deduction' => 0,
            'denda_deduction' => 0,
            'deductions_total' => 0,
            'net_salary' => 1,
            'allowance_breakdown' => [],
        ]);

        $this->artisan('payroll:recalculate', ['runId' => $run->id])
            ->assertFailed();

        $this->assertDatabaseHas('payroll_runs', [
            'id' => $run->id,
            'is_saved' => true,
            'employees_count' => 1,
            'total_base_salary' => 1,
            'total_deductions' => 1,
            'total_net_salary' => 1,
        ]);

        $this->assertDatabaseHas('payroll_items', [
            'payroll_run_id' => $run->id,
            'employee_id' => $employee->id,
            'base_salary' => 1,
            'pph21_deduction' => 0,
            'deductions_total' => 0,
            'net_salary' => 1,
        ]);
    }

    public function test_saved_payroll_payslips_can_be_queued_for_employee_whatsapp(): void
    {
        Queue::fake();

        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $run = PayrollRun::factory()->create([
            'user_id' => $user->id,
            'period' => '2026-02',
            'period_start' => '2026-02-01',
            'period_end' => '2026-02-28',
            'is_saved' => true,
            'saved_at' => now(),
            'saved_by' => $user->id,
        ]);

        $items = collect(range(1, 11))->map(function (int $number) use ($run, $user): PayrollItem {
            $employee = Employee::factory()->create([
                'user_id' => $user->id,
                'employee_code' => 'EMP-'.str_pad((string) $number, 3, '0', STR_PAD_LEFT),
                'email' => "emp{$number}@example.com",
            ]);

            return PayrollItem::query()->create([
                'user_id' => $user->id,
                'payroll_run_id' => $run->id,
                'employee_id' => $employee->id,
                'base_salary' => 5_000_000,
                'allowances_total' => 500_000,
                'pph21_method' => 'gross',
                'pph21_rate' => 5,
                'pph21_allowance' => 0,
                'pph21_deduction' => 100_000,
                'pph21_company_borne' => 0,
                'kasbon_deduction' => 0,
                'denda_deduction' => 0,
                'deductions_total' => 100_000,
                'net_salary' => 5_400_000,
                'allowance_breakdown' => ['Transport' => 500_000],
            ]);
        });

        $this->actingAs($user)
            ->post(route('hris.payrolls.send-payslips', $run))
            ->assertRedirect()
            ->assertSessionHas('success', 'Payslip masuk queue pengiriman email untuk 11 karyawan. 0 dilewati karena alamat email tidak valid.');

        Queue::assertPushed(SendPayslipToEmail::class, 11);
        Queue::assertPushed(SendPayslipToEmail::class, function (SendPayslipToEmail $job) use ($items, $user): bool {
            return $job->payrollItemId === $items->last()->id
                && $job->ownerId === $user->id
                && $job->delay !== null
                && now()->diffInSeconds($job->delay, false) >= 55;
        });
    }

    public function test_single_employee_payslip_can_be_queued_for_email(): void
    {
        Queue::fake();
        Mail::fake();

        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'email' => 'karyawan@example.com',
        ]);

        $run = PayrollRun::factory()->create([
            'user_id' => $user->id,
            'period' => '2026-02',
            'is_saved' => true,
        ]);

        $item = PayrollItem::query()->create([
            'user_id' => $user->id,
            'payroll_run_id' => $run->id,
            'employee_id' => $employee->id,
            'base_salary' => 5_000_000,
            'allowances_total' => 500_000,
            'deductions_total' => 100_000,
            'net_salary' => 5_400_000,
            'allowance_breakdown' => [],
        ]);

        $this->actingAs($user)
            ->post(route('hris.payrolls.items.send-payslip', [$run, $item]))
            ->assertRedirect()
            ->assertSessionHas('success', 'Payslip karyawan masuk queue pengiriman email.');

        Queue::assertPushed(SendPayslipToEmail::class, function (SendPayslipToEmail $job) use ($item, $user): bool {
            return $job->payrollItemId === $item->id
                && $job->ownerId === $user->id;
        });

        app()->call([new SendPayslipToEmail($item->id, $user->id), 'handle']);

        Mail::assertSent(PayslipMail::class, function (PayslipMail $mail) use ($employee): bool {
            return $mail->hasTo($employee->email)
                && count($mail->attachments()) === 1
                && str_ends_with($mail->filename, '.pdf');
        });
    }

    public function test_unsaved_payroll_payslips_cannot_be_sent_to_email(): void
    {
        Queue::fake();

        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $run = PayrollRun::factory()->create([
            'user_id' => $user->id,
            'period' => '2026-02',
            'is_saved' => false,
        ]);

        $this->actingAs($user)
            ->post(route('hris.payrolls.send-payslips', $run))
            ->assertRedirect()
            ->assertSessionHas('error', 'Simpan atau rilis payroll terlebih dahulu sebelum mengirim payslip via email.');

        Queue::assertNothingPushed();
    }

    public function test_two_companies_can_generate_payroll_for_the_same_period(): void
    {
        $firstUser = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $secondUser = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        Employee::factory()->create([
            'user_id' => $firstUser->id,
            'hire_date' => '2025-01-01',
            'base_salary' => 4_000_000,
            'pph21_method' => 'gross',
            'pph21_rate' => 0,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        Employee::factory()->create([
            'user_id' => $secondUser->id,
            'hire_date' => '2025-01-01',
            'base_salary' => 4_500_000,
            'pph21_method' => 'gross',
            'pph21_rate' => 0,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        $this->actingAs($firstUser)
            ->post(route('hris.payrolls.generate'), [
                'period' => '2026-02',
            ])
            ->assertRedirect(route('hris.payrolls.index', ['period' => '2026-02', 'type' => 'regular', 'run_id' => PayrollRun::query()->latest('id')->value('id')]));

        $this->actingAs($secondUser)
            ->post(route('hris.payrolls.generate'), [
                'period' => '2026-02',
            ])
            ->assertRedirect(route('hris.payrolls.index', ['period' => '2026-02', 'type' => 'regular', 'run_id' => PayrollRun::query()->latest('id')->value('id')]));

        $this->assertDatabaseCount('payroll_runs', 2);
        $this->assertDatabaseHas('payroll_runs', [
            'user_id' => $firstUser->id,
            'period' => '2026-02',
            'employees_count' => 1,
            'total_base_salary' => 4000000.00,
        ]);
        $this->assertDatabaseHas('payroll_runs', [
            'user_id' => $secondUser->id,
            'period' => '2026-02',
            'employees_count' => 1,
            'total_base_salary' => 4500000.00,
        ]);
    }

    public function test_payroll_page_exposes_readiness_checklist_for_draft_run(): void
    {
        $this->withoutVite();

        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $completeEmployee = Employee::factory()->create([
            'user_id' => $user->id,
            'base_salary' => 5_000_000,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        EmployeeBankAccount::factory()->create([
            'employee_id' => $completeEmployee->id,
            'is_primary' => true,
        ]);

        $missingBankEmployee = Employee::factory()->create([
            'user_id' => $user->id,
            'base_salary' => 4_000_000,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        LeaveRequest::factory()->create([
            'user_id' => $user->id,
            'employee_id' => $missingBankEmployee->id,
            'status' => 'pending',
        ]);

        $run = PayrollRun::factory()->create([
            'user_id' => $user->id,
            'period' => '2026-02',
            'type' => 'regular',
            'is_saved' => false,
            'employees_count' => 1,
        ]);

        PayrollItem::query()->create([
            'user_id' => $user->id,
            'payroll_run_id' => $run->id,
            'employee_id' => $completeEmployee->id,
            'base_salary' => 5000000,
            'allowances_total' => 0,
            'deductions_total' => 0,
            'net_salary' => 5000000,
            'allowance_breakdown' => [],
        ]);

        $this->actingAs($user)
            ->get(route('hris.payrolls.index', ['period' => '2026-02']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('payrollReadiness.period', '2026-02')
                ->where('payrollReadiness.status', 'warning')
                ->where('payrollReadiness.warning_count', 2)
                ->where('payrollReadiness.checks.0.key', 'active_employees_included')
                ->where('payrollReadiness.checks.0.complete', false)
                ->where('payrollReadiness.checks.1.key', 'bank_accounts')
                ->where('payrollReadiness.checks.1.complete', false)
                ->where('payrollReadiness.checks.2.key', 'resigned_excluded')
                ->where('payrollReadiness.checks.2.complete', true)
            );
    }

    public function test_saving_payroll_with_readiness_warnings_is_allowed_but_flashes_warning(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        $run = PayrollRun::factory()->create([
            'user_id' => $user->id,
            'period' => '2026-02',
            'type' => 'regular',
            'is_saved' => false,
        ]);

        PayrollItem::query()->create([
            'user_id' => $user->id,
            'payroll_run_id' => $run->id,
            'employee_id' => $employee->id,
            'base_salary' => 5000000,
            'allowances_total' => 0,
            'deductions_total' => 0,
            'net_salary' => 5000000,
            'allowance_breakdown' => [],
        ]);

        $this->actingAs($user)
            ->post(route('hris.payrolls.save', $run))
            ->assertRedirect(route('hris.payrolls.index', ['period' => '2026-02', 'type' => 'regular', 'run_id' => PayrollRun::query()->latest('id')->value('id')]))
            ->assertSessionHas('warning', fn (mixed $message) => is_string($message) && str_contains($message, 'Payroll disimpan dengan'));

        $this->assertTrue($run->refresh()->is_saved);
    }

    public function test_bpjs_kesehatan_and_ketenagakerjaan_are_calculated_accurately(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        CompanySetting::query()->create([
            'user_id' => $user->id,
            'name' => 'Perusahaan Uji BPJS',
            'bpjs_kesehatan_enabled' => true,
            'bpjs_ketenagakerjaan_enabled' => true,
            'bpjs_jkk_rate' => 0.24,
            'bpjs_kesehatan_wage_cap' => 12_000_000,
            'bpjs_jp_wage_cap' => 10_042_300,
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'base_salary' => 10_000_000,
            'pph21_method' => 'gross',
            'pph21_rate' => 0,
            'bpjs_kesehatan_number' => '00012345678',
            'bpjs_ketenagakerjaan_number' => '1234567890',
            'bpjs_kesehatan_enabled' => true,
            'bpjs_ketenagakerjaan_enabled' => true,
            'bpjs_jp_enabled' => true,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        $this->actingAs($user)
            ->post(route('hris.payrolls.generate'), ['period' => '2026-05'])
            ->assertRedirect();

        // Calculations for Rp 10.000.000:
        // BPJS Kes Company (4%): 400.000, Employee (1%): 100.000
        // BPJS JKK (0.24%): 24.000, JKM (0.3%): 30.000
        // BPJS JHT Company (3.7%): 370.000, Employee (2%): 200.000
        // BPJS JP Company (2%): 200.000, Employee (1%): 100.000
        // Total BPJS Employee Deduction: 100.000 + 200.000 + 100.000 = 400.000
        // Total BPJS Company: 400.000 + 24.000 + 30.000 + 370.000 + 200.000 = 1.024.000
        // Net Salary: 10.000.000 - 400.000 = 9.600.000

        $this->assertDatabaseHas('payroll_items', [
            'employee_id' => $employee->id,
            'base_salary' => 10000000.00,
            'bpjs_kesehatan_company' => 400000.00,
            'bpjs_kesehatan_employee' => 100000.00,
            'bpjs_jkk_company' => 24000.00,
            'bpjs_jkm_company' => 30000.00,
            'bpjs_jht_company' => 370000.00,
            'bpjs_jht_employee' => 200000.00,
            'bpjs_jp_company' => 200000.00,
            'bpjs_jp_employee' => 100000.00,
            'bpjs_total_company' => 1024000.00,
            'bpjs_total_employee' => 400000.00,
            'deductions_total' => 400000.00,
            'net_salary' => 9600000.00,
        ]);
    }

    public function test_position_based_overtime_events_hourly_and_fixed_rates_are_calculated_in_payroll(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $position = \App\Models\Position::factory()->create([
            'user_id' => $user->id,
            'name' => 'Store Manager',
        ]);

        CompanySetting::query()->create([
            'user_id' => $user->id,
            'overtime_events' => [
                [
                    'code' => 'OT_STORE_SM',
                    'name' => 'OT Store SM',
                    'nominal' => 20000,
                    'unit' => 'jam',
                    'position_ids' => [$position->id],
                ],
                [
                    'code' => 'LOAD',
                    'name' => 'Loading in-out event',
                    'nominal' => 150000,
                    'unit' => 'kegiatan',
                    'position_ids' => [$position->id],
                ],
            ],
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'position_id' => $position->id,
            'hire_date' => '2026-01-01',
            'base_salary' => 5000000,
            'pph21_method' => 'gross',
            'pph21_rate' => 0,
            'bpjs_kesehatan_enabled' => false,
            'bpjs_ketenagakerjaan_enabled' => false,
        ]);

        // 1. Submit event overtime per jam (4 hours @ Rp 20.000 = Rp 80.000)
        $this->actingAs($user)->post(route('hris.overtimes.store'), [
            'employee_id' => $employee->id,
            'work_date' => '2026-06-05',
            'is_event' => true,
            'event_name' => 'OT Store SM',
            'start_time' => '18:00',
            'end_time' => '22:00',
            'break_minutes' => 0,
            'status' => 'approved',
            'reason' => 'Tutup toko bulanan',
        ])->assertRedirect();

        // 2. Submit event overtime flat / per kegiatan (Rp 150.000)
        $this->actingAs($user)->post(route('hris.overtimes.store'), [
            'employee_id' => $employee->id,
            'work_date' => '2026-06-06',
            'is_event' => true,
            'event_name' => 'Loading in-out event',
            'start_time' => '18:00',
            'end_time' => '22:00',
            'break_minutes' => 0,
            'status' => 'approved',
            'reason' => 'Loading barang bazaar',
        ])->assertRedirect();

        $this->assertDatabaseHas('overtime_requests', [
            'employee_id' => $employee->id,
            'event_name' => 'OT Store SM',
            'event_nominal' => 80000.00,
            'total_hours' => 4.00,
        ]);

        $this->assertDatabaseHas('overtime_requests', [
            'employee_id' => $employee->id,
            'event_name' => 'Loading in-out event',
            'event_nominal' => 150000.00,
        ]);

        // Generate payroll for 2026-06
        $this->actingAs($user)->post(route('hris.payrolls.generate'), ['period' => '2026-06'])
            ->assertRedirect();

        // Total overtime pay = 80.000 + 150.000 = 230.000
        // Net salary = 5.000.000 + 230.000 = 5.230.000
        $this->assertDatabaseHas('payroll_items', [
            'employee_id' => $employee->id,
            'base_salary' => 5000000.00,
            'overtime_pay' => 230000.00,
            'net_salary' => 5230000.00,
        ]);
    }

    public function test_bpjs_selective_programs_class_and_private_insurance_calculation(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        CompanySetting::query()->create([
            'user_id' => $user->id,
            'name' => 'PT Asuransi Sejahtera',
            'bpjs_kesehatan_enabled' => true,
            'bpjs_ketenagakerjaan_enabled' => true,
            'bpjs_jkk_enabled' => true,
            'bpjs_jkm_enabled' => true,
            'bpjs_jht_enabled' => true,
            'bpjs_jp_enabled' => false, // JP disabled at company level
            'bpjs_kesehatan_default_class' => 'I',
            'bpjs_jkk_rate' => 0.24,
            'private_insurance_enabled' => true,
            'private_insurance_name' => 'Prudential Corporate',
            'private_insurance_nominal' => 150_000,
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'hire_date' => '2026-01-01',
            'base_salary' => 10_000_000,
            'pph21_method' => 'gross',
            'pph21_rate' => 0,
            'bpjs_kesehatan_number' => '00012345678',
            'bpjs_ketenagakerjaan_number' => '1234567890',
            'bpjs_kesehatan_enabled' => true,
            'bpjs_kesehatan_class' => 'II',
            'bpjs_ketenagakerjaan_enabled' => true,
            'bpjs_jkk_enabled' => true,
            'bpjs_jkm_enabled' => false, // JKM disabled for this employee
            'bpjs_jht_enabled' => true,
            'bpjs_jp_enabled' => false,
            'private_insurance_enabled' => true,
            'private_insurance_name' => 'Prudential Platinum',
            'private_insurance_nominal' => 200_000,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        $this->actingAs($user)
            ->post(route('hris.payrolls.generate'), ['period' => '2026-07'])
            ->assertRedirect();

        // Base 10.000.000:
        // BPJS Kes Company: 400.000, Employee: 100.000 (Class II)
        // BPJS JKK Company (0.24%): 24.000
        // BPJS JKM Company: 0 (disabled)
        // BPJS JHT Company (3.7%): 370.000, Employee (2%): 200.000
        // BPJS JP: 0 (disabled)
        // Private insurance deduction: 200.000
        // Total BPJS Company: 400.000 + 24.000 + 370.000 = 794.000
        // Total BPJS Employee (inc private insurance): 100.000 + 200.000 + 200.000 = 500.000
        // Net Salary: 10.000.000 - 500.000 = 9.500.000

        $this->assertDatabaseHas('payroll_items', [
            'employee_id' => $employee->id,
            'base_salary' => 10000000.00,
            'bpjs_kesehatan_class' => 'II',
            'bpjs_kesehatan_company' => 400000.00,
            'bpjs_kesehatan_employee' => 100000.00,
            'bpjs_jkk_company' => 24000.00,
            'bpjs_jkm_company' => 0.00,
            'bpjs_jht_company' => 370000.00,
            'bpjs_jht_employee' => 200000.00,
            'bpjs_jp_company' => 0.00,
            'bpjs_jp_employee' => 0.00,
            'private_insurance_name' => 'Prudential Platinum',
            'private_insurance_nominal' => 200000.00,
            'bpjs_total_company' => 794000.00,
            'bpjs_total_employee' => 500000.00,
            'deductions_total' => 500000.00,
            'net_salary' => 9500000.00,
        ]);
    }

    public function test_payroll_can_be_locked_and_unlocked_with_phone_number_pin()
    {
        $user1 = User::factory()->create([
            'email_verified_at' => now(),
            'phone' => '081234567890',
        ]);

        $user2 = User::factory()->create([
            'email_verified_at' => now(),
            'phone' => '089876543210',
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user1->id,
            'base_salary' => 5_000_000,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        $this->actingAs($user1)
            ->post(route('hris.payrolls.generate'), ['period' => '2026-08'])
            ->assertRedirect();

        $run = PayrollRun::query()->where('user_id', $user1->id)->where('period', '2026-08')->firstOrFail();
        $item = $run->items()->firstOrFail();

        // 1. User 1 locks payroll
        $this->actingAs($user1)
            ->post(route('hris.payrolls.lock', $run))
            ->assertRedirect()
            ->assertSessionHas('success');

        $run->refresh();
        $this->assertTrue($run->is_locked);
        $this->assertEquals($user1->id, $run->locked_by);

        // 2. User 1 (who locked it) CAN still edit payroll item
        $this->actingAs($user1)
            ->put(route('hris.payrolls.items.update', [$run, $item]), [
                'base_salary' => 6_000_000,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        // 3. Attach user2 as sub-account or team member
        // In our test, simulate another user in the company attempting to edit while locked by user 1
        // We set user2's owner ID to user1 or test controller check
        // For testing, user2 attempts unlock with WRONG PIN
        $this->actingAs($user1)
            ->post(route('hris.payrolls.lock', $run), [
                'pin' => '089999999999',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertTrue($run->fresh()->is_locked);

        // 4. Unlock with correct PIN (user 1's phone number)
        $this->actingAs($user1)
            ->post(route('hris.payrolls.lock', $run), [
                'pin' => '081234567890',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertFalse($run->fresh()->is_locked);
    }

    public function test_payroll_can_be_exported_as_csv(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'employee_code' => 'EMP-CSV-01',
            'first_name' => 'Budi',
            'last_name' => 'Santoso',
            'hire_date' => '2026-01-01',
            'base_salary' => 6_000_000,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        EmployeeBankAccount::query()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'bank_name' => 'BCA',
            'account_number' => '1234567890',
            'account_holder_name' => 'BUDI SANTOSO',
            'is_primary' => true,
        ]);

        $this->actingAs($user)
            ->post(route('hris.payrolls.generate'), ['period' => '2026-06'])
            ->assertRedirect();

        $run = PayrollRun::query()->where('user_id', $user->id)->where('period', '2026-06')->firstOrFail();

        $this->actingAs($user)
            ->post(route('hris.payrolls.save', $run))
            ->assertRedirect();

        $response = $this->actingAs($user)
            ->get(route('hris.payrolls.export.csv', $run))
            ->assertOk();

        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));
        $content = $response->streamedContent();
        $this->assertStringContainsString('EMP-CSV-01', $content);
        $this->assertStringContainsString('Budi Santoso', $content);
        $this->assertStringContainsString('BCA', $content);
        $this->assertStringContainsString('1234567890', $content);
    }

    public function test_thr_payroll_can_be_exported_as_csv(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'employee_code' => 'THR-CSV-01',
            'first_name' => 'Siti',
            'last_name' => 'Aminah',
            'hire_date' => '2025-01-01',
            'base_salary' => 5_000_000,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        $this->actingAs($user)
            ->post(route('hris.payrolls.thr.generate'), ['reference_date' => '2026-03-15'])
            ->assertRedirect();

        $run = PayrollRun::query()->where('user_id', $user->id)->where('period', '2026-03')->where('type', 'thr')->firstOrFail();

        $this->actingAs($user)
            ->post(route('hris.payrolls.save', $run))
            ->assertRedirect();

        $response = $this->actingAs($user)
            ->get(route('hris.payrolls.export.csv', $run))
            ->assertOk();

        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));
        $content = $response->streamedContent();
        $this->assertStringContainsString('THR-CSV-01', $content);
        $this->assertStringContainsString('Siti Aminah', $content);
        $this->assertStringContainsString('Masa Kerja (Bulan)', $content);
        $this->assertStringContainsString('Nominal THR', $content);
    }

    public function test_draft_payroll_can_be_exported_as_csv_before_being_saved(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'employee_code' => 'DRAFT-CSV-01',
            'first_name' => 'Ahmad',
            'last_name' => 'Dahlan',
            'hire_date' => '2026-01-01',
            'base_salary' => 7_500_000,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        $this->actingAs($user)
            ->post(route('hris.payrolls.generate'), ['period' => '2026-07'])
            ->assertRedirect();

        $run = PayrollRun::query()->where('user_id', $user->id)->where('period', '2026-07')->firstOrFail();
        $this->assertFalse($run->is_saved);

        $response = $this->actingAs($user)
            ->get(route('hris.payrolls.export.csv', $run))
            ->assertOk();

        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));
        $this->assertStringContainsString('payroll_2026-07_'.$run->code.'_draft.csv', (string) $response->headers->get('content-disposition'));
        $content = $response->streamedContent();
        $this->assertStringContainsString('DRAFT-CSV-01', $content);
        $this->assertStringContainsString('Ahmad Dahlan', $content);
    }

    public function test_payroll_generation_includes_attendance_late_penalties_in_denda_deductions(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'hire_date' => '2026-01-01',
            'base_salary' => 6_000_000,
            'pph21_method' => 'gross',
            'pph21_rate' => 0,
            'bpjs_kesehatan_enabled' => false,
            'bpjs_ketenagakerjaan_enabled' => false,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        // Create attendances with late penalties in May 2026
        EmployeeAttendance::query()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'attendance_date' => '2026-05-10',
            'status' => 'late',
            'late_minutes' => 20,
            'late_penalty' => 20000,
            'check_in_at' => '2026-05-10 09:20:00',
        ]);

        EmployeeAttendance::query()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'attendance_date' => '2026-05-15',
            'status' => 'late',
            'late_minutes' => 45,
            'late_penalty' => 50000,
            'check_in_at' => '2026-05-15 09:45:00',
        ]);

        $this->actingAs($user)
            ->post(route('hris.payrolls.generate'), ['period' => '2026-05'])
            ->assertRedirect();

        $run = PayrollRun::query()->where('user_id', $user->id)->where('period', '2026-05')->firstOrFail();
        $item = $run->items()->where('employee_id', $employee->id)->firstOrFail();

        // 20.000 + 50.000 = 70.000
        $this->assertEquals(70000.00, (float) $item->denda_deduction);
        $this->assertEquals(6000000.00 - 70000.00, (float) $item->net_salary);
    }

    public function test_draft_csv_export_contains_ktp_npwp_ptkp_itemized_allowances_and_benefit_columns(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'employee_code' => 'EMP-DRAFT-01',
            'first_name' => 'Dewi',
            'last_name' => 'Lestari',
            'ktp_number' => '3201019908870001',
            'npwp_number' => '098765432100000',
            'ptkp_category' => 'TK/0',
            'base_salary' => 5_000_000,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        EmployeeAllowance::create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'name' => 'Tunjangan Transport',
            'amount' => 400_000,
            'is_active' => true,
            'effective_start_date' => '2026-01-01',
        ]);

        EmployeeAllowance::create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'name' => 'Tunjangan Makan',
            'amount' => 350_000,
            'is_active' => true,
            'effective_start_date' => '2026-01-01',
        ]);

        $this->actingAs($user)
            ->post(route('hris.payrolls.generate'), ['period' => '2026-07'])
            ->assertRedirect();

        $run = PayrollRun::query()->where('user_id', $user->id)->where('period', '2026-07')->firstOrFail();

        $response = $this->actingAs($user)
            ->get(route('hris.payrolls.export.csv', $run))
            ->assertOk();

        $content = $response->streamedContent();

        // Check tax and ID columns
        $this->assertStringContainsString('No. KTP', $content);
        $this->assertStringContainsString('No. NPWP', $content);
        $this->assertStringContainsString('Status Pajak', $content);
        $this->assertStringContainsString('3201019908870001', $content);
        $this->assertStringContainsString('098765432100000', $content);
        $this->assertStringContainsString('TK/0', $content);

        // Check itemized allowances and total
        $this->assertStringContainsString('Tunjangan Transport', $content);
        $this->assertStringContainsString('Tunjangan Makan', $content);
        $this->assertStringContainsString('Total Tunjangan Diterima', $content);

        // Check benefit categorization headers
        $this->assertStringContainsString('Benefit - BPJS TK Perusahaan', $content);
        $this->assertStringContainsString('Benefit - BPJS Kes Perusahaan', $content);
        $this->assertStringContainsString('Benefit - Tunjangan PPh 21', $content);
        $this->assertStringContainsString('Potongan PPh 21', $content);
    }

    public function test_unrecorded_attendance_cutoff_applies_full_day_alpha_prorate_deduction(): void
    {
        Carbon::setTestNow('2026-05-26 10:00:00');

        try {
            $user = User::factory()->create([
                'email_verified_at' => now(),
            ]);

            CompanySetting::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'active_working_days' => 20,
                    'working_days_type' => 'fixed',
                    'unrecorded_cutoff_penalty_enabled' => true,
                    'attendance_revision_cutoff_day' => '5',
                    'bpjs_kesehatan_enabled' => false,
                    'bpjs_ketenagakerjaan_enabled' => false,
                ]
            );

            $employee = Employee::factory()->create([
                'user_id' => $user->id,
                'base_salary' => 4_000_000, // per day = 200.000
                'is_active' => true,
                'employment_status' => 'active',
                'hire_date' => '2026-01-01',
                'pph21_enabled' => false,
                'pph21_method' => 'none',
                'pph21_rate' => 0,
                'bpjs_kesehatan_enabled' => false,
                'bpjs_ketenagakerjaan_enabled' => false,
            ]);

            // May 1, 2026 (Fri): clock in only -> not Alpha
            EmployeeAttendance::query()->create([
                'user_id' => $user->id,
                'employee_id' => $employee->id,
                'attendance_date' => '2026-05-01',
                'status' => 'present',
                'check_in_at' => '2026-05-01 08:00:00',
                'check_out_at' => null,
            ]);

            // May 4, 2026 (Mon): clock out only -> not Alpha
            EmployeeAttendance::query()->create([
                'user_id' => $user->id,
                'employee_id' => $employee->id,
                'attendance_date' => '2026-05-04',
                'status' => 'present',
                'check_in_at' => null,
                'check_out_at' => '2026-05-04 17:00:00',
            ]);

            // May 5, 2026 (Tue): marked absent with neither check_in_at nor check_out_at -> 1 day Alpha (200.000)
            EmployeeAttendance::query()->create([
                'user_id' => $user->id,
                'employee_id' => $employee->id,
                'attendance_date' => '2026-05-05',
                'status' => 'absent',
                'check_in_at' => null,
                'check_out_at' => null,
            ]);

            $this->actingAs($user)
                ->post(route('hris.payrolls.generate'), ['period' => '2026-05'])
                ->assertRedirect();

            $run = PayrollRun::query()->where('user_id', $user->id)->where('period', '2026-05')->firstOrFail();
            $item = $run->items()->where('employee_id', $employee->id)->firstOrFail();

            $this->assertSame(200_000.0, (float) $item->denda_deduction);
            $this->assertCount(1, $item->denda_breakdown);
            $this->assertSame('2026-05-05', $item->denda_breakdown[0]['date']);
            $this->assertSame('Potongan Alpha (Tidak Absen Sampai Cutoff)', $item->denda_breakdown[0]['title']);
            $this->assertSame(200_000.0, (float) $item->denda_breakdown[0]['amount']);
            $this->assertEquals(4_000_000.0 - 200_000.0, (float) $item->net_salary);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_unrecorded_attendance_cutoff_skips_days_before_hire_date_and_after_offboarding(): void
    {
        Carbon::setTestNow('2026-12-08 15:00:00');

        try {
            $user = User::factory()->create([
                'email_verified_at' => now(),
            ]);

            CompanySetting::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'active_working_days' => 23,
                    'working_days_type' => 'fixed',
                    'unrecorded_cutoff_penalty_enabled' => true,
                    'attendance_revision_cutoff_day' => 'end_of_month',
                    'bpjs_kesehatan_enabled' => false,
                    'bpjs_ketenagakerjaan_enabled' => false,
                ]
            );

            $newJoiner = Employee::factory()->create([
                'user_id' => $user->id,
                'base_salary' => 4_600_000,
                'is_active' => true,
                'employment_status' => 'active',
                'hire_date' => '2026-12-07',
                'pph21_method' => 'gross',
                'pph21_rate' => 0,
                'bpjs_kesehatan_enabled' => false,
                'bpjs_ketenagakerjaan_enabled' => false,
            ]);

            EmployeeAttendance::query()->create([
                'user_id' => $user->id,
                'employee_id' => $newJoiner->id,
                'attendance_date' => '2026-12-07',
                'status' => 'present',
                'check_in_at' => '2026-12-07 08:00:00',
                'check_out_at' => '2026-12-07 17:00:00',
            ]);
            EmployeeAttendance::query()->create([
                'user_id' => $user->id,
                'employee_id' => $newJoiner->id,
                'attendance_date' => '2026-12-08',
                'status' => 'present',
                'check_in_at' => '2026-12-08 08:00:00',
                'check_out_at' => '2026-12-08 17:00:00',
            ]);

            $offboardedEmployee = Employee::factory()->create([
                'user_id' => $user->id,
                'base_salary' => 4_600_000,
                'is_active' => false,
                'employment_status' => 'resigned',
                'hire_date' => '2026-01-01',
                'offboarded_at' => '2026-12-02',
                'pph21_method' => 'gross',
                'pph21_rate' => 0,
                'bpjs_kesehatan_enabled' => false,
                'bpjs_ketenagakerjaan_enabled' => false,
            ]);

            EmployeeAttendance::query()->create([
                'user_id' => $user->id,
                'employee_id' => $offboardedEmployee->id,
                'attendance_date' => '2026-12-01',
                'status' => 'present',
                'check_in_at' => '2026-12-01 08:00:00',
                'check_out_at' => '2026-12-01 17:00:00',
            ]);
            EmployeeAttendance::query()->create([
                'user_id' => $user->id,
                'employee_id' => $offboardedEmployee->id,
                'attendance_date' => '2026-12-02',
                'status' => 'present',
                'check_in_at' => '2026-12-02 08:00:00',
                'check_out_at' => '2026-12-02 17:00:00',
            ]);

            $this->actingAs($user)
                ->post(route('hris.payrolls.generate'), ['period' => '2026-12'])
                ->assertRedirect();

            $run = PayrollRun::query()->where('user_id', $user->id)->where('period', '2026-12')->firstOrFail();

            $newJoinerItem = $run->items()->where('employee_id', $newJoiner->id)->firstOrFail();
            $this->assertEquals(0.0, (float) $newJoinerItem->denda_deduction);
            $this->assertSame([], $newJoinerItem->denda_breakdown);

            $offboardedItem = $run->items()->where('employee_id', $offboardedEmployee->id)->firstOrFail();
            $this->assertEquals(0.0, (float) $offboardedItem->denda_deduction);
            $this->assertSame([], $offboardedItem->denda_breakdown);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_csv_export_places_total_sum_row_above_header_for_both_draft_and_saved_payroll(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $emp1 = Employee::factory()->create([
            'user_id' => $user->id,
            'employee_code' => 'EMP-TOT-01',
            'first_name' => 'Karyawan',
            'last_name' => 'Satu',
            'base_salary' => 5_000_000,
            'is_active' => true,
            'employment_status' => 'active',
            'hire_date' => '2026-01-01',
            'pph21_method' => 'gross',
            'pph21_rate' => 0,
            'bpjs_kesehatan_enabled' => false,
            'bpjs_ketenagakerjaan_enabled' => false,
        ]);

        $emp2 = Employee::factory()->create([
            'user_id' => $user->id,
            'employee_code' => 'EMP-TOT-02',
            'first_name' => 'Karyawan',
            'last_name' => 'Dua',
            'base_salary' => 7_000_000,
            'is_active' => true,
            'employment_status' => 'active',
            'hire_date' => '2026-01-01',
            'pph21_method' => 'gross',
            'pph21_rate' => 0,
            'bpjs_kesehatan_enabled' => false,
            'bpjs_ketenagakerjaan_enabled' => false,
        ]);

        $this->actingAs($user)
            ->post(route('hris.payrolls.generate'), ['period' => '2026-08'])
            ->assertRedirect();

        $run = PayrollRun::query()->where('user_id', $user->id)->where('period', '2026-08')->firstOrFail();
        $this->assertFalse($run->is_saved);

        // 1. Test Draft CSV
        $responseDraft = $this->actingAs($user)
            ->get(route('hris.payrolls.export.csv', $run))
            ->assertOk();

        $contentDraft = $responseDraft->streamedContent();
        // Remove UTF-8 BOM if present
        $cleanContent = ltrim($contentDraft, "\xEF\xBB\xBF");
        $lines = explode("\n", trim($cleanContent));

        // Line 0 must be TOTAL row
        $totalRow = str_getcsv($lines[0]);
        $this->assertEquals('TOTAL', $totalRow[0]);

        // Line 1 must be table header
        $headerRow = str_getcsv($lines[1]);
        $this->assertEquals('No', $headerRow[0]);
        $this->assertEquals('NIK', $headerRow[1]);
        $this->assertEquals('Nama Karyawan', $headerRow[2]);

        // Check Gaji Pokok column index
        $gajiPokokIndex = array_search('Gaji Pokok', $headerRow, true);
        $this->assertNotFalse($gajiPokokIndex);
        $this->assertEquals(12_000_000, (int) $totalRow[$gajiPokokIndex]);

        // Check Gaji Bersih column index
        $gajiBersihIndex = array_search('Gaji Bersih', $headerRow, true);
        $this->assertNotFalse($gajiBersihIndex);
        $this->assertEquals(12_000_000, (int) $totalRow[$gajiBersihIndex]);

        // 2. Save Payroll and test Saved CSV
        $this->actingAs($user)
            ->post(route('hris.payrolls.save', $run))
            ->assertRedirect();
        $this->assertTrue($run->fresh()->is_saved);

        $responseSaved = $this->actingAs($user)
            ->get(route('hris.payrolls.export.csv', $run))
            ->assertOk();

        $cleanSavedContent = ltrim($responseSaved->streamedContent(), "\xEF\xBB\xBF");
        $savedLines = explode("\n", trim($cleanSavedContent));

        $savedTotalRow = str_getcsv($savedLines[0]);
        $this->assertEquals('TOTAL', $savedTotalRow[0]);
        $this->assertEquals(12_000_000, (int) $savedTotalRow[$gajiPokokIndex]);

        $savedHeaderRow = str_getcsv($savedLines[1]);
        $this->assertEquals('No', $savedHeaderRow[0]);
        $this->assertEquals('Gaji Pokok', $savedHeaderRow[$gajiPokokIndex]);
    }

    public function test_excel_export_places_total_sum_row_above_header(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $emp = Employee::factory()->create([
            'user_id' => $user->id,
            'base_salary' => 6_000_000,
            'is_active' => true,
            'employment_status' => 'active',
            'hire_date' => '2026-01-01',
            'pph21_method' => 'gross',
            'pph21_rate' => 0,
            'bpjs_kesehatan_enabled' => false,
            'bpjs_ketenagakerjaan_enabled' => false,
        ]);

        $this->actingAs($user)
            ->post(route('hris.payrolls.generate'), ['period' => '2026-09'])
            ->assertRedirect();

        $run = PayrollRun::query()->where('user_id', $user->id)->where('period', '2026-09')->firstOrFail();

        $response = $this->actingAs($user)
            ->get(route('hris.payrolls.export.excel', $run))
            ->assertOk();

        $this->assertEquals('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $response->headers->get('content-type'));

        // Load spreadsheet from streamed content
        $stream = $response->streamedContent();
        $temp = tempnam(sys_get_temp_dir(), 'test_payroll_excel_');
        file_put_contents($temp, $stream);

        $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx;
        $spreadsheet = $reader->load($temp);
        $sheet = $spreadsheet->getActiveSheet();

        // Row 1: TOTAL
        $this->assertEquals('TOTAL', $sheet->getCell('A1')->getValue());
        $this->assertStringStartsWith('=SUM(', (string) $sheet->getCell('N1')->getValue());

        // Row 2: Table Header
        $this->assertEquals('No', $sheet->getCell('A2')->getValue());
        $this->assertEquals('Gaji Pokok', $sheet->getCell('N2')->getValue());

        // Row 3: Employee Data
        $this->assertEquals(6_000_000, (int) $sheet->getCell('N3')->getValue());

        unlink($temp);
    }

    public function test_payroll_generation_accumulates_penalties_using_configured_cutoff_period(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        \App\Models\CompanySetting::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'name' => 'PT Cutoff Test',
                'active_working_days' => 22,
                'payroll_cutoff_day' => '25',
                'late_penalty_enabled' => true,
            ]
        );

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'base_salary' => 5_000_000,
            'hire_date' => '2026-01-01',
            'is_active' => true,
            'employment_status' => 'active',
            'pph21_method' => 'gross',
            'pph21_rate' => 0,
            'bpjs_kesehatan_enabled' => false,
            'bpjs_ketenagakerjaan_enabled' => false,
        ]);

        // Penalty within cutoff: 2026-08-27 (period: 2026-08-26 to 2026-09-25)
        \App\Models\EmployeeAttendance::create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'attendance_date' => '2026-08-27',
            'status' => 'late',
            'late_minutes' => 30,
            'late_penalty' => 50000.00,
            'timezone' => 'Asia/Jakarta',
        ]);

        // Penalty within cutoff: 2026-09-10
        \App\Models\EmployeeAttendance::create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'attendance_date' => '2026-09-10',
            'status' => 'late',
            'late_minutes' => 45,
            'late_penalty' => 75000.00,
            'timezone' => 'Asia/Jakarta',
        ]);

        // Penalty AFTER cutoff: 2026-09-26 (belongs to October period)
        \App\Models\EmployeeAttendance::create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'attendance_date' => '2026-09-26',
            'status' => 'late',
            'late_minutes' => 60,
            'late_penalty' => 100000.00,
            'timezone' => 'Asia/Jakarta',
        ]);

        $this->actingAs($user)
            ->post(route('hris.payrolls.generate'), ['period' => '2026-09'])
            ->assertRedirect();

        $run = PayrollRun::query()->where('user_id', $user->id)->where('period', '2026-09')->firstOrFail();
        $this->assertEquals('2026-08-26', $run->period_start->toDateString());
        $this->assertEquals('2026-09-25', $run->period_end->toDateString());

        $item = $run->items()->where('employee_id', $employee->id)->firstOrFail();
        // 50.000 + 75.000 = 125.000 (excludes 100.000 on 2026-09-26)
        $this->assertEquals(125000.00, (float) $item->denda_deduction);
        $this->assertEquals(5000000.00 - 125000.00, (float) $item->net_salary);
    }

    public function test_payroll_generation_automatically_calculates_late_penalties_when_not_previously_stored(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        CompanySetting::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'late_penalty_enabled' => true,
                'late_tolerance_minutes' => 15,
                'late_penalty_type' => 'tiered',
                'late_penalty_tiers' => [
                    ['from_minute' => 1, 'to_minute' => 15, 'penalty_amount' => 0],
                    ['from_minute' => 16, 'to_minute' => 30, 'penalty_amount' => 20000],
                    ['from_minute' => 31, 'to_minute' => 60, 'penalty_amount' => 50000],
                ],
            ]
        );

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'hire_date' => '2026-01-01',
            'base_salary' => 6_000_000,
            'pph21_method' => 'gross',
            'pph21_rate' => 0,
            'bpjs_kesehatan_enabled' => false,
            'bpjs_ketenagakerjaan_enabled' => false,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        // Schedule with custom shift_code (no matching WorkShift code)
        \App\Models\EmployeeSchedule::query()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'work_date' => '2026-05-11',
            'shift_code' => 'CUSTOM_PAGI',
            'start_time' => '08:00:00',
            'end_time' => '17:00:00',
            'is_day_off' => false,
        ]);

        // Attendance 1: late 35 minutes (check_in 08:35), late_penalty is 0.00 and late_minutes is null
        $att1 = EmployeeAttendance::query()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'attendance_date' => '2026-05-11',
            'status' => 'late',
            'late_minutes' => null,
            'late_penalty' => 0.00,
            'check_in_at' => '2026-05-11 08:35:00',
        ]);

        // Attendance 2: explicitly marked late, no check-in time recorded -> should fall back to first non-zero tier (20,000)
        $att2 = EmployeeAttendance::query()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'attendance_date' => '2026-05-12',
            'status' => 'late',
            'late_minutes' => null,
            'late_penalty' => 0.00,
            'check_in_at' => null,
        ]);

        $this->actingAs($user)
            ->post(route('hris.payrolls.generate'), ['period' => '2026-05'])
            ->assertRedirect();

        $run = PayrollRun::query()->where('user_id', $user->id)->where('period', '2026-05')->firstOrFail();
        $item = $run->items()->where('employee_id', $employee->id)->firstOrFail();

        // 50.000 (att1: 35 min tier) + 20.000 (att2: fallback tier) = 70.000
        $this->assertEquals(70000.00, (float) $item->denda_deduction);
        $this->assertEquals(6000000.00 - 70000.00, (float) $item->net_salary);

        // Assert attendance record was updated in database
        $this->assertEquals(50000.00, (float) $att1->fresh()->late_penalty);
        $this->assertEquals(35, (int) $att1->fresh()->late_minutes);
        $this->assertEquals(20000.00, (float) $att2->fresh()->late_penalty);
    }

    public function test_payroll_generation_automatically_applies_half_day_prorate_deduction_for_excessive_lateness(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        CompanySetting::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'late_penalty_enabled' => true,
                'late_half_day_enabled' => true,
                'late_half_day_cutoff_minutes' => 60,
                'late_half_day_penalty_type' => 'prorate_half_day',
                'active_working_days' => 20,
            ]
        );

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'hire_date' => '2026-01-01',
            'base_salary' => 4_000_000,
            'pph21_method' => 'gross',
            'pph21_rate' => 0,
            'bpjs_kesehatan_enabled' => false,
            'bpjs_ketenagakerjaan_enabled' => false,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        EmployeeAllowance::query()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'name' => 'Tunjangan Tetap',
            'amount' => 1_000_000,
            'is_active' => true,
        ]);

        // Schedule: start 08:00
        \App\Models\EmployeeSchedule::query()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'work_date' => '2026-05-12',
            'shift_code' => 'REG',
            'start_time' => '08:00:00',
            'end_time' => '17:00:00',
            'is_day_off' => false,
        ]);

        // Attendance: check_in at 09:15 (late 75 minutes >= 60 min cutoff)
        // 50% prorate = 0.5 * (5,000,000 / 20) = 125,000
        $att = EmployeeAttendance::query()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'attendance_date' => '2026-05-12',
            'status' => 'late',
            'late_minutes' => null,
            'late_penalty' => 0.00,
            'is_half_day' => false,
            'check_in_at' => '2026-05-12 09:15:00',
        ]);

        $this->actingAs($user)
            ->post(route('hris.payrolls.generate'), ['period' => '2026-05'])
            ->assertRedirect();

        $run = PayrollRun::query()->where('user_id', $user->id)->where('period', '2026-05')->firstOrFail();
        $item = $run->items()->where('employee_id', $employee->id)->firstOrFail();

        $this->assertEquals(100000.00, (float) $item->denda_deduction);
        $this->assertEquals(5000000.00 - 100000.00, (float) $item->net_salary);
        $this->assertEquals(100000.00, (float) $att->fresh()->late_penalty);
        $this->assertTrue((bool) $att->fresh()->is_half_day);
    }

    public function test_export_csv_and_excel_orders_benefits_after_net_salary_and_uses_iuran_and_total_tunjangan(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'employee_code' => 'EMP-EXP-01',
            'first_name' => 'Budi',
            'last_name' => 'Santoso',
            'base_salary' => 5_000_000,
            'is_active' => true,
            'employment_status' => 'active',
            'hire_date' => '2026-01-01',
            'pph21_method' => 'gross',
            'pph21_rate' => 0,
            'bpjs_kesehatan_enabled' => true,
            'bpjs_ketenagakerjaan_enabled' => true,
        ]);

        EmployeeAllowance::create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'name' => 'Tunjangan Makan',
            'amount' => 500_000,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->post(route('hris.payrolls.generate'), ['period' => '2026-06'])
            ->assertRedirect();

        $run = PayrollRun::query()->where('user_id', $user->id)->where('period', '2026-06')->firstOrFail();
        $item = $run->items()->where('employee_id', $employee->id)->firstOrFail();

        // Update item with variable allowance, overtime, and bonus
        $this->actingAs($user)->put(route('hris.payrolls.items.update', [$run, $item]), [
            'base_salary' => 5_000_000,
            'overtime_hours' => 2,
            'overtime_pay' => 200_000,
            'variable_allowances' => [
                ['name' => 'Transport Harian', 'amount' => 300_000],
            ],
            'bonuses' => [
                ['name' => 'Insentif Sales', 'amount' => 400_000],
            ],
        ])->assertRedirect();

        $item->refresh();

        // 1. Test CSV Export
        $responseCsv = $this->actingAs($user)
            ->get(route('hris.payrolls.export.csv', $run))
            ->assertOk();

        $cleanContent = ltrim($responseCsv->streamedContent(), "\xEF\xBB\xBF");
        $lines = explode("\n", trim($cleanContent));
        $headerRow = str_getcsv($lines[1]);
        $dataRow = str_getcsv($lines[2]);

        // Check header names
        $this->assertContains('Total Tunjangan', $headerRow);
        $this->assertContains('Iuran BPJS TK', $headerRow);
        $this->assertContains('Iuran BPJS Kesehatan', $headerRow);
        $this->assertContains('Iuran Asuransi Swasta', $headerRow);
        $this->assertContains('Benefit - BPJS TK Perusahaan', $headerRow);
        $this->assertContains('Benefit - BPJS Kes Perusahaan', $headerRow);
        $this->assertContains('Benefit - Tunjangan PPh 21', $headerRow);

        // Check positions: Benefit columns must be to the right of Gaji Bersih
        $gajiBersihIdx = array_search('Gaji Bersih', $headerRow, true);
        $bpjsTkBenefitIdx = array_search('Benefit - BPJS TK Perusahaan', $headerRow, true);
        $bpjsKesBenefitIdx = array_search('Benefit - BPJS Kes Perusahaan', $headerRow, true);
        $pphBenefitIdx = array_search('Benefit - Tunjangan PPh 21', $headerRow, true);

        $this->assertNotFalse($gajiBersihIdx);
        $this->assertNotFalse($bpjsTkBenefitIdx);
        $this->assertGreaterThan($gajiBersihIdx, $bpjsTkBenefitIdx);
        $this->assertGreaterThan($gajiBersihIdx, $bpjsKesBenefitIdx);
        $this->assertGreaterThan($gajiBersihIdx, $pphBenefitIdx);

        // Check Total Tunjangan value: 500,000 (tetap) + 300,000 (tidak tetap) + 200,000 (lembur) + 400,000 (bonus) = 1,400,000
        $totalTunjanganIdx = array_search('Total Tunjangan', $headerRow, true);
        $this->assertNotFalse($totalTunjanganIdx);
        $this->assertEquals(1_400_000, (int) $dataRow[$totalTunjanganIdx]);

        // 2. Test Excel Export
        $responseExcel = $this->actingAs($user)
            ->get(route('hris.payrolls.export.excel', $run))
            ->assertOk();

        $stream = $responseExcel->streamedContent();
        $temp = tempnam(sys_get_temp_dir(), 'test_payroll_excel_');
        file_put_contents($temp, $stream);

        $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx;
        $spreadsheet = $reader->load($temp);
        $sheet = $spreadsheet->getActiveSheet();

        // Check Row 2 header
        $excelHeaders = [];
        $col = 1;
        while ($sheet->getCell(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col).'2')->getValue() !== null) {
            $excelHeaders[] = $sheet->getCell(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col).'2')->getValue();
            $col++;
        }

        $this->assertContains('Total Tunjangan', $excelHeaders);
        $this->assertContains('Iuran BPJS TK', $excelHeaders);
        $this->assertContains('Iuran BPJS Kesehatan', $excelHeaders);
        $this->assertContains('Iuran Asuransi Swasta', $excelHeaders);

        $excelGajiBersihIdx = array_search('Gaji Bersih', $excelHeaders, true);
        $excelBpjsTkBenefitIdx = array_search('Benefit - BPJS TK Perusahaan', $excelHeaders, true);
        $this->assertGreaterThan($excelGajiBersihIdx, $excelBpjsTkBenefitIdx);

        // Check data row value for Total Tunjangan
        $excelTotalTunjanganIdx = array_search('Total Tunjangan', $excelHeaders, true);
        $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($excelTotalTunjanganIdx + 1);
        $this->assertEquals(1_400_000, (int) $sheet->getCell($colLetter.'3')->getValue());

        unlink($temp);
    }

    public function test_payroll_generation_populates_denda_breakdown(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        CompanySetting::query()->create([
            'user_id' => $user->id,
            'late_penalty_enabled' => true,
            'late_tolerance_minutes' => 15,
            'late_penalty_type' => 'progressive',
            'late_base_penalty_minutes' => 15,
            'late_base_penalty_amount' => 25_000,
            'late_incremental_penalty_amount' => 5_000,
            'late_incremental_unit_minutes' => 5,
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'base_salary' => 6_000_000,
            'pph21_method' => 'none',
            'pph21_rate' => 0,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        // Manual denda
        EmployeeDeduction::query()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'type' => 'denda',
            'amount' => 50_000,
            'notes' => 'Denda keterlambatan briefing',
            'deduction_date' => '2026-03-05',
        ]);

        // Attendance late
        EmployeeAttendance::query()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'attendance_date' => '2026-03-10',
            'status' => 'late',
            'late_minutes' => 20,
            'late_penalty' => 30_000,
            'check_in_at' => '2026-03-10 09:20:00',
        ]);

        $this->actingAs($user)
            ->post(route('hris.payrolls.generate'), [
                'period' => '2026-03',
            ])
            ->assertRedirect();

        $item = PayrollItem::query()->where('employee_id', $employee->id)->firstOrFail();

        $this->assertEquals(80_000, (float) $item->denda_deduction);
        $this->assertIsArray($item->denda_breakdown);
        $this->assertCount(2, $item->denda_breakdown);

        $manualItem = collect($item->denda_breakdown)->firstWhere('type', 'manual_denda');
        $this->assertNotNull($manualItem);
        $this->assertEquals(50_000, $manualItem['amount']);
        $this->assertFalse($manualItem['is_reverted']);

        $lateItem = collect($item->denda_breakdown)->firstWhere('type', 'late_attendance');
        $this->assertNotNull($lateItem);
        $this->assertEquals(30_000, $lateItem['amount']);
        $this->assertFalse($lateItem['is_reverted']);
    }

    public function test_can_revert_denda_item_and_recalculate_totals(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $run = PayrollRun::query()->create([
            'user_id' => $user->id,
            'period' => '2026-04',
            'type' => 'regular',
            'period_start' => '2026-04-01',
            'period_end' => '2026-04-30',
            'employees_count' => 1,
            'total_base_salary' => 5_000_000,
            'total_allowances' => 0,
            'total_deductions' => 80_000,
            'total_net_salary' => 4_920_000,
            'is_saved' => false,
            'is_locked' => false,
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'base_salary' => 5_000_000,
        ]);

        $item = PayrollItem::query()->create([
            'user_id' => $user->id,
            'payroll_run_id' => $run->id,
            'employee_id' => $employee->id,
            'base_salary' => 5_000_000,
            'allowances_total' => 0,
            'denda_deduction' => 80_000,
            'deductions_total' => 80_000,
            'net_salary' => 4_920_000,
            'denda_breakdown' => [
                [
                    'id' => 'late_101',
                    'type' => 'late_attendance',
                    'type_label' => 'Keterlambatan Presensi',
                    'reference_id' => 101,
                    'date' => '2026-04-10',
                    'title' => 'Denda Keterlambatan',
                    'description' => 'Terlambat 20 menit',
                    'amount' => 30_000,
                    'is_reverted' => false,
                ],
                [
                    'id' => 'manual_202',
                    'type' => 'manual_denda',
                    'type_label' => 'Denda Manual',
                    'reference_id' => 202,
                    'date' => '2026-04-15',
                    'title' => 'Denda Manual',
                    'description' => 'Seragam rusak',
                    'amount' => 50_000,
                    'is_reverted' => false,
                ],
            ],
        ]);

        // Revert late_101 penalty (30,000)
        $this->actingAs($user)
            ->post(route('hris.payrolls.items.revert-denda', [$run, $item]), [
                'denda_id' => 'late_101',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $item->refresh();
        $run->refresh();

        // Denda should now be 50,000 (80,000 - 30,000)
        $this->assertEquals(50_000, (float) $item->denda_deduction);
        $this->assertEquals(50_000, (float) $item->deductions_total);
        $this->assertEquals(4_950_000, (float) $item->net_salary);

        // Run totals refreshed
        $this->assertEquals(50_000, (float) $run->total_deductions);
        $this->assertEquals(4_950_000, (float) $run->total_net_salary);

        $revertedEntry = collect($item->denda_breakdown)->firstWhere('id', 'late_101');
        $this->assertTrue($revertedEntry['is_reverted']);
        $this->assertNotEmpty($revertedEntry['reverted_at']);
        $this->assertEquals($user->name, $revertedEntry['reverted_by']);

        // Test restoring the penalty
        $this->actingAs($user)
            ->post(route('hris.payrolls.items.revert-denda', [$run, $item]), [
                'denda_id' => 'late_101',
                'action' => 'restore',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $item->refresh();
        $run->refresh();

        $this->assertEquals(80_000, (float) $item->denda_deduction);
        $this->assertEquals(80_000, (float) $item->deductions_total);
        $this->assertEquals(4_920_000, (float) $item->net_salary);

        $restoredEntry = collect($item->denda_breakdown)->firstWhere('id', 'late_101');
        $this->assertFalse($restoredEntry['is_reverted']);
    }

    public function test_cannot_revert_denda_if_payroll_is_saved(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $run = PayrollRun::query()->create([
            'user_id' => $user->id,
            'period' => '2026-05',
            'type' => 'regular',
            'period_start' => '2026-05-01',
            'period_end' => '2026-05-31',
            'is_saved' => true,
        ]);

        $employee = Employee::factory()->create(['user_id' => $user->id]);

        $item = PayrollItem::query()->create([
            'user_id' => $user->id,
            'payroll_run_id' => $run->id,
            'employee_id' => $employee->id,
            'base_salary' => 5_000_000,
            'denda_deduction' => 50_000,
            'denda_breakdown' => [
                [
                    'id' => 'manual_1',
                    'type' => 'manual_denda',
                    'amount' => 50_000,
                    'is_reverted' => false,
                ],
            ],
        ]);

        $this->actingAs($user)
            ->post(route('hris.payrolls.items.revert-denda', [$run, $item]), [
                'denda_id' => 'manual_1',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $item->refresh();
        $this->assertEquals(50_000, (float) $item->denda_deduction);
    }

    public function test_generated_payroll_separates_denda_into_late_deduction_and_attendance_deduction(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $run = PayrollRun::query()->create([
            'user_id' => $user->id,
            'period' => '2026-06',
            'type' => 'regular',
            'period_start' => '2026-06-01',
            'period_end' => '2026-06-30',
            'is_saved' => false,
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'employee_code' => 'EMP-SPLIT-01',
            'first_name' => 'Budi',
            'last_name' => 'Santoso',
        ]);

        $item = PayrollItem::query()->create([
            'user_id' => $user->id,
            'payroll_run_id' => $run->id,
            'employee_id' => $employee->id,
            'base_salary' => 6_000_000,
            'denda_deduction' => 80_000,
            'denda_breakdown' => [
                [
                    'id' => 'late_1',
                    'type' => 'late_attendance',
                    'title' => 'Denda Keterlambatan',
                    'amount' => 30_000,
                    'is_reverted' => false,
                ],
                [
                    'id' => 'unrecorded_1',
                    'type' => 'unrecorded_cutoff',
                    'title' => 'Tidak Absen Sampai Cutoff',
                    'amount' => 50_000,
                    'is_reverted' => false,
                ],
            ],
            'deductions_total' => 80_000,
            'net_salary' => 5_920_000,
        ]);

        // 1. Verify index inertia props
        $response = $this->actingAs($user)->get(route('hris.payrolls.index', ['period' => '2026-06']));
        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('hris/payrolls/index')
            ->has('items', 1)
            ->where('items.0.late_deduction', 30_000)
            ->where('items.0.attendance_deduction', 50_000)
        );

        // 2. Verify CSV export has Denda Keterlambatan & Potongan Kehadiran columns
        $csvResponse = $this->actingAs($user)->get(route('hris.payrolls.export.csv', $run))->assertOk();
        $csvContent = ltrim($csvResponse->streamedContent(), "\xEF\xBB\xBF");
        $lines = explode("\n", trim($csvContent));
        $headerRow = str_getcsv($lines[1]);
        $this->assertContains('Denda Keterlambatan', $headerRow);
        $this->assertContains('Potongan Kehadiran', $headerRow);
        $this->assertNotContains('Potongan Denda', $headerRow);
    }

    public function test_generated_payroll_routes_half_day_late_penalty_to_attendance_deduction_and_calculates_allowance_totals(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $run = PayrollRun::query()->create([
            'user_id' => $user->id,
            'period' => '2026-07',
            'type' => 'regular',
            'period_start' => '2026-07-01',
            'period_end' => '2026-07-31',
            'is_saved' => false,
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'employee_code' => 'EMP-HALFDAY-01',
            'first_name' => 'Siti',
            'last_name' => 'Rahma',
        ]);

        PayrollItem::query()->create([
            'user_id' => $user->id,
            'payroll_run_id' => $run->id,
            'employee_id' => $employee->id,
            'base_salary' => 5_000_000,
            'allowances_total' => 500_000,
            'allowance_breakdown' => [
                'Transport' => 300_000,
                'Makan' => 200_000,
            ],
            'variable_allowance_breakdown' => [
                'Insentif Proyek' => 150_000,
            ],
            'bonus_breakdown' => [
                'Bonus Kinerja' => 250_000,
            ],
            'overtime_pay' => 100_000,
            'overtime_hours' => 2,
            'denda_deduction' => 190_000,
            'denda_breakdown' => [
                [
                    'id' => 'late_regular',
                    'type' => 'late_attendance',
                    'title' => 'Denda Keterlambatan',
                    'amount' => 25_000,
                    'is_half_day' => false,
                    'is_reverted' => false,
                ],
                [
                    'id' => 'late_half_day',
                    'type' => 'late_attendance',
                    'title' => 'Potongan Setengah Hari (Terlambat)',
                    'amount' => 100_000,
                    'is_half_day' => true,
                    'is_reverted' => false,
                ],
                [
                    'id' => 'unrecorded_1',
                    'type' => 'unrecorded_cutoff',
                    'title' => 'Tidak Absen Sampai Cutoff',
                    'amount' => 50_000,
                    'is_reverted' => false,
                ],
                [
                    'id' => 'manual_1',
                    'type' => 'manual_denda',
                    'title' => 'Denda Lain',
                    'amount' => 15_000,
                    'is_reverted' => false,
                ],
            ],
            'deductions_total' => 190_000,
            'net_salary' => 5_810_000,
        ]);

        $response = $this->actingAs($user)->get(route('hris.payrolls.index', ['period' => '2026-07']));
        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('hris/payrolls/index')
            ->has('items', 1)
            // Regular late (25k) + manual denda (15k) = 40k in late_deduction
            ->where('items.0.late_deduction', 40_000)
            // Half day late (100k) + unrecorded cutoff (50k) = 150k in attendance_deduction
            ->where('items.0.attendance_deduction', 150_000)
            // Allowances
            ->where('items.0.fixed_allowances_total', 500_000)
            ->where('items.0.variable_allowances_total', 150_000)
            ->where('items.0.bonus_total', 250_000)
            // Total Tunjangan = 500k + 150k + 100k (lembur) + 250k (bonus) = 1_000_000
            ->where('items.0.total_allowances', 1_000_000)
        );
    }

    public function test_net_salary_type_and_bpjs_reported_wage_in_payroll_generation(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        CompanySetting::query()->create([
            'user_id' => $user->id,
            'name' => 'Perusahaan Uji Net BPJS',
            'bpjs_kesehatan_enabled' => true,
            'bpjs_ketenagakerjaan_enabled' => true,
            'bpjs_jkk_rate' => 0.24,
            'bpjs_kesehatan_wage_cap' => 12_000_000,
            'bpjs_jp_wage_cap' => 10_042_300,
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'base_salary' => 10_000_000,
            'salary_type' => 'net',
            'bpjs_kesehatan_reported_wage' => 5_000_000,
            'pph21_method' => 'gross',
            'pph21_rate' => 0,
            'bpjs_kesehatan_number' => '00012345678',
            'bpjs_ketenagakerjaan_number' => '1234567890',
            'bpjs_kesehatan_enabled' => true,
            'bpjs_ketenagakerjaan_enabled' => true,
            'bpjs_jp_enabled' => true,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        $this->actingAs($user)
            ->post(route('hris.payrolls.generate'), ['period' => '2026-05'])
            ->assertRedirect();

        // For net salary (statutory split preserved for e-Dabu/SIPP; employee portions borne by company):
        // Reported Kes wage = 5M -> BPJS Kes: 4% company = 200k, 1% employee = 50k (borne by company)
        // Base wage = 10M -> JKK (0.24%): 24k, JKM (0.3%): 30k
        // JHT (3.7%/2%): 370k company, 200k employee (borne by company)
        // JP (2%/1%): 200k company, 100k employee (borne by company)
        // Total BPJS borne by company = 1,174,000; employee deduction = 0
        // Net salary remains 10,000,000 without BPJS deduction
        $this->assertDatabaseHas('payroll_items', [
            'employee_id' => $employee->id,
            'base_salary' => 10000000.00,
            'salary_type' => 'net',
            'bpjs_kesehatan_reported_wage' => 5000000.00,
            'bpjs_kesehatan_company' => 200000.00,
            'bpjs_kesehatan_employee' => 50000.00,
            'bpjs_jkk_company' => 24000.00,
            'bpjs_jkm_company' => 30000.00,
            'bpjs_jht_company' => 370000.00,
            'bpjs_jht_employee' => 200000.00,
            'bpjs_jp_company' => 200000.00,
            'bpjs_jp_employee' => 100000.00,
            'bpjs_total_company' => 1174000.00,
            'bpjs_total_employee' => 0.00,
            'net_salary' => 10000000.00,
        ]);

        // Verify PayrollPph21Service::gross() includes borne employee BPJS (50k + 200k + 100k = 350k).
        $item = \App\Models\PayrollItem::query()->where('employee_id', $employee->id)->firstOrFail();
        $this->assertSame(10604000.0, app(\App\Services\PayrollPph21Service::class)->gross($item));

        // Verify PayrollAdjustmentService::itemTotals() preserves statutory split and zero employee deduction.
        app(\App\Services\PayrollAdjustmentService::class)->itemTotals($item);
        $this->assertSame(1174000.0, (float) $item->bpjs_total_company);
        $this->assertSame(0.0, (float) $item->bpjs_total_employee);
        $this->assertSame(10000000.0, (float) $item->net_salary);
    }

    public function test_dynamic_h_minus_3_cutoff_follows_calendar_days_and_supports_custom_override(): void
    {
        $service = app(\App\Services\PayrollGenerationService::class);
        $setting = new CompanySetting([
            'payroll_cutoff_day' => 'eom_minus_3',
            'payroll_period_start_day' => null,
        ]);

        $expectedCycles = [
            '2026-02' => ['2026-01-29', '2026-02-25', 28],
            '2026-03' => ['2026-02-26', '2026-03-28', 31],
            '2026-04' => ['2026-03-29', '2026-04-27', 30], // 29-27
            '2026-05' => ['2026-04-28', '2026-05-28', 31], // 28-28
            '2026-06' => ['2026-05-29', '2026-06-27', 30], // back to 29-27
            '2026-07' => ['2026-06-28', '2026-07-28', 31], // 28-28
            '2026-08' => ['2026-07-29', '2026-08-28', 31], // consecutive 31-day month
            '2026-09' => ['2026-08-29', '2026-09-27', 30], // back to 29-27
            '2028-02' => ['2028-01-29', '2028-02-26', 29], // leap year Feb
        ];

        foreach ($expectedCycles as $period => [$expectedStart, $expectedEnd, $expectedDays]) {
            [$start, $end] = $service->calculatePeriodDates($period, $setting);
            $this->assertSame($expectedStart, $start->toDateString(), "Mismatch start for {$period}");
            $this->assertSame($expectedEnd, $end->toDateString(), "Mismatch end for {$period}");
            $this->assertSame($expectedDays, (int) ($start->diffInDays($end->copy()->startOfDay()) + 1), "Mismatch length for {$period}");
        }

        $user = User::factory()->create(['email_verified_at' => now()]);
        CompanySetting::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'active_working_days' => 22,
                'payroll_cutoff_day' => 'eom_minus_3',
                'attendance_revision_cutoff_day' => 'eom_minus_3',
            ]
        );
        Employee::factory()->create([
            'user_id' => $user->id,
            'base_salary' => 5_000_000,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        $this->actingAs($user)
            ->post(route('hris.payrolls.generate'), ['period' => '2026-05'])
            ->assertRedirect();

        $generated = PayrollRun::query()->where('user_id', $user->id)->where('period', '2026-05')->firstOrFail();
        $this->assertSame('2026-04-28', $generated->period_start->toDateString());
        $this->assertSame('2026-05-28', $generated->period_end->toDateString());

        $this->actingAs($user)
            ->post(route('hris.payrolls.generate'), [
                'period' => '2026-06',
                'period_start' => '2026-05-28',
                'period_end' => '2026-06-26',
            ])
            ->assertRedirect();

        $customRun = PayrollRun::query()->where('user_id', $user->id)->where('period', '2026-06')->firstOrFail();
        $this->assertSame('2026-05-28', $customRun->period_start->toDateString());
        $this->assertSame('2026-06-26', $customRun->period_end->toDateString());
    }

    public function test_working_days_anchor_cutoff_chains_without_gaps_and_skips_weekends_and_holidays(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $setting = CompanySetting::query()->create([
            'user_id' => $user->id,
            'name' => 'Test Corp',
            'active_working_days' => 22,
            'payroll_cutoff_day' => 'working_days',
            'attendance_revision_cutoff_day' => 'working_days',
            'payroll_cutoff_anchor_date' => '2026-11-27',
            'payroll_cutoff_working_days' => 22,
            'payroll_cutoff_workweek' => '5_days',
            'payroll_cutoff_skip_holidays' => true,
        ]);

        \App\Models\PublicHoliday::query()->create([
            'user_id' => $user->id,
            'date' => '2026-12-25',
            'name' => 'Hari Raya Natal',
            'holiday_type' => 'national',
            'is_national_holiday' => true,
        ]);
        \App\Models\PublicHoliday::query()->create([
            'user_id' => $user->id,
            'date' => '2027-01-01',
            'name' => 'Tahun Baru',
            'holiday_type' => 'national',
            'is_national_holiday' => true,
        ]);

        $service = app(\App\Services\PayrollGenerationService::class);

        // Anchor month (2026-11): 22 working days ending 2026-11-27 -> starts 2026-10-29
        [$novStart, $novEnd] = $service->calculatePeriodDates('2026-11', $setting);
        $this->assertSame('2026-10-29', $novStart->toDateString());
        $this->assertSame('2026-11-27', $novEnd->toDateString());

        // Previous month (2026-10): ends 2026-10-28, 22 working days backwards -> 2026-09-29
        [$octStart, $octEnd] = $service->calculatePeriodDates('2026-10', $setting);
        $this->assertSame('2026-09-29', $octStart->toDateString());
        $this->assertSame('2026-10-28', $octEnd->toDateString());

        // Next month (2026-12): starts 2026-11-28, skips weekends + Dec 25 -> 22 working days ends 2026-12-30
        [$decStart, $decEnd] = $service->calculatePeriodDates('2026-12', $setting);
        $this->assertSame('2026-11-28', $decStart->toDateString());
        $this->assertSame('2026-12-30', $decEnd->toDateString());

        // Jan 2027: starts 2026-12-31, skips Jan 1 + weekends -> 22 working days ends 2027-02-01
        [$janStart, $janEnd] = $service->calculatePeriodDates('2027-01', $setting);
        $this->assertSame('2026-12-31', $janStart->toDateString());
        $this->assertSame('2027-02-01', $janEnd->toDateString());

        Employee::factory()->create([
            'user_id' => $user->id,
            'base_salary' => 5_000_000,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        $this->actingAs($user)
            ->post(route('hris.payrolls.generate'), ['period' => '2026-12'])
            ->assertRedirect();

        $run = PayrollRun::query()->where('user_id', $user->id)->where('period', '2026-12')->firstOrFail();
        $this->assertSame('2026-11-28', $run->period_start->toDateString());
        $this->assertSame('2026-12-30', $run->period_end->toDateString());
    }
}
