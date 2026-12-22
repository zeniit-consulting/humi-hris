<?php

namespace App\Services;

use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Support\PayrollTax;
use Illuminate\Support\Collection;

class TaxAndBpjsReportService
{
    public function __construct(
        private readonly Pph21TerCalculatorService $terCalculator,
    ) {}

    /**
     * @return list<int>
     */
    public function availableYears(int $ownerId): array
    {
        $years = PayrollRun::forAccount($ownerId)
            ->released()
            ->pluck('period')
            ->map(fn (string $period): int => (int) substr($period, 0, 4))
            ->filter(fn (int $year): bool => $year >= 2000)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        $currentYear = (int) now()->year;
        if (! in_array($currentYear, $years, true)) {
            array_unshift($years, $currentYear);
        }

        return $years;
    }

    /**
     * @return list<string>
     */
    public function availablePeriods(int $ownerId): array
    {
        $periods = PayrollRun::forAccount($ownerId)
            ->released()
            ->pluck('period')
            ->filter(fn (string $period): bool => (bool) preg_match('/^\d{4}-\d{2}$/', $period))
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        $currentPeriod = now()->format('Y-m');
        if (! in_array($currentPeriod, $periods, true)) {
            array_unshift($periods, $currentPeriod);
        }

        return $periods;
    }

