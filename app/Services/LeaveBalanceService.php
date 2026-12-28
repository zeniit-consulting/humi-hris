<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\EmployeeLeaveBalance;
use App\Models\EmployeeLeaveBalanceTransaction;
use App\Models\LeavePolicy;
use App\Models\LeaveRequest;
use App\Models\PublicHoliday;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LeaveBalanceService
{
    /**
     * Dapatkan policy aktif untuk leave_type milik owner.
     */
    public function getPolicy(User $owner, string $leaveType): ?LeavePolicy
    {
        return LeavePolicy::forAccount($owner->id)
            ->where('leave_type', $leaveType)
            ->where('is_active', true)
            ->first();
    }

    /**
     * @return array{balance_year: int, period_start: string, period_end: string, total_quota: float, accrued_days: float}
     */
    public function calculateEntitlement(Employee $employee, LeavePolicy $policy, CarbonInterface $asOf): array
    {
        $asOf = $asOf->copy()->startOfDay();
        $hireDate = $employee->hire_date ? $employee->hire_date->copy()->startOfDay() : ($employee->created_at ? $employee->created_at->copy()->startOfDay() : now()->startOfDay());
        $yearlyDays = (float) $policy->yearly_days;

        if (in_array($policy->policy_type, ['anniversary', 'monthly_accrual'], true)) {
            $periodStart = $hireDate->copy()->year($asOf->year);

            if ($periodStart->isAfter($asOf)) {
                $periodStart = $periodStart->subYear();
            }

            if ($asOf->isBefore($hireDate)) {
                $periodStart = $hireDate->copy();
            }

            $periodEnd = $periodStart->copy()->addYear()->subDay();
        } else {
            $periodStart = $asOf->copy()->startOfYear();
            $periodEnd = $asOf->copy()->endOfYear()->startOfDay();
        }

        $eligibleFrom = $hireDate->copy()->addMonthsNoOverflow((int) $policy->waiting_period_months);
        $isEligible = ! $asOf->isBefore($eligibleFrom);
        $totalQuota = $yearlyDays;
        $accruedDays = $isEligible ? $yearlyDays : 0.0;

        if ($policy->policy_type === 'prorated') {
            if ($hireDate->year > $periodStart->year) {
                $totalQuota = 0.0;
            } elseif ($hireDate->year === $periodStart->year) {
                $workingMonths = 13 - $hireDate->month;
                $totalQuota = round(($yearlyDays / 12) * $workingMonths, 2);
            }

            $accruedDays = $isEligible ? $totalQuota : 0.0;
        }

        if ($policy->policy_type === 'monthly_accrual') {
            $accrualStart = $hireDate->isAfter($periodStart) ? $hireDate->copy() : $periodStart->copy();
            $completedMonths = 0;

            if (! $asOf->isBefore($accrualStart)) {
                $accrualUntil = $asOf->greaterThanOrEqualTo($periodEnd)
                    ? $periodEnd->copy()->addDay()
                    : $asOf;
                $completedMonths = min(12, (int) floor($accrualStart->diffInMonths($accrualUntil)));
            }

            $accruedDays = $isEligible
                ? round(min($yearlyDays, ($yearlyDays / 12) * $completedMonths), 2)
                : 0.0;
        }

        return [
            'balance_year' => $periodStart->year,
            'period_start' => $periodStart->toDateString(),
            'period_end' => $periodEnd->toDateString(),
            'total_quota' => $totalQuota,
            'accrued_days' => $accruedDays,
        ];
    }

    /**
     * Hitung tanggal mulai cuti paling cepat berdasarkan batas pengajuan (min_notice_days hari kerja).
     * Hari kerja tidak menghitung akhir pekan (Sabtu & Minggu) serta hari libur nasional (PublicHoliday).
     */
    public function calculateEarliestLeaveStartDate(User $owner, int $minNoticeDays, ?CarbonInterface $asOf = null): CarbonInterface
    {
        $current = Carbon::parse($asOf ?? now())->startOfDay();

        if ($minNoticeDays <= 0) {
            return $current;
        }

        $maxLookupDays = max(60, $minNoticeDays * 4 + 14);
        $holidayDates = PublicHoliday::forAccount($owner->id)
            ->whereDate('date', '>=', $current->toDateString())
            ->whereDate('date', '<=', $current->copy()->addDays($maxLookupDays)->toDateString())
            ->pluck('date')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->flip()
            ->all();

        $workingDaysCounted = 0;
        while ($workingDaysCounted < $minNoticeDays) {
            $current = $current->copy()->addDay();
            if ($current->isWeekend()) {
                continue;
            }
            if (isset($holidayDates[$current->toDateString()])) {
                continue;
            }
            $workingDaysCounted++;
        }

        return $current;
    }

    public function requestEligibilityError(
        Employee $employee,
        LeavePolicy $policy,
        CarbonInterface $startDate,
        float $totalDays,
        ?CarbonInterface $asOf = null,
        bool $enforceNoticePeriod = true
    ): ?string {
        $hireDate = $employee->hire_date ? $employee->hire_date->copy()->startOfDay() : ($employee->created_at ? $employee->created_at->copy()->startOfDay() : now()->startOfDay());
        $eligibleFrom = $hireDate->copy()->addMonthsNoOverflow((int) $policy->waiting_period_months);

        if ($startDate->copy()->startOfDay()->isBefore($eligibleFrom)) {
            return 'Cuti tahunan baru dapat diambil mulai '.$eligibleFrom->translatedFormat('d F Y').'.';
        }

        $minNoticeDays = (int) ($policy->min_notice_days ?? 0);
        if ($enforceNoticePeriod && $minNoticeDays > 0) {
            $owner = User::find($employee->user_id);
            if ($owner) {
                $earliestDate = $this->calculateEarliestLeaveStartDate($owner, $minNoticeDays, $asOf);
                if ($startDate->copy()->startOfDay()->isBefore($earliestDate)) {
                    return "Pengajuan cuti minimal diajukan {$minNoticeDays} hari kerja sebelumnya. Cuti paling cepat dapat dimulai pada tanggal {$earliestDate->translatedFormat('d F Y')}.";
                }
            }
        }

        if ($policy->max_days_per_request && $totalDays > $policy->max_days_per_request) {
            return "Maksimal pengajuan cuti tahunan adalah {$policy->max_days_per_request} hari sekaligus.";
        }

        return null;
    }

    /**
     * Dapatkan atau buat balance record untuk employee pada periode terkait.
     */
    public function getOrCreateBalance(Employee $employee, string $leaveType, int $year, ?CarbonInterface $asOf = null): EmployeeLeaveBalance
    {
        $owner = User::findOrFail($employee->user_id);
        $basePolicy = $this->getPolicy($owner, $leaveType) ?? new LeavePolicy([
            'policy_type' => 'annual',
            'yearly_days' => 12,
            'waiting_period_months' => 0,
        ]);
        $policy = $basePolicy->effectivePolicyFor($employee);
        $referenceDate = $asOf ?? ($year === (int) now()->year
            ? now()
            : Carbon::create($year, 12, 31));
        $calculation = $this->calculateEntitlement($employee, $policy, $referenceDate);

        $existing = EmployeeLeaveBalance::forAccount((int) $employee->user_id)
            ->where('employee_id', $employee->id)
            ->where('leave_type', $leaveType)
            ->where(function ($q) use ($calculation, $year) {
                $q->where('year', $calculation['balance_year'])
                  ->orWhere('year', $year);
            })
            ->first();

        if ($existing) {
            return $existing;
        }

        $balanceYear = $calculation['balance_year'];

        return DB::transaction(function () use ($employee, $leaveType, $policy, $calculation, $balanceYear) {
            $balance = EmployeeLeaveBalance::forAccount((int) $employee->user_id)->create([
                'user_id' => $employee->user_id,
                'employee_id' => $employee->id,
                'leave_type' => $leaveType,
                'year' => $balanceYear,
                'period_start' => $calculation['period_start'],
                'period_end' => $calculation['period_end'],
                'policy_type' => $policy->policy_type,
                'total_quota' => $calculation['total_quota'],
                'accrued_days' => $calculation['accrued_days'],
                'used_days' => 0,
                'adjusted_days' => 0,
            ]);

            if ($calculation['accrued_days'] > 0) {
                EmployeeLeaveBalanceTransaction::forAccount((int) $employee->user_id)->create([
                    'user_id' => $employee->user_id,
                    'employee_id' => $employee->id,
                    'leave_type' => $leaveType,
                    'year' => $balanceYear,
                    'amount' => $calculation['accrued_days'],
                    'type' => $policy->isAccrual() ? 'accrual' : 'grant',
                    'description' => 'Jatah awal cuti periode '.$calculation['period_start'].' s/d '.$calculation['period_end'],
                    'leave_request_id' => null,
                    'balance_after' => $calculation['accrued_days'],
                    'effective_date' => $calculation['period_start'],
                ]);
            }

            return $balance;
        });
    }

    /**
     * Inisialisasi balance untuk SEMUA karyawan aktif milik $owner di tahun $year.
     */
    public function initializeBalancesForAll(User $owner, string $leaveType, int $year, ?array $employeeIds = null, bool $forceAll = false): int
    {
        $policy = $this->getPolicy($owner, $leaveType) ?? new LeavePolicy([
            'policy_type' => 'annual',
            'yearly_days' => 12,
            'waiting_period_months' => 0,
        ]);
        $referenceDate = Carbon::create($year, 12, 31);
        $asOfForAccrual = $year === (int) now()->year ? now() : $referenceDate;

        $employees = Employee::forAccount($owner->id)
            ->where('is_active', true)
            ->where('employment_status', '!=', 'resigned')
            ->when($employeeIds !== null, fn ($query) => $query->whereIn('id', $employeeIds))
            ->get();

        $count = 0;
        foreach ($employees as $employee) {
            $effectivePolicy = $policy->effectivePolicyFor($employee);
            $calculation = $this->calculateEntitlement($employee, $effectivePolicy, $referenceDate);
            if ($effectivePolicy->policy_type === 'monthly_accrual' && $year === (int) now()->year) {
                $accrualCalc = $this->calculateEntitlement($employee, $effectivePolicy, $asOfForAccrual);
                $calculation['accrued_days'] = $accrualCalc['accrued_days'];
            }

            $targetYear = $year;

            $existing = EmployeeLeaveBalance::forAccount((int) $employee->user_id)
                ->where('employee_id', $employee->id)
                ->where('leave_type', $leaveType)
                ->where(function ($q) use ($targetYear, $calculation) {
                    $q->where('year', $targetYear)
                      ->orWhere('year', $calculation['balance_year']);
                })
                ->first();

            if (! $existing) {
                DB::transaction(function () use ($employee, $leaveType, $effectivePolicy, $calculation, $targetYear) {
                    $balance = EmployeeLeaveBalance::forAccount((int) $employee->user_id)->create([
                        'user_id' => $employee->user_id,
                        'employee_id' => $employee->id,
                        'leave_type' => $leaveType,
                        'year' => $targetYear,
                        'period_start' => $calculation['period_start'],
                        'period_end' => $calculation['period_end'],
                        'policy_type' => $effectivePolicy->policy_type,
                        'total_quota' => $calculation['total_quota'],
                        'accrued_days' => $calculation['accrued_days'],
                        'used_days' => 0,
                        'adjusted_days' => 0,
                    ]);

                    if ($calculation['accrued_days'] > 0) {
                        EmployeeLeaveBalanceTransaction::forAccount((int) $employee->user_id)->create([
                            'user_id' => $employee->user_id,
                            'employee_id' => $employee->id,
                            'leave_type' => $leaveType,
                            'year' => $targetYear,
                            'amount' => $calculation['accrued_days'],
                            'type' => $effectivePolicy->isAccrual() ? 'accrual' : 'grant',
                            'description' => 'Jatah awal cuti periode '.$calculation['period_start'].' s/d '.$calculation['period_end'],
                            'leave_request_id' => null,
                            'balance_after' => $calculation['accrued_days'],
                            'effective_date' => $calculation['period_start'],
                        ]);
                    }
                });
                $count++;
            } elseif ($forceAll) {
                DB::transaction(function () use ($existing, $effectivePolicy, $calculation, $targetYear) {
                    $oldAccrued = (float) $existing->accrued_days;
                    $newAccrued = (float) $calculation['accrued_days'];
                    $diff = round($newAccrued - $oldAccrued, 2);

                    $existing->update([
                        'year' => $targetYear,
                        'policy_type' => $effectivePolicy->policy_type,
                        'total_quota' => $calculation['total_quota'],
                        'accrued_days' => $newAccrued,
                        'period_start' => $calculation['period_start'],
                        'period_end' => $calculation['period_end'],
                    ]);
                    $existing->refresh();

                    if ($diff != 0) {
                        EmployeeLeaveBalanceTransaction::forAccount((int) $existing->user_id)->create([
                            'user_id' => $existing->user_id,
                            'employee_id' => $existing->employee_id,
                            'leave_type' => $existing->leave_type,
                            'year' => $targetYear,
                            'amount' => $diff,
                            'type' => 'adjustment',
                            'description' => "Penyesuaian kebijakan cuti ({$effectivePolicy->policy_type}): kuota {$calculation['total_quota']} hari",
                            'leave_request_id' => null,
                            'balance_after' => $existing->remainingBalance(),
                            'effective_date' => now()->toDateString(),
                        ]);
                    }
                });
                $count++;
            }
        }

        return $count;
    }

    /**
     * Terapkan kebijakan cuti ke semua karyawan aktif milik $owner untuk tahun $year.
     */
    public function applyPolicyToAll(User $owner, LeavePolicy $policy, int $year, ?array $employeeIds = null): int
    {
        return $this->initializeBalancesForAll(
            $owner,
            $policy->leave_type,
            $year,
            $employeeIds,
            true
        );
    }

    /**
     * Jalankan akrual bulanan untuk semua karyawan aktif milik $owner dengan policy accrual.
     */
    public function accrueMonthly(User $owner, string $leaveType, ?array $employeeIds = null): int
    {
        $policy = $this->getPolicy($owner, $leaveType);

        if (! $policy || ! $policy->hasAccrualMethod()) {
            return 0;
        }

        $employees = Employee::forAccount($owner->id)
            ->where('is_active', true)
            ->where('employment_status', '!=', 'resigned')
            ->when($employeeIds !== null, fn ($query) => $query->whereIn('id', $employeeIds))
            ->get();

        $count = 0;

        DB::transaction(function () use ($employees, $policy, $leaveType, &$count) {
            foreach ($employees as $employee) {
                $effectivePolicy = $policy->effectivePolicyFor($employee);
                if (! $effectivePolicy->isAccrual()) {
                    continue;
                }

                $calculation = $this->calculateEntitlement($employee, $effectivePolicy, now());
                $balance = EmployeeLeaveBalance::forAccount((int) $employee->user_id)
                    ->where('employee_id', $employee->id)
                    ->where('leave_type', $leaveType)
                    ->where('year', $calculation['balance_year'])
                    ->first();

                if (! $balance) {
                    $this->getOrCreateBalance($employee, $leaveType, $calculation['balance_year'], now());
                    $count++;

                    continue;
                }

                $added = $calculation['accrued_days'] - $balance->accrued_days;

                if ($added <= 0) {
                    continue;
                }

                $balance->increment('accrued_days', $added);
                $balance->update([
                    'total_quota' => $calculation['total_quota'],
                    'period_start' => $calculation['period_start'],
                    'period_end' => $calculation['period_end'],
                    'policy_type' => $effectivePolicy->policy_type,
                ]);
                $balance->refresh();

                $balanceAfter = $balance->remainingBalance();

                EmployeeLeaveBalanceTransaction::forAccount((int) $balance->user_id)->create([
                    'user_id' => $balance->user_id,
                    'employee_id' => $balance->employee_id,
                    'leave_type' => $leaveType,
                    'year' => $calculation['balance_year'],
                    'amount' => $added,
                    'type' => 'accrual',
                    'description' => 'Akrual cuti bulanan '.now()->format('F Y'),
                    'leave_request_id' => null,
                    'balance_after' => $balanceAfter,
                    'effective_date' => now()->toDateString(),
                ]);

                $count++;
            }
        });

        return $count;
    }

    /**
     * Potong saldo saat cuti annual disetujui.
     */
    public function deductBalance(LeaveRequest $leave): bool
    {
        $employee = Employee::forAccount((int) $leave->user_id)
            ->withoutGlobalScope('sub_user_sub_company_records')
            ->find($leave->employee_id);
        if (! $employee) {
            return false;
        }
        $balance = $this->getOrCreateBalance(
            $employee,
            $leave->leave_type,
            $leave->start_date->year,
            $leave->start_date
        );
        $balanceYear = $balance->year;

        if (! $balance->canTake((float) $leave->total_days)) {
            return false;
        }

        DB::transaction(function () use ($balance, $leave, $balanceYear) {
            $balance->increment('used_days', (float) $leave->total_days);
            $balance->refresh();

            EmployeeLeaveBalanceTransaction::forAccount((int) $balance->user_id)->create([
                'user_id' => $balance->user_id,
                'employee_id' => $leave->employee_id,
                'leave_type' => $leave->leave_type,
                'year' => $balanceYear,
                'amount' => -(float) $leave->total_days,
                'type' => 'usage',
                'description' => "Pemakaian cuti: {$leave->start_date->format('d/m/Y')} s/d {$leave->end_date->format('d/m/Y')}",
                'leave_request_id' => $leave->id,
                'balance_after' => $balance->remainingBalance(),
                'effective_date' => $leave->start_date->toDateString(),
            ]);
        });

        return true;
    }

    /**
     * Kembalikan saldo saat cuti annual yang sudah approved dibatalkan/ditolak.
     */
    public function restoreBalance(LeaveRequest $leave): void
    {
        $employee = Employee::forAccount((int) $leave->user_id)
            ->withoutGlobalScope('sub_user_sub_company_records')
            ->find($leave->employee_id);
        if (! $employee) {
            return;
        }
        $owner = User::findOrFail($employee->user_id);
        $policy = $this->getPolicy($owner, $leave->leave_type) ?? new LeavePolicy([
            'policy_type' => 'annual',
            'yearly_days' => 12,
            'waiting_period_months' => 0,
        ]);
        $calculation = $this->calculateEntitlement($employee, $policy, $leave->start_date);
        $balanceYear = $calculation['balance_year'];

        $balance = EmployeeLeaveBalance::forAccount((int) $employee->user_id)
            ->where('employee_id', $leave->employee_id)
            ->where('leave_type', $leave->leave_type)
            ->where('year', $balanceYear)
            ->first();

        if (! $balance) {
            return;
        }

        DB::transaction(function () use ($balance, $leave, $balanceYear) {
            $balance->decrement('used_days', (float) $leave->total_days);
            $balance->refresh();

            EmployeeLeaveBalanceTransaction::forAccount((int) $balance->user_id)->create([
                'user_id' => $balance->user_id,
                'employee_id' => $leave->employee_id,
                'leave_type' => $leave->leave_type,
                'year' => $balanceYear,
                'amount' => (float) $leave->total_days,
                'type' => 'reversal',
                'description' => "Pembalikan cuti: {$leave->start_date->format('d/m/Y')} s/d {$leave->end_date->format('d/m/Y')}",
                'leave_request_id' => $leave->id,
                'balance_after' => $balance->remainingBalance(),
                'effective_date' => now()->toDateString(),
            ]);
        });
    }

    /**
     * Manual adjustment saldo oleh HR.
     */
    public function adjustBalance(Employee $employee, string $leaveType, int $year, float $amount, string $description): void
    {
        $balance = EmployeeLeaveBalance::forAccount((int) $employee->user_id)
            ->where('employee_id', $employee->id)
            ->where('leave_type', $leaveType)
            ->where('year', $year)
            ->first();

        if (! $balance) {
            $balance = $this->getOrCreateBalance($employee, $leaveType, $year);
        }

        DB::transaction(function () use ($balance, $employee, $leaveType, $year, $amount, $description) {
            $balance->increment('adjusted_days', $amount);
            $balance->refresh();

            EmployeeLeaveBalanceTransaction::forAccount((int) $balance->user_id)->create([
                'user_id' => $balance->user_id,
                'employee_id' => $employee->id,
                'leave_type' => $leaveType,
                'year' => $year,
                'amount' => $amount,
                'type' => 'adjustment',
                'description' => $description,
                'leave_request_id' => null,
                'balance_after' => $balance->remainingBalance(),
                'effective_date' => now()->toDateString(),
            ]);
        });
    }

    /**
     * Set an employee's remaining leave balance to an exact target value
     * by computing and recording the necessary adjustment delta.
     */
    public function setBalance(Employee $employee, string $leaveType, int $year, float $targetRemaining, string $description): void
    {
        $balance = EmployeeLeaveBalance::forAccount((int) $employee->user_id)
            ->where('employee_id', $employee->id)
            ->where('leave_type', $leaveType)
            ->where('year', $year)
            ->first();

        if (! $balance) {
            $balance = $this->getOrCreateBalance($employee, $leaveType, $year);
        }

        $currentRemaining = (float) $balance->remainingBalance();
        $diff = round($targetRemaining - $currentRemaining, 2);

        $this->adjustBalance($employee, $leaveType, $year, $diff, $description);
    }

    /**
     * Grant additional leave balance days when an employee transitions from PKWT to PKWTT.
     */
    public function grantPkwttConversionBonus(
        Employee $employee,
        float $days,
        string $leaveType = 'annual',
        ?int $year = null,
        ?string $notes = null,
    ): void {
        if ($days <= 0) {
            return;
        }

        $targetYear = $year ?? (int) now()->year;
        $description = 'Tambahan saldo cuti perubahan status PKWT ke PKWTT';
        if ($notes !== null && trim($notes) !== '') {
            $description .= ' - '.trim($notes);
        }

        $this->adjustBalance($employee, $leaveType, $targetYear, round($days, 2), $description);
    }

    /**
     * Encash unused leave balance days into cash (optionally adding a one-off allowance to payroll).
     *
     * @return array{days: float, amount: float, remaining_after: float}
     */
    public function encashBalance(
        Employee $employee,
        string $leaveType,
        int $year,
        float $days,
        ?float $manualAmount = null,
        bool $addToPayroll = true,
        ?string $notes = null,
    ): array {
        $days = round($days, 2);
        if ($days <= 0) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'days' => 'Jumlah hari yang dicairkan harus lebih dari 0.',
            ]);
        }

        $balance = $this->getOrCreateBalance($employee, $leaveType, $year);
        $remaining = (float) $balance->remainingBalance();
        if ($days > $remaining) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'days' => "Jumlah hari yang dicairkan ({$days}) melebihi sisa cuti tersedia ({$remaining} hari).",
            ]);
        }

        $ownerId = (int) $employee->user_id;
        $setting = \App\Models\CompanySetting::withoutGlobalScopes()
            ->where('user_id', $ownerId)
            ->first();
        $activeDays = max(1, (int) ($setting?->active_working_days ?? 22));
        $dailyRate = ((float) ($employee->base_salary ?? 0)) / $activeDays;
        $amount = $manualAmount !== null
            ? round(max(0.0, $manualAmount), 2)
            : round($dailyRate * $days, 2);

        $description = "Pencairan saldo cuti ({$days} hari = Rp ".number_format($amount, 0, ',', '.').')';
        if ($notes !== null && trim($notes) !== '') {
            $description .= ' - '.trim($notes);
        }

        return DB::transaction(function () use ($balance, $employee, $ownerId, $leaveType, $year, $days, $amount, $addToPayroll, $description): array {
            $balance->increment('used_days', $days);
            $balance->refresh();
            $remainingAfter = (float) $balance->remainingBalance();

            EmployeeLeaveBalanceTransaction::forAccount($ownerId)->create([
                'user_id' => $ownerId,
                'employee_id' => $employee->id,
                'leave_type' => $leaveType,
                'year' => $year,
                'amount' => -$days,
                'type' => 'encashment',
                'description' => $description,
                'leave_request_id' => null,
                'balance_after' => $remainingAfter,
                'effective_date' => now()->toDateString(),
            ]);

            if ($addToPayroll && $amount > 0) {
                $today = now();
                \App\Models\EmployeeAllowance::forAccount($ownerId)->create([
                    'user_id' => $ownerId,
                    'employee_id' => $employee->id,
                    'name' => 'Pencairan Cuti ('.rtrim(rtrim(number_format($days, 2, '.', ''), '0'), '.').' hari)',
                    'amount' => $amount,
                    'calculation_type' => 'monthly',
                    'is_active' => true,
                    'is_prorated' => false,
                    'effective_start_date' => $today->copy()->startOfMonth()->toDateString(),
                    'effective_end_date' => $today->copy()->endOfMonth()->toDateString(),
                ]);
            }

            return [
                'days' => $days,
                'amount' => $amount,
                'remaining_after' => $remainingAfter,
            ];
        });
    }

    /**
     * Dapatkan summary balance per karyawan untuk owner di tahun tertentu.
     */
    public function getBalanceSummary(User $owner, int $year, string $leaveType): Collection
    {
        return EmployeeLeaveBalance::forAccount($owner->id)
            ->with('employee:id,employee_code,first_name,last_name')
            ->where('leave_type', $leaveType)
            ->where(function ($q) use ($year) {
                $q->where('year', $year)
                  ->orWhere(function ($sub) use ($year) {
                      $sub->whereYear('period_start', '<=', $year)
                          ->whereYear('period_end', '>=', $year);
                  });
            })
            ->orderByRaw('CASE WHEN year = ? THEN 0 ELSE 1 END', [$year])
            ->get()
            ->unique('employee_id');
    }

    /**
     * Dapatkan ledger (riwayat transaksi) untuk 1 employee.
     */
    public function getLedger(Employee $employee, int $year, string $leaveType): Collection
    {
        return EmployeeLeaveBalanceTransaction::forAccount((int) $employee->user_id)
            ->with('leaveRequest:id,start_date,end_date,status')
            ->where('employee_id', $employee->id)
            ->where('leave_type', $leaveType)
            ->where('year', $year)
            ->orderBy('effective_date')
            ->orderBy('id')
            ->get();
    }
}
