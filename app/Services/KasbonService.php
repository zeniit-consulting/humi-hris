<?php

namespace App\Services;

use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\EmployeeDeduction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class KasbonService
{
    public function usedAmountForPeriod(
        int $ownerId,
        int $employeeId,
        string $period,
        ?int $excludeDeductionId = null,
    ): float {
        $start = Carbon::createFromFormat('Y-m-d', $period.'-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();

        return round((float) EmployeeDeduction::query()
            ->withoutGlobalScopes()
            ->where('user_id', $ownerId)
            ->where('employee_id', $employeeId)
            ->where('type', 'kasbon')
            ->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'rejected'))
            ->whereBetween('deduction_date', [$start->toDateString(), $end->toDateString()])
            ->when($excludeDeductionId !== null, fn ($q) => $q->where('id', '!=', $excludeDeductionId))
            ->sum('amount'), 2);
    }

    /**
     * Resolve configured Kasbon policy limits for an account owner.
     *
     * @return array{max_salary_percentage: float, max_installments: int, limit_source: string, company_saving_enabled: bool}
     */
    public function policyForOwner(int $ownerId): array
    {
        $setting = CompanySetting::query()
            ->withoutGlobalScopes()
            ->where('user_id', $ownerId)
            ->first([
                'kasbon_max_salary_percentage',
                'kasbon_limit_source',
                'kasbon_max_installments',
                'active_working_days',
                'company_saving_enabled',
            ]);

        $pct = $setting?->kasbon_max_salary_percentage !== null
            ? (float) $setting->kasbon_max_salary_percentage
            : 50.0;
        $maxInstallments = max(1, (int) ($setting?->kasbon_max_installments ?? 12));
        $companySavingEnabled = (bool) ($setting?->company_saving_enabled ?? false);
        $rawSource = (string) ($setting?->kasbon_limit_source ?? 'salary_percentage');
        $limitSource = ($rawSource === 'company_saving' && $companySavingEnabled)
            ? 'company_saving'
            : 'salary_percentage';

        return [
            'max_salary_percentage' => max(1.0, $pct),
            'max_installments' => $maxInstallments,
            'limit_source' => $limitSource,
            'company_saving_enabled' => $companySavingEnabled,
        ];
    }

    /**
     * Compute employee Kasbon limit details based on salary or company saving balance.
     *
     * @return array{max_salary_percentage: float, max_installments: int, limit_source: string, company_saving_enabled: bool, company_saving_balance: float|null, salary_reference: float, max_amount: float, used_amount: float, available_amount: float}
     */
    public function limitPayload(Employee $employee, float $usedAmount, ?int $ownerId = null): array
    {
        $resolvedOwnerId = $ownerId ?? (int) $employee->user_id;
        $policy = $this->policyForOwner($resolvedOwnerId);
        $salaryRef = (float) ($employee->base_salary ?? 0);
        if ($salaryRef <= 0 && $employee->employment_type === 'DW' && (float) ($employee->daily_wage ?? 0) > 0) {
            $activeDays = (int) (CompanySetting::query()
                ->withoutGlobalScopes()
                ->where('user_id', $resolvedOwnerId)
                ->value('active_working_days') ?? 22);
            $salaryRef = round((float) $employee->daily_wage * max(1, $activeDays), 2);
        }

        $used = round(max($usedAmount, 0), 2);
        $savingBalance = null;

        if ($policy['limit_source'] === 'company_saving') {
            $balanceData = app(CompanySavingService::class)->calculateBalance($resolvedOwnerId, $employee);
            $savingBalance = round(max(0.0, (float) ($balanceData['current_balance'] ?? 0)), 2);
            $maxAmount = $savingBalance;
        } else {
            $maxAmount = round($salaryRef * ($policy['max_salary_percentage'] / 100), 2);
        }

        return [
            'max_salary_percentage' => $policy['max_salary_percentage'],
            'max_installments' => $policy['max_installments'],
            'limit_source' => $policy['limit_source'],
            'company_saving_enabled' => $policy['company_saving_enabled'],
            'company_saving_balance' => $savingBalance,
            'salary_reference' => round($salaryRef, 2),
            'max_amount' => $maxAmount,
            'used_amount' => $used,
            'available_amount' => round(max($maxAmount - $used, 0), 2),
        ];
    }

    /**
     * Split a kasbon request into 1..N monthly installment records.
     *
     * @return list<array<string, mixed>>
     */
    public function buildInstallmentRows(
        int $ownerId,
        int $employeeId,
        float $totalAmount,
        int $installments,
        string $firstDeductionDate,
        ?string $notes = null,
    ): array {
        $count = max(1, $installments);
        $groupId = $count > 1 ? (string) Str::uuid() : null;
        $startDate = Carbon::parse($firstDeductionDate);
        $baseInstallment = round($totalAmount / $count, 2);
        $accumulated = 0.0;
        $trimmedNotes = $notes !== null ? trim($notes) : '';
        $rows = [];

        for ($i = 1; $i <= $count; $i++) {
            $amount = $i === $count
                ? round($totalAmount - $accumulated, 2)
                : $baseInstallment;
            $accumulated = round($accumulated + $amount, 2);

            $deductionDate = $startDate->copy()->addMonthsNoOverflow($i - 1)->toDateString();
            $installmentNote = $count > 1
                ? trim(($trimmedNotes !== '' ? $trimmedNotes.' ' : '')."(Cicilan {$i}/{$count})")
                : ($trimmedNotes !== '' ? $trimmedNotes : null);

            $rows[] = [
                'user_id' => $ownerId,
                'employee_id' => $employeeId,
                'type' => 'kasbon',
                'amount' => $amount,
                'deduction_date' => $deductionDate,
                'notes' => $installmentNote,
                'installment_group_id' => $groupId,
                'installment_number' => $i,
                'installment_count' => $count,
                'total_amount' => round($totalAmount, 2),
            ];
        }

        return $rows;
    }
}