    /**
     * Compute annual 1721-A1 summary rows from released payroll runs in the given year.
     *
     * @return array{rows: list<array<string, mixed>>, warnings: list<array<string, mixed>>}
     */
    public function annualTaxSummary(int $ownerId, int $year): array
    {
        $start = "{$year}-01";
        $end = "{$year}-12";

        $items = PayrollItem::forAccount($ownerId)
            ->whereHas('payrollRun', fn ($query) => $query
                ->forAccount($ownerId)
                ->released()
                ->whereBetween('period', [$start, $end]))
            ->with([
                'payrollRun:id,period,code,type,status',
                'employee:id,employee_code,first_name,last_name,ktp_number,npwp_number,ptkp_category,address,gender,position_id,employment_type,hire_date,offboarded_at,employment_status',
                'employee.position:id,name',
            ])
            ->orderBy('id')
            ->get();

        $grouped = $items->groupBy('employee_id');
        $rows = [];
        $warnings = [];

        foreach ($grouped as $employeeItems) {
            $row = $this->buildAnnualRowForEmployee($employeeItems, $year);
            $employee = $employeeItems->first()?->employee;
            $row['is_offboarded'] = $employee?->employment_status === 'resigned'
                || ($employee?->offboarded_at !== null && $employee->offboarded_at->lte(today()));
            $rows[] = $row;

            if (! empty($row['missing_fields'])) {
                $warnings[] = [
                    'employee_id' => $row['employee_id'],
                    'employee_code' => $row['employee_code'],
                    'full_name' => $row['full_name'],
                    'scope' => '1721-A1',
                    'missing_fields' => $row['missing_fields'],
                ];
            }
        }

        usort($rows, fn (array $a, array $b): int => ((int) $a['is_offboarded'] <=> (int) $b['is_offboarded'])
            ?: strcmp((string) $a['full_name'], (string) $b['full_name'])
            ?: strcmp((string) $a['employee_code'], (string) $b['employee_code']));

        return [
            'rows' => $rows,
            'warnings' => $warnings,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function certificateData(int $ownerId, Employee $employee, int $year): ?array
    {
        $start = "{$year}-01";
        $end = "{$year}-12";

        $items = PayrollItem::forAccount($ownerId)
            ->where('employee_id', $employee->id)
            ->whereHas('payrollRun', fn ($query) => $query
                ->forAccount($ownerId)
                ->released()
                ->whereBetween('period', [$start, $end]))
            ->with([
                'payrollRun:id,period,code,type,status',
                'employee:id,employee_code,first_name,last_name,ktp_number,npwp_number,ptkp_category,address,gender,position_id,employment_type,hire_date,offboarded_at',
                'employee.position:id,name',
            ])
            ->orderBy('id')
            ->get();

        if ($items->isEmpty()) {
            return null;
        }

        $setting = CompanySetting::forAccount($ownerId)->first();
        $row = $this->buildAnnualRowForEmployee($items, $year);

        return [
            'year' => $year,
            'certificate_number' => sprintf('1.1-12.%02d-%07d', $year % 100, $employee->id),
            'company' => [
                'name' => $setting?->name ?: config('app.name', 'Perusahaan'),
                'details' => $setting?->details ?: '-',
                'signer_name' => $setting?->document_signer_name ?: 'HR / Finance Manager',
                'signer_position' => $setting?->document_signer_position ?: 'Pemotong Pajak',
            ],
            'issued_date' => now()->locale('id')->translatedFormat('d F Y'),
            'data' => $row,
        ];
    }

    /**
     * Rows formatted for DJP e-Bupot PPh 21 / Coretax import.
     *
     * @return array{rows: list<array<string, mixed>>, warnings: list<array<string, mixed>>}
     */
    public function monthlyEbupotRows(int $ownerId, string $period): array
    {
        $items = PayrollItem::forAccount($ownerId)
            ->whereHas('payrollRun', fn ($query) => $query
                ->forAccount($ownerId)
                ->released()
                ->where('period', $period))
            ->with([
                'payrollRun:id,period,code,type,status',
                'employee:id,employee_code,first_name,last_name,ktp_number,npwp_number,ptkp_category,employment_type',
            ])
            ->orderBy('id')
            ->get();

        $masa = (int) substr($period, 5, 2);
        $tahun = (int) substr($period, 0, 4);

        $rows = [];
        $warnings = [];

        foreach ($items as $item) {
            $employee = $item->employee;
            $gross = $this->itemGrossIncome($item);
            $pph = round((float) $item->pph21_deduction + (float) $item->pph21_company_borne, 2);
            $ptkp = strtoupper(trim((string) (($item->calculation_basis['ptkp_category'] ?? $employee?->ptkp_category) ?: '')));
            $npwp = trim((string) ($employee?->npwp_number ?? ''));
            $nik = trim((string) ($employee?->ktp_number ?? ''));
            $taxObjectCode = $employee?->employment_type === 'DW' ? '21-100-03' : '21-100-01';

            $missing = [];
            if ($npwp === '' && $nik === '') {
                $missing[] = 'NPWP/NIK';
            }
            if ($ptkp === '') {
                $missing[] = 'PTKP';
            }

            $rows[] = [
                'id' => $item->id,
                'employee_id' => $item->employee_id,
                'employee_code' => $employee?->employee_code ?? '-',
                'full_name' => $employee?->full_name ?? '-',
                'tax_period_month' => $masa,
                'tax_period_year' => $tahun,
                'npwp' => $npwp,
                'nik' => $nik,
                'id_tku' => $npwp !== '' ? $npwp : $nik,
                'ptkp_category' => $ptkp !== '' ? $ptkp : 'TK/0',
                'tax_object_code' => $taxObjectCode,
                'gross_income' => $gross,
                'tax_rate_percent' => (float) ($item->pph21_rate ?? 0),
                'pph21_amount' => $pph,
                'run_code' => $item->payrollRun?->code ?? '-',
                'run_type' => $item->payrollRun?->type ?? 'regular',
                'missing_fields' => $missing,
            ];

            if (! empty($missing)) {
                $warnings[] = [
                    'employee_id' => $item->employee_id,
                    'employee_code' => $employee?->employee_code ?? '-',
                    'full_name' => $employee?->full_name ?? '-',
                    'scope' => 'e-Bupot',
                    'missing_fields' => $missing,
                ];
            }
        }

        return [
            'rows' => $rows,
            'warnings' => $warnings,
        ];
    }

    /**
     * Rows formatted for BPJS Kesehatan e-Dabu.
     *
     * @return list<array<string, mixed>>
     */
    public function monthlyBpjsKesehatanRows(int $ownerId, string $period): array
    {
        $items = PayrollItem::forAccount($ownerId)
            ->whereHas('payrollRun', fn ($query) => $query
                ->forAccount($ownerId)
                ->released()
                ->where('period', $period)
                ->where('type', '!=', 'thr'))
            ->with([
                'employee:id,employee_code,first_name,last_name,ktp_number,birth_date,bpjs_kesehatan_number,bpjs_kesehatan_class,bpjs_kesehatan_reported_wage,employment_status',
            ])
            ->orderBy('id')
            ->get();

        return $items
            ->filter(fn (PayrollItem $item): bool => (float) $item->bpjs_kesehatan_company > 0 || (float) $item->bpjs_kesehatan_employee > 0 || filled($item->employee?->bpjs_kesehatan_number))
            ->map(function (PayrollItem $item): array {
                $emp = $item->employee;
                $company = round((float) $item->bpjs_kesehatan_company, 2);
                $employeeAmount = round((float) $item->bpjs_kesehatan_employee, 2);

                return [
                    'id' => $item->id,
                    'employee_code' => $emp?->employee_code ?? '-',
                    'bpjs_number' => $emp?->bpjs_kesehatan_number ?: '',
                    'nik' => $emp?->ktp_number ?: '',
                    'full_name' => $emp?->full_name ?? '-',
                    'birth_date' => $emp?->birth_date?->toDateString() ?? '',
                    'family_relation' => 'PESERTA',
                    'class' => $item->bpjs_kesehatan_class ?: ($emp?->bpjs_kesehatan_class ?: '-'),
                    'reported_wage' => round((float) ($item->bpjs_kesehatan_reported_wage ?: ($emp?->bpjs_kesehatan_reported_wage ?: $item->base_salary)), 2),
                    'company_amount' => $company,
                    'employee_amount' => $employeeAmount,
                    'total_amount' => round($company + $employeeAmount, 2),
                    'status' => $emp?->employment_status === 'resigned' ? 'NONAKTIF' : 'AKTIF',
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Rows formatted for BPJS Ketenagakerjaan SIPP.
     *
     * @return list<array<string, mixed>>
     */
    public function monthlyBpjsTkRows(int $ownerId, string $period): array
    {
        $items = PayrollItem::forAccount($ownerId)
            ->whereHas('payrollRun', fn ($query) => $query
                ->forAccount($ownerId)
                ->released()
                ->where('period', $period)
                ->where('type', '!=', 'thr'))
            ->with([
                'employee:id,employee_code,first_name,last_name,ktp_number,birth_date,bpjs_ketenagakerjaan_number,employment_status',
            ])
            ->orderBy('id')
            ->get();

        return $items
            ->filter(function (PayrollItem $item): bool {
                $tkTotal = (float) $item->bpjs_jkk_company
                    + (float) $item->bpjs_jkm_company
                    + (float) $item->bpjs_jht_company
                    + (float) $item->bpjs_jht_employee
                    + (float) $item->bpjs_jp_company
                    + (float) $item->bpjs_jp_employee;

                return $tkTotal > 0 || filled($item->employee?->bpjs_ketenagakerjaan_number);
            })
            ->map(function (PayrollItem $item): array {
                $emp = $item->employee;
                $jkk = round((float) $item->bpjs_jkk_company, 2);
                $jkm = round((float) $item->bpjs_jkm_company, 2);
                $jhtCompany = round((float) $item->bpjs_jht_company, 2);
                $jhtEmployee = round((float) $item->bpjs_jht_employee, 2);
                $jpCompany = round((float) $item->bpjs_jp_company, 2);
                $jpEmployee = round((float) $item->bpjs_jp_employee, 2);

                $basis = is_array($item->calculation_basis) ? $item->calculation_basis : [];
                $fixedAllowances = is_array($basis['fixed_allowances'] ?? null)
                    ? array_sum(array_map(
                        fn ($val): float => is_array($val) ? (float) ($val['amount'] ?? 0) : (float) $val,
                        $basis['fixed_allowances'],
                    ))
                    : null;
                $reportedWage = (isset($basis['base_salary']) && $fixedAllowances !== null)
                    ? round((float) $basis['base_salary'] + (float) $fixedAllowances, 2)
                    : round((float) $item->base_salary, 2);

                return [
                    'id' => $item->id,
                    'employee_code' => $emp?->employee_code ?? '-',
                    'kpj_number' => $emp?->bpjs_ketenagakerjaan_number ?: '',
                    'nik' => $emp?->ktp_number ?: '',
                    'full_name' => $emp?->full_name ?? '-',
                    'birth_date' => $emp?->birth_date?->toDateString() ?? '',
                    'reported_wage' => $reportedWage,
                    'jkk_company' => $jkk,
                    'jkm_company' => $jkm,
                    'jht_company' => $jhtCompany,
                    'jht_employee' => $jhtEmployee,
                    'jp_company' => $jpCompany,
                    'jp_employee' => $jpEmployee,
                    'total_amount' => round($jkk + $jkm + $jhtCompany + $jhtEmployee + $jpCompany + $jpEmployee, 2),
                    'status' => $emp?->employment_status === 'resigned' ? 'NONAKTIF' : 'AKTIF',
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, PayrollItem>  $employeeItems
     * @return array<string, mixed>
     */
    private function buildAnnualRowForEmployee(Collection $employeeItems, int $year): array
    {
        $firstItem = $employeeItems->first();
        $employee = $firstItem?->employee;
        $periods = $employeeItems
            ->map(fn (PayrollItem $item): string => (string) ($item->payrollRun?->period ?? ''))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $monthsCount = max(1, min(12, $periods->count()));
        $startMonth = $periods->isNotEmpty() ? (int) substr((string) $periods->first(), 5, 2) : 1;
        $endMonth = $periods->isNotEmpty() ? (int) substr((string) $periods->last(), 5, 2) : 12;

        $baseAndAllowance = round((float) $employeeItems->sum(fn (PayrollItem $i): float => $i->payrollRun?->type === 'thr'
            ? 0.0
            : max(0.0, (float) $i->base_salary + (float) $i->allowances_total - (float) $i->unpaid_leave_deduction)), 2);
        $taxAllowance = round((float) $employeeItems->sum('pph21_allowance'), 2);
        $overtime = round((float) $employeeItems->sum('overtime_pay'), 2);
        $thr = round((float) $employeeItems->sum(fn (PayrollItem $i): float => $i->payrollRun?->type === 'thr' ? (float) $i->thr_amount : 0.0), 2);
        $insuranceCompany = round((float) $employeeItems->sum(function (PayrollItem $i): float {
            $borneEmployee = ($i->salary_type ?? 'gross') === 'net'
                ? (float) $i->bpjs_kesehatan_employee + (float) $i->bpjs_jht_employee + (float) $i->bpjs_jp_employee
                : 0.0;

            return (float) $i->bpjs_jkk_company + (float) $i->bpjs_jkm_company + (float) $i->bpjs_kesehatan_company + $borneEmployee;
        }), 2);

        $grossTotal = round($baseAndAllowance + $taxAllowance + $overtime + $thr + $insuranceCompany, 2);
        $jobExpense = round(min($grossTotal * 0.05, 500_000 * $monthsCount), 2);
        $pensionContributions = round((float) $employeeItems->sum(fn (PayrollItem $i): float => (float) $i->bpjs_jht_employee + (float) $i->bpjs_jp_employee), 2);
        $netAnnual = round(max(0.0, $grossTotal - $jobExpense - $pensionContributions), 2);

        $ptkpCategory = strtoupper(trim((string) ($employee?->ptkp_category ?? '')));
        $effectivePtkpCategory = $ptkpCategory !== '' ? $ptkpCategory : 'TK/0';
        $ptkpAmount = PayrollTax::getPtkp($effectivePtkpCategory);
        $pkp = floor(max(0.0, $netAnnual - $ptkpAmount) / 1000) * 1000;
        $annualTax = $this->terCalculator->calculatePasal17($pkp);
        $withheldTax = round((float) $employeeItems->sum(fn (PayrollItem $i): float => (float) $i->pph21_deduction + (float) $i->pph21_company_borne), 2);
        $difference = round($annualTax - $withheldTax, 2);

        $missing = [];
        if (blank($employee?->npwp_number) && blank($employee?->ktp_number)) {
            $missing[] = 'NPWP/NIK';
        }
        if ($ptkpCategory === '') {
            $missing[] = 'PTKP';
        }

        return [
            'employee_id' => $employee?->id,
            'employee_code' => $employee?->employee_code ?? '-',
            'full_name' => $employee?->full_name ?? '-',
            'position' => $employee?->position?->name ?? '-',
            'gender' => $employee?->gender ?? '-',
            'address' => $employee?->address ?? '-',
            'npwp' => $employee?->npwp_number ?: '',
            'nik' => $employee?->ktp_number ?: '',
            'ptkp_category' => $effectivePtkpCategory,
            'year' => $year,
            'start_month' => $startMonth,
            'end_month' => $endMonth,
            'months_count' => $monthsCount,
            'base_and_allowance' => $baseAndAllowance,
            'tax_allowance' => $taxAllowance,
            'overtime_pay' => $overtime,
            'thr_amount' => $thr,
            'insurance_company' => $insuranceCompany,
            'gross_total' => $grossTotal,
            'job_expense' => $jobExpense,
            'pension_contributions' => $pensionContributions,
            'net_income' => $netAnnual,
            'ptkp_amount' => $ptkpAmount,
            'pkp' => $pkp,
            'annual_tax' => $annualTax,
            'withheld_tax' => $withheldTax,
            'difference' => $difference,
            'missing_fields' => $missing,
        ];
    }

    private function itemGrossIncome(PayrollItem $item): float
    {
        $cash = $item->payrollRun?->type === 'thr'
            ? (float) $item->thr_amount
            : (float) $item->base_salary + (float) $item->allowances_total + (float) $item->overtime_pay - (float) $item->unpaid_leave_deduction;

        $employeeBorne = ($item->salary_type ?? 'gross') === 'net'
            ? (float) $item->bpjs_kesehatan_employee + (float) $item->bpjs_jht_employee + (float) $item->bpjs_jp_employee
            : 0.0;

        return max(0.0, round(
            $cash
            + (float) $item->pph21_allowance
            + (float) $item->bpjs_jkk_company
            + (float) $item->bpjs_jkm_company
            + (float) $item->bpjs_kesehatan_company
            + $employeeBorne,
            2,
        ));
    }
}
