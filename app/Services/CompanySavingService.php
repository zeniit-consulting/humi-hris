<?php

namespace App\Services;

use App\Models\CompanySavingAdjustment;
use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\PayrollItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CompanySavingService
{
    public const string RESIGN_REASON_PREFIX = 'Pencairan otomatis saat offboarding/resign';

    public const string PERIODIC_REASON_PREFIX = 'Pencairan periodik tabungan';

    /**
     * @return array{initial: float, employee_deduction: float, company_benefit: float, adjustments: float, current_balance: float}
     */
    public function calculateBalance(int $ownerId, Employee $employee): array
    {
        $payrollTotals = PayrollItem::forAccount($ownerId)
            ->where('employee_id', $employee->id)
            ->whereHas('payrollRun', fn ($query) => $query->forAccount($ownerId)->where('status', '!=', 'void'))
            ->selectRaw('COALESCE(SUM(company_saving_deduction), 0) as emp_ded, COALESCE(SUM(company_saving_benefit), 0) as comp_ben')
            ->first();

        $initial = round((float) ($employee->company_saving_initial_balance ?? 0), 2);
        $employeeDeduction = round((float) ($payrollTotals?->emp_ded ?? 0), 2);
        $companyBenefit = round((float) ($payrollTotals?->comp_ben ?? 0), 2);
        $adjustments = round((float) CompanySavingAdjustment::forAccount($ownerId)
            ->where('employee_id', $employee->id)
            ->sum('amount'), 2);

        return [
            'initial' => $initial,
            'employee_deduction' => $employeeDeduction,
            'company_benefit' => $companyBenefit,
            'adjustments' => $adjustments,
            'current_balance' => round($initial + $employeeDeduction + $companyBenefit + $adjustments, 2),
        ];
    }

    /**
     * Automatically disburse saving balance on offboarding/resign based on company settings.
     */
    public function disburseOnResign(Employee $employee, ?User $actor = null): ?CompanySavingAdjustment
    {
        $ownerId = (int) $employee->user_id;
        $setting = CompanySetting::forAccount($ownerId)->first();

        if (! $setting?->company_saving_enabled) {
            return null;
        }

        return DB::transaction(function () use ($ownerId, $employee, $setting, $actor): ?CompanySavingAdjustment {
            $lockedEmployee = Employee::forAccount($ownerId)
                ->withoutGlobalScope('sub_user_sub_company_records')
                ->lockForUpdate()
                ->find($employee->id);

            if (! $lockedEmployee) {
                return null;
            }

            $offboardDate = $lockedEmployee->offboarded_at?->toDateString() ?? today()->toDateString();
            $reasonTag = self::RESIGN_REASON_PREFIX." ({$offboardDate})";

            $alreadyDisbursed = CompanySavingAdjustment::forAccount($ownerId)
                ->where('employee_id', $lockedEmployee->id)
                ->where('reason', 'like', self::RESIGN_REASON_PREFIX.'%')
                ->exists();

            if ($alreadyDisbursed) {
                return null;
            }

            $summary = $this->calculateBalance($ownerId, $lockedEmployee);
            $before = $summary['current_balance'];

            if ($before <= 0) {
                return null;
            }

            $configuredResignAmount = round(max(0, (float) ($setting->company_saving_resign_amount ?? 0)), 2);
            $payout = $configuredResignAmount > 0 ? min($before, $configuredResignAmount) : $before;
            $payout = round($payout, 2);

            if ($payout <= 0) {
                return null;
            }

            $after = round($before - $payout, 2);

            return CompanySavingAdjustment::forAccount($ownerId)->create([
                'user_id' => $ownerId,
                'employee_id' => $lockedEmployee->id,
                'created_by' => $actor?->id,
                'balance_before' => $before,
                'balance_after' => $after,
                'amount' => -$payout,
                'reason' => $reasonTag,
            ]);
        });
    }

    /**
     * Check whether a periodic disbursement is due on the given date.
     */
    public function isPeriodicDisbursementDue(?string $period, Carbon $asOf): bool
    {
        return match ($period) {
            'end_of_year', '12_months' => $asOf->month === 12,
            '6_months' => in_array($asOf->month, [6, 12], true),
            default => false,
        };
    }

    /**
     * Execute periodic disbursement above minimum retained balance for a company.
     *
     * @return array{disbursed_count: int, total_amount: float}
     */
    public function disbursePeriodic(int $ownerId, ?Carbon $asOf = null, ?int $actorId = null): array
    {
        $asOf = ($asOf ?? now())->copy();
        $setting = CompanySetting::forAccount($ownerId)->first();

        if (! $setting?->company_saving_enabled) {
            return ['disbursed_count' => 0, 'total_amount' => 0.0];
        }

        $period = (string) ($setting->company_saving_disbursement_period ?? 'end_of_year');
        if (! $this->isPeriodicDisbursementDue($period, $asOf)) {
            return ['disbursed_count' => 0, 'total_amount' => 0.0];
        }

        $minBalance = round(max(0, (float) ($setting->company_saving_min_balance ?? 0)), 2);
        $periodKey = $asOf->format('Y-m');
        $reason = self::PERIODIC_REASON_PREFIX." ({$periodKey}, {$period})";

        $employees = Employee::forAccount($ownerId)
            ->withoutGlobalScope('sub_user_sub_company_records')
            ->where('is_active', true)
            ->where('employment_status', '!=', 'resigned')
            ->get();

        $disbursedCount = 0;
        $totalAmount = 0.0;

        foreach ($employees as $employee) {
            $result = DB::transaction(function () use ($ownerId, $employee, $minBalance, $reason, $periodKey, $actorId): float {
                $lockedEmployee = Employee::forAccount($ownerId)
                    ->withoutGlobalScope('sub_user_sub_company_records')
                    ->lockForUpdate()
                    ->find($employee->id);

                if (! $lockedEmployee) {
                    return 0.0;
                }

                $alreadyDone = CompanySavingAdjustment::forAccount($ownerId)
                    ->where('employee_id', $lockedEmployee->id)
                    ->where('reason', 'like', self::PERIODIC_REASON_PREFIX." ({$periodKey}%")
                    ->exists();

                if ($alreadyDone) {
                    return 0.0;
                }

                $before = $this->calculateBalance($ownerId, $lockedEmployee)['current_balance'];
                $payout = round(max(0, $before - $minBalance), 2);

                if ($payout <= 0) {
                    return 0.0;
                }

                CompanySavingAdjustment::forAccount($ownerId)->create([
                    'user_id' => $ownerId,
                    'employee_id' => $lockedEmployee->id,
                    'created_by' => $actorId,
                    'balance_before' => $before,
                    'balance_after' => round($before - $payout, 2),
                    'amount' => -$payout,
                    'reason' => $reason,
                ]);

                return $payout;
            });

            if ($result > 0) {
                $disbursedCount++;
                $totalAmount += $result;
            }
        }

        return [
            'disbursed_count' => $disbursedCount,
            'total_amount' => round($totalAmount, 2),
        ];
    }
}
