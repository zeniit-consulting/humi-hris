<?php

namespace Tests\Feature\Hris;

use App\Models\Employee;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\User;
use App\Services\PayrollAdjustmentService;
use App\Services\PayrollGenerationService;
use App\Services\Pph21TerCalculatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Pph21ReconciliationTest extends TestCase
{
    use RefreshDatabase;

    private function employee(array $attributes = []): Employee
    {
        return Employee::factory()->create($attributes + [
            'user_id' => User::factory()->create()->id, 'hire_date' => '2025-01-01',
            'employment_type' => 'PKWTT', 'employment_status' => 'active', 'is_active' => true,
            'pph21_enabled' => true, 'pph21_method' => 'ter_bulanan', 'ptkp_category' => 'TK/0', 'base_salary' => 10000000,
        ]);
    }

    private function item(Employee $employee, string $period, array $attributes = [], bool $released = false, string $type = 'regular'): PayrollItem
    {
        $run = PayrollRun::factory()->create([
            'user_id' => $employee->user_id, 'period' => $period, 'type' => $type, 'batch_purpose' => 'regular',
            'status' => $released ? 'released' : 'draft', 'is_saved' => $released, 'is_locked' => true,
        ]);

        return $run->items()->create($attributes + [
            'user_id' => $employee->user_id, 'employee_id' => $employee->id, 'base_salary' => 10000000,
            'allowances_total' => 0, 'net_salary' => 10000000, 'deductions_total' => 0,
            'pph21_method' => $employee->pph21_method, 'calculation_basis' => ['ptkp_category' => 'TK/0'],
        ]);
    }

    public function test_december_uses_pasal17_and_employee_pension_contributions(): void
    {
        $employee = $this->employee();
        for ($month = 1; $month <= 11; $month++) {
            $this->item($employee, sprintf('2026-%02d', $month), ['pph21_deduction' => 200000, 'bpjs_jht_employee' => 200000, 'bpjs_jp_employee' => 100000], true);
        }
        $item = $this->item($employee, '2026-12', ['bpjs_jht_employee' => 200000, 'bpjs_jp_employee' => 100000]);
        $service = app(PayrollAdjustmentService::class);
        $service->calculateTax($item);
        $service->itemTotals($item);
        $this->assertEquals(620000, $item->pph21_deduction);
        $this->assertEquals(56400000, $item->calculation_basis['pph21_calculation']['pkp']);
        $this->assertEquals(2820000, $item->calculation_basis['pph21_calculation']['annual_tax']);
        $this->assertEquals(9080000, $item->net_salary);
        $this->assertTrue($item->tax_reviewed);
    }

    public function test_resignation_refunds_overwithholding_without_annualizing_income(): void
    {
        $employee = $this->employee(['offboarded_at' => '2026-06-30']);
        for ($month = 1; $month <= 5; $month++) {
            $this->item($employee, sprintf('2026-%02d', $month), ['pph21_deduction' => 200000], true);
        }
        $item = $this->item($employee, '2026-06');
        $service = app(PayrollAdjustmentService::class);
        $service->calculateTax($item);
        $service->itemTotals($item);
        $this->assertEquals(-850000, $item->pph21_deduction);
        $this->assertEquals(10850000, $item->net_salary);
        $this->assertEquals(6, $item->calculation_basis['pph21_calculation']['employment_months']);
    }

    public function test_generated_thr_aggregates_released_salary_and_is_not_tax_free(): void
    {
        $employee = $this->employee();
        $this->item($employee, '2026-03', ['pph21_deduction' => 200000], true);
        $run = app(PayrollGenerationService::class)->generateThr($employee->user_id, '2026-03-20');
        $item = $run->items()->sole();
        $this->assertEquals(1600000, $item->pph21_deduction);
        $this->assertEquals(8400000, $item->net_salary);
        $this->assertEquals(1600000, $run->total_deductions);
    }

    public function test_salary_after_released_thr_uses_only_remaining_monthly_tax(): void
    {
        $employee = $this->employee();
        $this->item($employee, '2026-03', ['thr_amount' => 10000000, 'pph21_deduction' => 200000], true, 'thr');
        $item = $this->item($employee, '2026-03');
        app(PayrollAdjustmentService::class)->calculateTax($item);
        $this->assertEquals(1600000, $item->pph21_deduction);
    }

    public function test_missing_year_history_requires_review_before_release(): void
    {
        $employee = $this->employee();
        $item = $this->item($employee, '2026-12');
        $service = app(PayrollAdjustmentService::class);
        $service->calculateTax($item);
        $item->save();
        $this->assertFalse($item->tax_reviewed);
        $this->assertCount(11, $item->calculation_basis['pph21_calculation']['missing_periods']);
        \Illuminate\Support\Facades\Log::shouldReceive('warning')->once()->with(
            'Payroll release rejected',
            \Mockery::on(fn (array $context) => $context['reason'] === 'tax_not_reviewed'
                && $context['payroll_run_id'] === $item->payroll_run_id
                && $context['employee_id'] === $employee->id
                && count($context['missing_periods']) === 11),
        );
        $this->expectException(ValidationException::class);
        $service->release($item->payrollRun, $employee->user_id);
    }

    public function test_yearly_tax_history_change_invalidates_release_even_after_review(): void
    {
        $employee = $this->employee();
        $old = $this->item($employee, '2026-01', ['pph21_deduction' => 200000], true);
        $item = $this->item($employee, '2026-12');
        $service = app(PayrollAdjustmentService::class);
        $service->calculateTax($item);
        $item->tax_reviewed = true;
        $item->save();
        $old->update(['pph21_deduction' => 210000]);
        $this->expectException(ValidationException::class);
        $service->release($item->payrollRun, $employee->user_id);
    }

    public function test_daily_high_wages_use_pasal17_on_half_gross_and_zero_days_is_zero(): void
    {
        $calculator = app(Pph21TerCalculatorService::class);
        $this->assertEquals(12500, $calculator->calculateDaily(2500000)['tax_amount']);
        $this->assertEquals(75000, $calculator->calculateDaily(3000000)['tax_amount']);
        $this->assertEquals(150000, $calculator->calculateDaily(3000000, 2)['tax_amount']);
        $this->assertEquals(0, $calculator->calculateDaily(600000, 0)['tax_amount']);
    }

    public function test_final_gross_up_balances_tax_and_refund_increases_take_home_pay(): void
    {
        $calculator = app(Pph21TerCalculatorService::class);
        $result = $calculator->calculateFinalPeriod('TK/0', 122200000, 0, 12, 2200000, 'ter_bulanan_gross_up');
        $this->assertEquals($result['annual_tax'] - 2200000, $result['allowance']);
        $this->assertEquals($result['allowance'], $result['deduction']);
        $employee = $this->employee(['pph21_method' => 'ter_bulanan_gross_up']);
        $item = $this->item($employee, '2026-12', ['pph21_deduction' => -350000]);
        app(PayrollAdjustmentService::class)->itemTotals($item);
        $this->assertEquals(10350000, $item->net_salary);
    }

    public function test_gross_up_and_net_overpayment_is_not_auto_refunded_to_employee_thp(): void
    {
        foreach (['ter_bulanan_gross_up', 'ter_bulanan_net'] as $method) {
            $employee = $this->employee(['pph21_method' => $method, 'offboarded_at' => '2026-06-30']);
            for ($month = 1; $month <= 5; $month++) {
                $this->item($employee, sprintf('2026-%02d', $month), [
                    'pph21_allowance' => $method === 'ter_bulanan_gross_up' ? 200000 : 0,
                    'pph21_deduction' => $method === 'ter_bulanan_gross_up' ? 200000 : 0,
                    'pph21_company_borne' => $method === 'ter_bulanan_net' ? 200000 : 0,
                ], true);
            }
            $item = $this->item($employee, '2026-06');
            $service = app(PayrollAdjustmentService::class);
            $service->calculateTax($item);
            $service->itemTotals($item);

            $this->assertEquals(0, $item->pph21_allowance, $method);
            $this->assertEquals(0, $item->pph21_deduction, $method);
            $this->assertEquals(0, $item->pph21_company_borne, $method);
            $this->assertEquals(10000000, $item->net_salary, $method);
            $this->assertGreaterThan(0, $item->calculation_basis['tax_overpayment'] ?? 0, $method);
        }
    }

    public function test_refund_can_be_saved_through_payroll_edit_without_losing_its_sign(): void
    {
        $employee = $this->employee();
        $item = $this->item($employee, '2026-12');
        $item->payrollRun->update(['is_locked' => false]);
        $owner = User::query()->findOrFail($employee->user_id);
        $this->actingAs($owner)->put(route('hris.payrolls.items.update', [$item->payrollRun, $item]), [
            'pph21_deduction' => '-350.000', 'tax_reviewed' => true,
        ])->assertSessionHasNoErrors();
        $this->assertEquals(-350000, $item->fresh()->pph21_deduction);
        $this->assertEquals(10350000, $item->fresh()->net_salary);
    }

    public function test_net_additional_payment_only_adds_remaining_tax_benefit(): void
    {
        $employee = $this->employee(['pph21_method' => 'ter_bulanan_net']);
        $firstTax = app(Pph21TerCalculatorService::class)->calculateMonthly('TK/0', 10000000, 'ter_bulanan_net')['company_borne'];
        $this->item($employee, '2026-03', ['pph21_company_borne' => $firstTax], true);
        $item = $this->item($employee, '2026-03', ['base_salary' => 1000000]);
        app(PayrollAdjustmentService::class)->calculateTax($item);
        $totalTax = app(Pph21TerCalculatorService::class)->calculateMonthly('TK/0', 11000000, 'ter_bulanan_net')['company_borne'];
        $this->assertEqualsWithDelta($totalTax - $firstTax, (float) $item->pph21_company_borne, 0.01);
        $this->assertEquals(0, $item->pph21_deduction);
    }

    public function test_daily_worker_paid_monthly_keeps_ter_in_december_and_savings_remain_deducted(): void
    {
        $employee = $this->employee(['employment_type' => 'DW']);
        $item = $this->item($employee, '2026-12', ['company_saving_deduction' => 100000]);
        $service = app(PayrollAdjustmentService::class);
        $service->calculateTax($item);
        $service->itemTotals($item);
        $this->assertSame('monthly_ter', $item->calculation_basis['pph21_calculation']['mode']);
        $this->assertEquals(200000, $item->pph21_deduction);
        $this->assertEquals(9700000, $item->net_salary);
    }

    public function test_tax_history_excludes_other_accounts_drafts_and_other_years(): void
    {
        $employee = $this->employee();
        $this->item($employee, '2025-12', ['pph21_deduction' => 900000], true);
        $this->item($employee, '2026-02', ['pph21_deduction' => 900000]);
        $other = $this->employee();
        $this->item($other, '2026-02', ['pph21_deduction' => 900000], true);
        $item = $this->item($employee, '2026-02');
        app(PayrollAdjustmentService::class)->calculateTax($item);
        $this->assertEquals(200000, $item->pph21_deduction);
    }
}
