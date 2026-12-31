<?php

namespace App\Services;

use App\Models\PayrollItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class PayrollPph21Service
{
    public function isAutomatic(?string $method): bool
    {
        return in_array($method, ['ter_bulanan', 'ter_bulanan_net', 'ter_bulanan_gross_up'], true);
    }

    public function isFinalPeriod(PayrollItem $item): bool
    {
        $period = $item->payrollRun->period;
        $employee = $item->employee;
        if ($employee?->employment_type === 'DW') {
            return false;
        }

        return substr($period, 5, 2) === '12'
            || ($employee?->offboarded_at && Carbon::parse($employee->offboarded_at)->format('Y-m') === $period);
    }

    public function history(PayrollItem $item): Collection
    {
        $run = $item->payrollRun;
        $start = $this->isFinalPeriod($item) ? substr($run->period, 0, 4).'-01' : $run->period;

        return PayrollItem::query()->where('user_id', $run->user_id)->where('employee_id', $item->employee_id)
            ->where('payroll_run_id', '!=', $run->id)
            ->whereHas('payrollRun', fn ($query) => $query->where('user_id', $run->user_id)
                ->whereBetween('period', [$start, $run->period])->released())
            ->with('payrollRun')->orderBy('id')->get();
    }

    public function historyHash(Collection $history): string
    {
        return hash('sha256', $history->map(fn ($row) => $row->getAttributes())->toJson());
    }

    public function gross(PayrollItem $item): float
    {
        $cash = $item->payrollRun->type === 'thr' ? (float) $item->thr_amount
            : (float) $item->base_salary + (float) $item->allowances_total + (float) $item->overtime_pay
                - (float) $item->unpaid_leave_deduction;

        $employeeBorne = ($item->salary_type ?? 'gross') === 'net'
            ? (float) $item->bpjs_kesehatan_employee + (float) $item->bpjs_jht_employee + (float) $item->bpjs_jp_employee
            : 0.0;

        return max(0, round($cash + (float) $item->bpjs_jkk_company + (float) $item->bpjs_jkm_company
            + (float) $item->bpjs_kesehatan_company + $employeeBorne, 2));
    }

    public function calculate(PayrollItem $item, Collection $history): void
    {
        $calculator = app(Pph21TerCalculatorService::class);
        $method = $item->pph21_method;
        $ptkp = ($item->calculation_basis['ptkp_category'] ?? $item->employee?->ptkp_category) ?: 'TK/0';
        $previousTax = (float) $history->sum(fn ($row) => (float) $row->pph21_deduction + (float) $row->pph21_company_borne);
        $previousBenefit = (float) $history->sum(fn ($row) => (float) $row->pph21_allowance + (float) $row->pph21_company_borne);
        $gross = $this->gross($item) + $history->sum(fn ($row) => $this->gross($row)) + $previousBenefit;
        $missingPeriods = [];
        if ($this->isFinalPeriod($item)) {
            $period = Carbon::createFromFormat('!Y-m', $item->payrollRun->period);
            $start = $period->copy()->startOfYear();
            if ($item->employee?->hire_date && $item->employee->hire_date->greaterThan($start)) {
                $start = $item->employee->hire_date->copy()->startOfMonth();
            }
            $months = max(1, (int) $start->diffInMonths($period) + 1);
            $knownPeriods = $history->filter(fn ($row) => $row->payrollRun->type === 'regular')
                ->map(fn ($row) => $row->payrollRun->period)->all();
            for ($cursor = Carbon::instance($start)->startOfMonth(); $cursor->lessThan($period); $cursor = $cursor->addMonth()) {
                if (! in_array($cursor->format('Y-m'), $knownPeriods, true)) {
                    $missingPeriods[] = $cursor->format('Y-m');
                }
            }
            $pension = fn ($row) => (float) $row->bpjs_jht_employee + (float) $row->bpjs_jp_employee;
            $result = $calculator->calculateFinalPeriod($ptkp, $gross, $pension($item) + $history->sum($pension), $months, $previousTax, $method);
            $mode = 'final_period';
        } else {
            $subsidized = in_array($method, ['ter_bulanan_gross_up', 'ter_bulanan_net'], true);
            // Previous tax benefits are already in gross; solve only the current benefit.
            $base = $subsidized ? max(0, $gross - $previousTax) : $gross;
            $result = $calculator->calculateMonthly($ptkp, $base, $method);
            $difference = round($result['tax_amount'] - $previousTax, 2);
            if ($subsidized && $difference < 0) {
                $plain = $calculator->calculateMonthly($ptkp, $gross);
                $difference = round($plain['tax_amount'] - $previousTax, 2);
            }
            $result['allowance'] = $method === 'ter_bulanan_gross_up' ? max(0, $difference) : 0.0;
            // For Gross-Up and Net, do not auto-refund overwithholding into employee THP.
            $result['deduction'] = $subsidized ? ($method === 'ter_bulanan_net' ? 0.0 : max(0, $difference)) : $difference;
            $result['company_borne'] = $method === 'ter_bulanan_net' ? max(0, $difference) : 0.0;
            $result['overpayment'] = $subsidized && $difference < 0 ? abs($difference) : 0.0;
            $result['tax_amount'] = $difference;
            $result['previous_tax'] = $previousTax;
            $mode = 'monthly_ter';
        }
        foreach (['allowance', 'deduction', 'company_borne'] as $key) {
            $item->{'pph21_'.$key} = $result[$key];
        }
        $item->pph21_rate = $result['tax_rate_percent'];
        $basis = $item->calculation_basis ?? [];
        $overpayment = round((float) ($result['overpayment'] ?? 0), 2);
        if ($overpayment > 0) {
            $basis['tax_overpayment'] = $overpayment;
            $basis['tax_overpayment_method'] = $method;
        } else {
            unset($basis['tax_overpayment'], $basis['tax_overpayment_method']);
        }
        $basis['pph21_calculation'] = $result + ['mode' => $mode, 'ptkp_category' => $ptkp, 'missing_periods' => $missingPeriods,
            'regulation' => 'PP 58/2023; PMK 168/2023; PMK 66/2023'];
        $item->calculation_basis = $basis;
        $item->tax_reviewed = $missingPeriods === [];
    }
}
