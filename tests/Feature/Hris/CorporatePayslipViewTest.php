<?php

namespace Tests\Feature\Hris;

use App\Models\PayrollItem;
use App\Models\PayrollRun;
use Barryvdh\DomPDF\Facade\Pdf;
use Tests\TestCase;

class CorporatePayslipViewTest extends TestCase
{
    private function data(array $attributes = []): array
    {
        $slip = new PayrollItem(array_merge([
            'base_salary' => 2860000, 'allowances_total' => 1100000,
            'allowance_breakdown' => ['Tunjangan Konsumsi' => 550000],
            'variable_allowance_breakdown' => ['Tunjangan Transportation' => 550000],
            'calculation_basis' => ['daily_allowance_details' => [
                'Tunjangan Konsumsi' => ['valid_days' => 22, 'daily_amount' => 25000],
            ]],
            'overtime_pay' => 286000, 'overtime_hours' => 11, 'proration_payable_days' => 22,
            'manual_deduction_breakdown' => ['Tabungan Perusahaan' => 100000],
            'kasbon_deduction' => 1000000, 'deductions_total' => 1100000, 'net_salary' => 3146000,
            'bpjs_jht_company' => 111320, 'bpjs_jkk_company' => 10000,
        ], $attributes));
        $slip->setRelation('employee', null);

        return ['slip' => $slip, 'run' => new PayrollRun(['period' => '2026-10']), 'companyName' => 'Perusahaan Contoh'];
    }

    public function test_corporate_renders_saved_breakdowns_and_totals_and_generates_pdf(): void
    {
        $data = $this->data();
        $html = view('hris.payrolls.payslip-corporate', $data)->render();
        foreach (['Tunjangan Konsumsi', 'Tunjangan Transportation', '22 hari x 25.000', '4,246,000', 'Tabungan Perusahaan', '1,100,000', '3,146,000.00', 'BPJS TK JKK', '121,320'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $pdf = Pdf::loadView('hris.payrolls.payslip-corporate', $data)->setPaper('a4')->output();
        $this->assertStringStartsWith('%PDF-', $pdf);
    }

    public function test_daily_allowance_uses_paid_days_and_daily_rate_after_adjustment(): void
    {
        $html = view('hris.payrolls.payslip-corporate', $this->data([
            'allowance_breakdown' => ['Tunjangan Harian' => 572000],
            'calculation_basis' => [
                'daily_allowance_details' => [
                    'Tunjangan Harian' => ['valid_days' => 20, 'daily_amount' => 26000],
                ],
                'effective_daily_allowance_details' => [
                    'Tunjangan Harian' => ['valid_days' => 20, 'paid_days' => 22, 'daily_amount' => 26000],
                ],
            ],
        ]))->render();
        $this->assertStringContainsString('22 hari x 26.000', $html);
        $this->assertStringContainsString('>572.000</td>', $html);
        $this->assertStringNotContainsString('20 hari x 26.000', $html);
    }

    public function test_gross_up_tax_is_a_benefit_and_attendance_penalty_is_not_duplicated(): void
    {
        $html = view('hris.payrolls.payslip-corporate', $this->data([
            'pph21_method' => 'gross_up', 'pph21_deduction' => 30000, 'pph21_allowance' => 30000,
            'bpjs_total_employee' => 50000, 'denda_deduction' => 20000,
            'denda_breakdown' => [['description' => 'Rincian denda', 'amount' => 20000]],
            'deductions_total' => 1200000,
        ]))->render();
        $this->assertStringContainsString('1,170,000', $html);
        $this->assertStringContainsString('151,320', $html);
        $this->assertStringContainsString('50,000', $html);
        $this->assertStringNotContainsString('Rincian denda', $html);
        $this->assertSame(1, substr_count($html, '>20,000<'));
    }

    public function test_thr_displays_paid_thr_without_adding_salary_basis(): void
    {
        $html = view('hris.payrolls.payslip-corporate', $this->data([
            'thr_amount' => 1430000, 'net_salary' => 1430000,
        ]))->render();
        $this->assertStringContainsString('1,430,000', $html);
        $this->assertStringNotContainsString('2,860,000', $html);
        $this->assertStringNotContainsString('Tunjangan Konsumsi', $html);
    }
}
