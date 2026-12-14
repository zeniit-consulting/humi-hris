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
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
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

    public function test_daily_allowance_calculates_by_valid_attendance_days_and_surfaces_alpha_status(): void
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

        // Seed 18 valid present attendances on March 2026 weekdays (excluding absent 04, unpaid 11-12, annual leave 18)
        for ($d = Carbon::parse('2026-03-01'); $d->lte(Carbon::parse('2026-03-31')); $d = $d->addDay()) {
            if (! $d->isWeekday()) {
                continue;
            }
            $dateStr = $d->toDateString();
            if (in_array($dateStr, ['2026-03-04', '2026-03-11', '2026-03-12', '2026-03-18'], true)) {
                continue;
            }
            EmployeeAttendance::query()->create([
                'user_id' => $owner->id,
                'employee_id' => $employee->id,
                'attendance_date' => $dateStr,
                'status' => 'present',
                'check_in_at' => $dateStr.' 08:00:00',
                'check_out_at' => $dateStr.' 17:00:00',
            ]);
        }

        // 1 absent day (Alpha) on weekday 2026-03-04 (Wednesday)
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

        // 1 approved annual leave weekday (2026-03-18) -> not Alpha, but no physical valid attendance
        LeaveRequest::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'leave_type' => 'annual',
            'start_date' => '2026-03-18',
            'end_date' => '2026-03-18',
            'days_count' => 1,
            'status' => 'approved',
        ]);

        // 18 valid attendance days => 18 * 25,000 = 450,000
        $this->actingAs($owner)
            ->post(route('hris.payrolls.generate'), ['period' => '2026-03'])
            ->assertRedirect();

        $run = PayrollRun::query()->where('user_id', $owner->id)->where('period', '2026-03')->latest('id')->firstOrFail();
        $item = $run->items()->where('employee_id', $employee->id)->firstOrFail();

        $this->assertEquals(950_000.0, (float) $item->allowance_breakdown['Tunjangan Tetap']);
        $this->assertEquals(450_000.0, (float) $item->allowance_breakdown['Uang Makan']);
        $this->assertEquals(1_400_000.0, (float) $item->allowances_total);

        // Allowance absences are already reflected in earnings; unpaid salary is 4,400,000 / 22 * 2.
        $this->assertEquals(400_000.0, (float) $item->unpaid_leave_deduction);
        $this->assertSame(3, $item->calculation_basis['monthly_allowance_absence_days']);
        $this->assertEquals(['Uang Makan' => 450_000.0], $item->calculation_basis['daily_allowances']);
        $this->assertSame(18, $item->calculation_basis['valid_attendance_days']);
        $this->assertSame(1, $item->calculation_basis['alpha_days']);
        $this->assertTrue($item->calculation_basis['has_alpha']);
        $this->assertSame(['2026-03-04'], $item->calculation_basis['alpha_dates']);
        $this->assertEquals([
            'Uang Makan' => [
                'name' => 'Uang Makan',
                'daily_amount' => 25_000.0,
                'valid_days' => 18,
                'total' => 450_000.0,
            ],
        ], $item->calculation_basis['daily_allowance_details']);

        $this->actingAs($owner)
            ->get(route('hris.payrolls.index', ['period' => '2026-03', 'run_id' => $run->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('hris/payrolls/index')
                ->where('items.0.valid_attendance_days', 18)
                ->where('items.0.alpha_days', 1)
                ->where('items.0.has_alpha', true)
                ->where('items.0.daily_allowance_details.Uang Makan.valid_days', 18)
                ->where('items.0.daily_allowance_details.Uang Makan.total', 450000)
            );
        // Editing payroll must preserve the absence reduction, including round trips through zero days.
        foreach ([11 => 400000.0, 0 => 0.0, 22 => 950000.0] as $payableDays => $expectedAllowance) {
            $this->actingAs($owner)->put(route('hris.payrolls.items.update', [$run, $item]), [
                'proration_payable_days' => $payableDays,
            ])->assertRedirect()->assertSessionHasNoErrors();
            $item->refresh();
            $this->assertEquals($expectedAllowance, (float) $item->allowance_breakdown['Tunjangan Tetap']);
            $this->assertEquals(400000.0, (float) $item->unpaid_leave_deduction);
        }
    }

    public function test_whitelisted_employee_counts_scheduled_working_days_as_valid_attendance_without_alpha(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);

        CompanySetting::query()->create([
            'user_id' => $owner->id,
            'name' => 'PT Whitelist Harian',
            'working_days_type' => '5_days',
            'active_working_days' => 22,
            'unrecorded_cutoff_penalty_enabled' => true,
        ]);

        $whitelisted = Employee::factory()->create([
            'user_id' => $owner->id,
            'hire_date' => '2026-01-01',
            'base_salary' => 5_000_000,
            'pph21_method' => 'none',
            'pph21_enabled' => false,
            'bpjs_kesehatan_enabled' => false,
            'bpjs_ketenagakerjaan_enabled' => false,
            'is_active' => true,
            'is_whitelisted' => true,
            'employment_status' => 'active',
            'employment_type' => 'PKWTT',
        ]);

        EmployeeAllowance::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $whitelisted->id,
            'name' => 'Uang Transport Harian',
            'amount' => 30_000,
            'calculation_type' => 'daily',
            'is_active' => true,
        ]);

        // March 2026 has 22 weekdays, whitelisted employee gets 22 valid days automatically
        $this->actingAs($owner)
            ->post(route('hris.payrolls.generate'), ['period' => '2026-03'])
            ->assertRedirect();

        $run = PayrollRun::query()->where('user_id', $owner->id)->where('period', '2026-03')->latest('id')->firstOrFail();
        $item = $run->items()->where('employee_id', $whitelisted->id)->firstOrFail();

        $this->assertSame(22, $item->calculation_basis['valid_attendance_days']);
        $this->assertSame(0, $item->calculation_basis['alpha_days']);
        $this->assertFalse($item->calculation_basis['has_alpha']);
        $this->assertEquals(660_000.0, (float) $item->allowance_breakdown['Uang Transport Harian']);
    }

    public function test_editing_proration_days_prorates_monthly_allowances_and_multiplies_daily_rates_by_days(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);

        CompanySetting::query()->create([
            'user_id' => $owner->id,
            'name' => 'PT Prorata Harian',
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
            'name' => 'Tunjangan Jabatan',
            'amount' => 1_000_000,
            'calculation_type' => 'monthly',
            'is_active' => true,
        ]);

        EmployeeAllowance::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'name' => 'Uang Kehadiran',
            'amount' => 30_000,
            'calculation_type' => 'daily',
            'is_active' => true,
        ]);

        // Seed 20 valid present attendances in March 2026 => daily = 20 * 30,000 = 600,000
        $seeded = 0;
        for ($d = Carbon::parse('2026-03-01'); $d->lte(Carbon::parse('2026-03-31')) && $seeded < 20; $d = $d->addDay()) {
            if (! $d->isWeekday()) {
                continue;
            }
            $dateStr = $d->toDateString();
            EmployeeAttendance::query()->create([
                'user_id' => $owner->id,
                'employee_id' => $employee->id,
                'attendance_date' => $dateStr,
                'status' => 'present',
                'check_in_at' => $dateStr.' 08:00:00',
                'check_out_at' => $dateStr.' 17:00:00',
            ]);
            $seeded++;
        }

        $this->actingAs($owner)
            ->post(route('hris.payrolls.generate'), ['period' => '2026-03'])
            ->assertRedirect();

        $run = PayrollRun::query()->where('user_id', $owner->id)->where('period', '2026-03')->latest('id')->firstOrFail();
        $item = $run->items()->where('employee_id', $employee->id)->firstOrFail();

        $this->assertEquals(1_000_000.0, (float) $item->allowance_breakdown['Tunjangan Jabatan']);
        $this->assertEquals(600_000.0, (float) $item->allowance_breakdown['Uang Kehadiran']);
        $this->assertSame(22, $item->calculation_basis['generated_payable_days']);

        // Edit payable days to 11/22 (50% prorate)
        $this->actingAs($owner)
            ->put(route('hris.payrolls.items.update', [$run, $item]), [
                'proration_payable_days' => 11,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $item->refresh();
        $this->assertSame(11, $item->proration_payable_days);
        $this->assertTrue($item->is_prorated);
        $this->assertEquals(2_200_000.0, (float) $item->base_salary);
        $this->assertEquals(500_000.0, (float) $item->allowance_breakdown['Tunjangan Jabatan']);
        $this->assertEquals(330_000.0, (float) $item->allowance_breakdown['Uang Kehadiran']);
        $this->assertEquals(830_000.0, (float) $item->allowances_total);
        $this->assertFalse((bool) $item->calculation_basis['effective_daily_allowance_details']['Uang Kehadiran']['is_prorated']);
        $this->assertEquals(330_000.0, $item->calculation_basis['effective_daily_allowance_details']['Uang Kehadiran']['total']);

        // Inertia exposes daily rate times the edited payable days.
        $this->actingAs($owner)
            ->get(route('hris.payrolls.index', ['period' => '2026-03', 'run_id' => $run->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('items.0.daily_allowance_details.Uang Kehadiran.total', 330000)
                ->where('items.0.daily_allowance_details.Uang Kehadiran.is_prorated', false)
                ->where('items.0.calculation_basis.generated_payable_days', 22)
            );

        // Editing monthly fixed allowances must preserve daily rate times edited days.
        $this->actingAs($owner)
            ->put(route('hris.payrolls.items.update', [$run, $item]), [
                'proration_payable_days' => 11,
                'fixed_allowances' => [
                    ['name' => 'Tunjangan Jabatan', 'amount' => '1200000'],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $item->refresh();
        $this->assertEquals(600_000.0, (float) $item->allowance_breakdown['Tunjangan Jabatan']);
        $this->assertEquals(330_000.0, (float) $item->allowance_breakdown['Uang Kehadiran']);
        $this->assertEquals(930_000.0, (float) $item->allowances_total);

        // Restoring the numerator pays 22 days at the daily rate.
        $this->actingAs($owner)
            ->put(route('hris.payrolls.items.update', [$run, $item]), [
                'proration_payable_days' => 22,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $item->refresh();
        $this->assertEquals(1_200_000.0, (float) $item->allowance_breakdown['Tunjangan Jabatan']);
        $this->assertEquals(660_000.0, (float) $item->allowance_breakdown['Uang Kehadiran']);
        app(\App\Services\PayrollGenerationService::class)->recalculateRun($run);
        $this->assertEquals(660_000.0, (float) $item->fresh()->allowance_breakdown['Uang Kehadiran']);
    }
}
