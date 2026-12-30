<?php

namespace App\Services;

use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class PayrollAdjustmentService
{
    public function initializeAdditional(PayrollItem $item): void
    {
        foreach ($item->getCasts() as $field => $cast) {
            if (str_starts_with($cast, 'decimal:')) {
                $item->$field = 0;
            }
        }
        $item->forceFill([
            'is_prorated' => false, 'proration_factor' => 1,
            'proration_payable_days' => null, 'proration_working_days' => null,
            'allowance_breakdown' => [], 'variable_allowance_breakdown' => [],
            'bonus_breakdown' => [], 'denda_breakdown' => [], 'manual_deduction_breakdown' => [],
            'calculation_basis' => ['base_salary' => 0, 'fixed_allowances' => [], 'monthly' => false],
            'tax_reviewed' => false,
        ]);
        $this->calculateTax($item);
    }

    public function update(PayrollItem $item, array $input): void
    {
        DB::transaction(function () use ($item, $input): void {
            $run = PayrollRun::query()->lockForUpdate()->findOrFail($item->payroll_run_id);
            if ($run->isReleased() || $run->is_saved) {
                throw ValidationException::withMessages(['payroll' => 'Payroll yang sudah dirilis tidak bisa diedit.']);
            }
            $item->refresh();
            if (! empty($input['reset_overrides'])) {
                if ($run->is_locked) {
                    throw ValidationException::withMessages(['payroll' => 'Unlock draft sebelum mengembalikan nilai otomatis.']);
                }
                $item->forceFill(['manual_overrides' => null, 'calculation_basis' => null])->save();
                app(PayrollGenerationService::class)->recalculateRun($run);

                return;
            }
            // Inertia submits the full form. Only changed values become overrides.
            $changes = [];
            foreach ($input as $key => $value) {
                if (in_array($key, ['fixed_allowances', 'variable_allowances', 'bonuses', 'manual_deductions'], true)) {
                    $field = ['fixed_allowances' => 'allowance_breakdown', 'variable_allowances' => 'variable_allowance_breakdown', 'bonuses' => 'bonus_breakdown', 'manual_deductions' => 'manual_deduction_breakdown'][$key];
                    $current = $key === 'fixed_allowances' ? ($item->calculation_basis['fixed_allowances'] ?? $item->$field ?? []) : ($item->$field ?? []);
                    if ($this->breakdown($value ?? []) != $current || ($key === 'fixed_allowances' && $this->prorationFlags($value ?? []) != ($item->calculation_basis['fixed_allowance_proration'] ?? []))) {
                        $changes[$key] = $value ?? [];
                    }
                } elseif (is_array($value)) {
                    if ($value != $item->$key) {
                        $changes[$key] = $value;
                    }
                } elseif ($key === 'reset_overrides' || $key === 'tax_reviewed' || (string) $item->$key !== (string) $value && (! is_numeric($value) || (float) $item->$key !== (float) $value)) {
                    $changes[$key] = $value;
                }
            }
            if (isset($changes['base_salary'])) {
                $factor = $item->proration_working_days > 0 && $item->proration_payable_days !== null
                    ? $item->proration_payable_days / $item->proration_working_days : (float) ($item->proration_factor ?? 1);
                if ($factor <= 0) {
                    throw ValidationException::withMessages(['base_salary' => 'Ubah pembilang prorate dari nol sebelum mengedit gaji pokok.']);
                }
                $changes['base_salary_basis'] = round($changes['base_salary'] / $factor, 2);
                unset($changes['base_salary']);
            }
            $overrides = array_replace($item->manual_overrides ?? [], $changes);
            unset($overrides['reset_overrides']);
            if (array_intersect(['fixed_allowances', 'variable_allowances', 'bonuses', 'proration_payable_days', 'allowances_total'], array_keys($changes))) {
                unset($overrides['legacy_allowances_total']);
            }
            $this->apply($item, $overrides);
            $item->manual_overrides = $overrides;
            $item->save();
            $this->refreshTotals($run);
        });
    }

    public function apply(PayrollItem $item, array $input): void
    {
        $basis = $item->calculation_basis;
        if (! $basis) {
            $factor = (float) $item->proration_factor;
            $basis = [
                'base_salary' => $factor > 0 ? round((float) $item->base_salary / $factor, 2) : (float) $item->employee?->base_salary,
                'fixed_allowances' => collect($item->allowance_breakdown ?? [])->map(fn ($v) => $factor > 0 ? round($v / $factor, 2) : 0)->all(),
                'monthly' => $item->employee?->employment_type !== 'DW' && $item->payrollRun->type !== 'thr',
            ];
        }
        if (! isset($basis['generated_payable_days'])) {
            $basis['generated_payable_days'] = (int) ($item->proration_payable_days ?? $item->proration_working_days ?? 0);
        }
        $run = $item->payrollRun;
        if (isset($input['base_salary_basis'])) {
            $basis['base_salary'] = (float) $input['base_salary_basis'];
            $factor = $item->proration_working_days > 0 && $item->proration_payable_days !== null ? $item->proration_payable_days / $item->proration_working_days : (float) ($item->proration_factor ?? 1);
            $item->base_salary = round($basis['base_salary'] * $factor, 2);
        }
        if (isset($input['proration_payable_days']) && (! ($basis['monthly'] ?? false) || $run->batch_purpose === 'additional')) {
            throw ValidationException::withMessages(['proration_payable_days' => 'Prorate hanya berlaku untuk gaji bulanan reguler.']);
        }
        if (isset($input['proration_payable_days'])) {
            $days = (int) $input['proration_payable_days'];
            if ($days !== (int) $item->proration_payable_days) {
                $basis['daily_allowance_manual_days'] = $days;
            }
            $denominator = (int) $item->proration_working_days;
            if ($denominator < 1 || $days < 0 || $days > $denominator) {
                throw ValidationException::withMessages(['proration_payable_days' => 'Pembilang harus antara 0 dan jumlah hari kerja aktif.']);
            }
            $item->proration_payable_days = $days;
            $item->proration_factor = round($days / $denominator, 6);
            $item->is_prorated = $days < $denominator;
            $item->base_salary = round($basis['base_salary'] * $days / $denominator, 2);
        }
        if (array_key_exists('base_salary', $input) && $input['base_salary'] !== null) {
            $item->base_salary = $input['base_salary'];
        }
        $fixedBasis = isset($input['fixed_allowances']) ? $this->breakdown($input['fixed_allowances']) : ($basis['fixed_allowances'] ?? []);
        $basis['fixed_allowances'] = $fixedBasis;
        if (isset($input['fixed_allowances'])) {
            $basis['fixed_allowance_proration'] = $this->prorationFlags($input['fixed_allowances']);
        }
        if (isset($input['fixed_allowances']) || isset($input['proration_payable_days'])) {
            $factor = ($basis['monthly'] ?? false) && $item->proration_working_days > 0
                ? $item->proration_payable_days / $item->proration_working_days : 1;
            $dailyManualDays = $basis['daily_allowance_manual_days'] ?? null;
            $monthlyFactor = $item->proration_working_days > 0
                ? max(0.0, $factor - (($basis['monthly_allowance_absence_days'] ?? 0) / $item->proration_working_days))
                : $factor;
            $proratedFixed = collect($fixedBasis)->map(fn ($v, $name) => round($v * (($basis['fixed_allowance_proration'][$name] ?? true) ? $monthlyFactor : 1), 2))->all();
            foreach (($basis['daily_allowances'] ?? []) as $dailyName => $dailyAmount) {
                if (isset($input['fixed_allowances']) && array_key_exists($dailyName, $fixedBasis)) {
                    continue;
                }
                $detail = $basis['daily_allowance_details'][$dailyName] ?? [];
                $rate = (float) ($detail['daily_amount'] ?? (($basis['valid_attendance_days'] ?? 0) > 0 ? $dailyAmount / $basis['valid_attendance_days'] : 0));
                $paidAmount = $dailyManualDays !== null ? $rate * $dailyManualDays : (float) $dailyAmount;
                $proratedFixed[$dailyName] = round(($proratedFixed[$dailyName] ?? 0) + $paidAmount, 2);
            }
            if (! empty($basis['daily_allowance_details'])) {
                $effectiveDetails = [];
                foreach ($basis['daily_allowance_details'] as $dailyName => $detail) {
                    $baseTotal = (float) ($basis['daily_allowances'][$dailyName] ?? $detail['total'] ?? 0);
                    $effectiveDetails[$dailyName] = [
                        'name' => $detail['name'] ?? $dailyName,
                        'daily_amount' => (float) ($detail['daily_amount'] ?? 0),
                        'valid_days' => (int) ($detail['valid_days'] ?? 0),
                        'prorated_days' => $dailyManualDays ?? (int) ($detail['valid_days'] ?? 0),
                        'paid_days' => $dailyManualDays ?? (int) ($detail['valid_days'] ?? 0),
                        'half_pay_dates' => $detail['half_pay_dates'] ?? [],
                        'half_pay_deduction' => $detail['half_pay_deduction'] ?? 0,
                        'total' => $dailyManualDays !== null ? round((float) ($detail['daily_amount'] ?? 0) * $dailyManualDays, 2) : $baseTotal,
                        'base_total' => $baseTotal,
                        'is_prorated' => false,
                    ];
                }
                $basis['effective_daily_allowance_details'] = $effectiveDetails;
            }
            $item->allowance_breakdown = $proratedFixed;
        }
        $item->calculation_basis = $basis;
        foreach (['variable_allowances' => 'variable_allowance_breakdown', 'bonuses' => 'bonus_breakdown', 'manual_deductions' => 'manual_deduction_breakdown'] as $key => $field) {
            if (array_key_exists($key, $input)) {
                $item->$field = $this->breakdown($input[$key] ?? []);
            }
        }
        // Generated attendance deductions are merged automatically unless explicitly edited/removed in manual_deductions.
        if (array_key_exists('daily_allowance_deductions', $basis)) {
            $hasExplicitManualDeductions = array_key_exists('manual_deductions', $input);
            $deductions = $item->manual_deduction_breakdown ?? [];
            if (! $hasExplicitManualDeductions) {
                foreach (array_keys($basis['daily_allowance_deductions']) as $label) {
                    unset($deductions[$label]);
                }
            }
            foreach (($basis['daily_allowance_details'] ?? []) as $name => $detail) {
                $amount = (float) ($detail['half_pay_deduction'] ?? 0);
                if ($amount <= 0) {
                    continue;
                }
                $label = \App\Support\PayrollLabel::halfPayDeduction($name);
                $allowanceCap = max(0, (float) ($item->allowance_breakdown[$name] ?? 0));
                if ($hasExplicitManualDeductions) {
                    if (! array_key_exists($label, $deductions)) {
                        continue;
                    }
                    $deductions[$label] = min((float) $deductions[$label], $allowanceCap);
                } else {
                    $deductions[$label] = min($amount, $allowanceCap);
                }
            }
            $item->manual_deduction_breakdown = $deductions;
        }
        $item->manual_deduction_total = round(array_sum($item->manual_deduction_breakdown ?? []), 2);
        if (array_intersect(['fixed_allowances', 'proration_payable_days', 'variable_allowances', 'bonuses'], array_keys($input))) {
            $item->allowances_total = round(array_sum($item->allowance_breakdown ?? []) + array_sum($item->variable_allowance_breakdown ?? []) + array_sum($item->bonus_breakdown ?? []), 2);
        } elseif (isset($input['allowances_total'])) {
            $item->allowances_total = $input['allowances_total'];
        }
        if (isset($input['legacy_allowances_total'])) {
            $item->allowances_total = $input['legacy_allowances_total'];
        }
        foreach ($input as $key => $value) {
            if (in_array($key, $item->getFillable(), true) && ! in_array($key, ['base_salary', 'allowances_total', 'proration_payable_days', 'tax_reviewed'], true)) {
                $item->$key = $value;
            }
        }
        if ($run->batch_purpose === 'additional') {
            foreach (['company_saving_deduction', 'company_saving_benefit', 'kasbon_deduction', 'denda_deduction', 'unpaid_leave_deduction', 'private_insurance_nominal', 'bpjs_kesehatan_company', 'bpjs_kesehatan_employee', 'bpjs_jkk_company', 'bpjs_jkm_company', 'bpjs_jht_company', 'bpjs_jht_employee', 'bpjs_jp_company', 'bpjs_jp_employee'] as $field) {
                $item->$field = 0;
            }
        }
        if (! ($basis['scheduled_daily_payroll'] ?? false) && $run->batch_purpose !== 'additional' && ($basis['unpaid_days'] ?? 0) > 0 && $item->proration_working_days > 0) {
            $unpaidWageBasis = $basis['base_salary'] + (array_key_exists('monthly_allowance_absence_days', $basis) ? 0 : array_sum($fixedBasis));
            $item->unpaid_leave_deduction = ($basis['monthly'] ?? false)
                ? round(($unpaidWageBasis / $item->proration_working_days) * $basis['unpaid_days'], 2) : 0;
        }
        $taxFields = array_intersect_key($input, array_flip(['pph21_allowance', 'pph21_deduction', 'pph21_company_borne', 'pph21_rate']));
        $this->calculateTax($item);
        foreach ($taxFields as $key => $value) {
            $item->$key = $value ?? 0;
        }
        if ($taxFields || array_key_exists('tax_reviewed', $input)) {
            $item->tax_reviewed = (bool) ($input['tax_reviewed'] ?? true);
        }
        $this->itemTotals($item);
    }

    private function prorationFlags(array $rows): array
    {
        $flags = [];
        foreach ($rows as $key => $row) {
            $name = is_array($row) ? trim($row['name']) : $key;
            $flags[$name] = is_array($row) ? (bool) ($row['prorate'] ?? true) : true;
        }

        return $flags;
    }

    private function breakdown(array $rows): array
    {
        $result = [];
        foreach ($rows as $key => $row) {
            $name = is_array($row) ? trim($row['name']) : $key;
            $amount = is_array($row) ? (float) $row['amount'] : (float) $row;
            $result[$name] = round(($result[$name] ?? 0) + $amount, 2);
        }

        return $result;
    }

    private function previousItems(PayrollItem $item)
    {
        $run = $item->payrollRun;

        return PayrollItem::query()->where('user_id', $run->user_id)->where('employee_id', $item->employee_id)
            ->where('payroll_run_id', '!=', $run->id)
            ->whereHas('payrollRun', fn ($q) => $q->where('user_id', $run->user_id)->where('period', $run->period)->where('type', 'regular')->released())
            ->orderBy('id')->get();
    }

    public function calculateTax(PayrollItem $item): void
    {
        $method = $item->pph21_method;
        $additional = $item->payrollRun->batch_purpose === 'additional';
        $tax = app(PayrollPph21Service::class);
        $previous = $tax->isAutomatic($method) ? $tax->history($item) : $this->previousItems($item);
        $item->tax_basis_hash = $tax->historyHash($previous);
        if ($method === 'none') {
            $item->pph21_rate = $item->pph21_allowance = $item->pph21_deduction = $item->pph21_company_borne = 0;
            $item->tax_reviewed = true;

            return;
        }
        if ($method === 'ter_harian' && $item->employee?->employment_type === 'DW' && $item->payrollRun->type !== 'thr' && ! $additional) {
            $days = (int) ($item->calculation_basis['tax_paid_days'] ?? $item->calculation_basis['valid_attendance_days'] ?? 0);
            $result = app(Pph21TerCalculatorService::class)->calculateDaily($days > 0 ? $tax->gross($item) / $days : 0, $days);
            $item->pph21_rate = $result['tax_rate_percent'];
            $item->pph21_deduction = $result['tax_amount'];
            $item->pph21_allowance = $item->pph21_company_borne = 0;
            $item->tax_reviewed = true;

            return;
        }
        if (! in_array($method, ['ter_bulanan', 'ter_bulanan_net', 'ter_bulanan_gross_up'], true)) {
            if ($additional) {
                $item->tax_reviewed = false;
            }

            return;
        }
        $tax->calculate($item, $previous);
    }

    public function itemTotals(PayrollItem $item): void
    {
        $statutoryCompany = (float) $item->bpjs_kesehatan_company
            + (float) $item->bpjs_jkk_company
            + (float) $item->bpjs_jkm_company
            + (float) $item->bpjs_jht_company
            + (float) $item->bpjs_jp_company;
        $statutoryEmployee = (float) $item->bpjs_kesehatan_employee
            + (float) $item->bpjs_jht_employee
            + (float) $item->bpjs_jp_employee;
        $isNetSalary = ($item->salary_type ?? 'gross') === 'net';

        $item->bpjs_total_company = round($statutoryCompany + ($isNetSalary ? $statutoryEmployee : 0.0), 2);
        $item->bpjs_total_employee = round(($isNetSalary ? 0.0 : $statutoryEmployee) + (float) $item->private_insurance_nominal, 2);
        $item->deductions_total = round((float) $item->pph21_deduction + (float) $item->kasbon_deduction + (float) $item->denda_deduction + (float) $item->unpaid_leave_deduction + (float) $item->manual_deduction_total + (float) $item->bpjs_total_employee + (float) $item->company_saving_deduction, 2);
        $grossUp = in_array($item->pph21_method, ['gross_up', 'ter_bulanan_gross_up'], true);
        $income = $item->payrollRun->type === 'thr' ? (float) $item->thr_amount
            : (float) $item->base_salary + (float) $item->allowances_total + (float) $item->overtime_pay;
        $item->net_salary = round(max(0, $income - (float) $item->deductions_total + ($grossUp ? max(0, (float) $item->pph21_deduction) : 0)), 2);
    }

    public function refreshTotals(PayrollRun $run): void
    {
        $items = $run->items()->get();
        $run->update([
            'employees_count' => $items->count(),
            'total_base_salary' => $items->sum('base_salary'), 'total_allowances' => $items->sum('allowances_total'),
            'total_deductions' => $items->sum('deductions_total'), 'total_net_salary' => $items->sum('net_salary'),
        ]);
    }

    public function release(PayrollRun $run, ?int $actorId, bool $requireLock = true, bool $confirmTaxReviewed = false): void
    {
        DB::transaction(function () use ($run, $actorId, $requireLock, $confirmTaxReviewed): void {
            // Serialize releases across this account, including different batches of the same employee.
            User::query()->whereKey($run->user_id)->lockForUpdate()->firstOrFail();
            $run = PayrollRun::query()->lockForUpdate()->findOrFail($run->id);
            if ($run->isReleased() || $run->is_saved) {
                return;
            }
            if ($requireLock && ! $run->is_locked) {
                $this->logReleaseRejection($run, $actorId, 'draft_not_locked');
                throw ValidationException::withMessages(['payroll' => 'Kunci draft payroll terlebih dahulu.']);
            }
            foreach ($run->items()->with('employee')->get() as $item) {
                $employeeLabel = $item->employee?->full_name ?: 'Karyawan #'.$item->employee_id;
                $previous = $this->previousItems($item);
                if ($run->type === 'regular' && $run->batch_purpose === 'regular' && $previous->contains(fn ($old) => $old->payrollRun->batch_purpose === 'regular')) {
                    $this->logReleaseRejection($run, $actorId, 'regular_payroll_already_released', $item);
                    throw ValidationException::withMessages(['payroll' => $employeeLabel.' sudah menerima payroll reguler periode ini. Gunakan batch tambahan.']);
                }
                if ($run->batch_purpose === 'additional' || in_array($item->pph21_method, ['ter_bulanan', 'ter_bulanan_net', 'ter_bulanan_gross_up'], true) && $item->tax_basis_hash) {
                    $tax = app(PayrollPph21Service::class);
                    $taxHistory = $tax->isAutomatic($item->pph21_method) ? $tax->history($item) : $previous;
                    if ($item->tax_basis_hash !== $tax->historyHash($taxHistory)) {
                        $this->logReleaseRejection($run, $actorId, 'tax_history_changed', $item);
                        throw ValidationException::withMessages(['payroll' => 'Riwayat payroll/THR '.$employeeLabel.' berubah setelah draft dihitung. Buka Edit Payroll karyawan tersebut, periksa hasil perhitungan pajak, lalu simpan kembali sebelum release.']);
                    }
                    if (! $item->tax_reviewed) {
                        if ($confirmTaxReviewed) {
                            $item->update(['tax_reviewed' => true]);
                        } else {
                            $this->logReleaseRejection($run, $actorId, 'tax_not_reviewed', $item);
                            $missing = $item->calculation_basis['pph21_calculation']['missing_periods'] ?? [];
                            $detail = $missing ? ' Riwayat payroll belum lengkap untuk '.implode(', ', $missing).'.' : '';
                            throw ValidationException::withMessages(['payroll' => 'PPh21 '.$employeeLabel.' belum ditinjau.'.$detail.' Buka Edit Payroll, lengkapi riwayat atau koreksi pajak berdasarkan bukti potong, lalu tandai sudah ditinjau dan simpan.']);
                        }
                    }
                }
            }
            $run->update([
                'status' => 'released', 'is_saved' => true,
                'saved_at' => $run->saved_at ?? now(), 'saved_by' => $run->saved_by ?? $actorId,
                'released_at' => now(), 'released_by' => $actorId,
            ]);
            app(EmployeeInAppNotificationService::class)->payrollReleased($run);
        });
    }

    private function logReleaseRejection(PayrollRun $run, ?int $actorId, string $reason, ?PayrollItem $item = null): void
    {
        Log::warning('Payroll release rejected', [
            'reason' => $reason,
            'owner_id' => $run->user_id,
            'actor_id' => $actorId,
            'payroll_run_id' => $run->id,
            'batch_code' => $run->code,
            'period' => $run->period,
            'batch_purpose' => $run->batch_purpose,
            'payroll_item_id' => $item?->id,
            'employee_id' => $item?->employee_id,
            'employee_code' => $item?->employee?->employee_code,
            'pph21_method' => $item?->pph21_method,
            'tax_reviewed' => $item?->tax_reviewed,
            'missing_periods' => $item?->calculation_basis['pph21_calculation']['missing_periods'] ?? [],
        ]);
    }
}
