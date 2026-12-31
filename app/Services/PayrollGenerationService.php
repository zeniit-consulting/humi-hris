<?php

namespace App\Services;

use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\EmployeeAllowance;
use App\Models\EmployeeDeduction;
use App\Models\PayrollRun;
use App\Models\PublicHoliday;
use App\Models\WorkShift;
use App\Support\PayrollCutoffPeriod;
use App\Support\TieredMinuteCalculator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class PayrollGenerationService
{
    /**
     * Determine the date range (start, end) for a given payroll period and company setting.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public function calculatePeriodDates(string $period, ?CompanySetting $setting, ?string $customStart = null, ?string $customEnd = null): array
    {
        return PayrollCutoffPeriod::resolvePeriodDatesForSetting(
            $period,
            $setting,
            $customStart,
            $customEnd,
        );
    }

    public function generateForPeriod(
        int $ownerId,
        string $period,
        ?int $generatedBy = null,
        bool $markAsDraft = true,
        bool $includeSubCompanyEmployees = true,
        array $excludedEmployeeIds = [],
        float $serviceFeeTotal = 0,
        ?string $customPeriodStart = null,
        ?string $customPeriodEnd = null,
        ?array $selectedEmployeeIds = null,
        string $batchPurpose = 'regular',
        ?int $runId = null,
    ): PayrollRun {
        $setting = CompanySetting::query()->where('user_id', $ownerId)->first();
        [$start, $end] = $this->calculatePeriodDates($period, $setting, $customPeriodStart, $customPeriodEnd);

        $run = null;
        $createdNewRun = false;

        try {
            $run = $runId ? PayrollRun::query()->where('user_id', $ownerId)->where('period', $period)->where('type', 'regular')->findOrFail($runId) : new PayrollRun;
            $createdNewRun = ! $run->exists;
            if ($run->exists && ($run->isReleased() || $run->is_saved || $run->is_locked)) {
                throw ValidationException::withMessages(['payroll' => 'Payroll terkunci atau sudah dirilis tidak dapat digenerate ulang.']);
            }
            if ($selectedEmployeeIds !== null && Employee::query()->where('user_id', $ownerId)->whereIn('id', $selectedEmployeeIds)->count() !== count(array_unique($selectedEmployeeIds))) {
                throw ValidationException::withMessages(['selected_employee_ids' => 'Pilihan karyawan tidak valid.']);
            }

            $effectiveBatchPurpose = $run->exists ? $run->batch_purpose : $batchPurpose;
            $run->fill([
                'user_id' => $ownerId, 'period' => $period, 'type' => 'regular',
                'batch_purpose' => $effectiveBatchPurpose,
                'selected_employee_ids' => $run->exists ? $run->selected_employee_ids : $selectedEmployeeIds,
                'period_start' => $start->toDateString(), 'period_end' => $end->toDateString(),
                'service_fee_total' => $effectiveBatchPurpose === 'additional' ? 0 : round(max($serviceFeeTotal, 0), 2),
                'generated_at' => now(), 'generated_by' => $generatedBy,
            ])->save();

            return $this->recalculateRun($run, $generatedBy, $markAsDraft, $includeSubCompanyEmployees, $excludedEmployeeIds);
        } catch (ValidationException $e) {
            $this->cleanupFailedNewRun($run, $createdNewRun);

            Log::warning('Payroll generation validation failed', [
                'owner_id' => $ownerId,
                'period' => $period,
                'run_id' => $runId,
                'batch_purpose' => $batchPurpose,
                'period_start' => $start->toDateString(),
                'period_end' => $end->toDateString(),
                'selected_employee_ids_count' => $selectedEmployeeIds !== null ? count($selectedEmployeeIds) : null,
                'exception' => $e::class,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            throw $e;
        } catch (\Throwable $e) {
            $this->cleanupFailedNewRun($run, $createdNewRun);

            Log::error('Payroll generation failed unexpectedly', [
                'owner_id' => $ownerId,
                'period' => $period,
                'run_id' => $runId,
                'batch_purpose' => $batchPurpose,
                'period_start' => $start->toDateString(),
                'period_end' => $end->toDateString(),
                'selected_employee_ids_count' => $selectedEmployeeIds !== null ? count($selectedEmployeeIds) : null,
                'exception' => $e::class,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            throw $e;
        }
    }

    private function cleanupFailedNewRun(?PayrollRun $run, bool $createdNewRun): void
    {
        if (! $createdNewRun || ! $run || ! $run->exists) {
            return;
        }

        try {
            $run->items()->delete();
            $run->delete();
        } catch (\Throwable) {
            // Never mask the original payroll generation exception.
        }
    }

    public function recalculateRun(
        PayrollRun $run,
        ?int $generatedBy = null,
        bool $markAsDraft = false,
        bool $includeSubCompanyEmployees = true,
        array $excludedEmployeeIds = [],
    ): PayrollRun {
        if ($run->isReleased() || $run->is_saved || $run->is_locked) {
            throw ValidationException::withMessages(['payroll' => 'Payroll terkunci atau sudah dirilis tidak dapat dihitung ulang.']);
        }
        $period = $run->period;
        $ownerId = (int) $run->user_id;
        $setting = CompanySetting::query()->where('user_id', $ownerId)->first();

        if ($run->period_start && $run->period_end) {
            $start = Carbon::parse($run->period_start)->startOfDay();
            $end = Carbon::parse($run->period_end)->endOfDay();
        } else {
            [$start, $end] = $this->calculatePeriodDates($period, $setting);
        }

        // Compute heavy payroll data OUTSIDE any database transaction so MySQL
        // does not hold row locks on users.id or payroll_runs.id during calculation.
        $items = $this->payrollItems($ownerId, $run, $start, $end, $includeSubCompanyEmployees, $excludedEmployeeIds);

        if ($run->selected_employee_ids !== null && $items->isEmpty()) {
            throw ValidationException::withMessages(['selected_employee_ids' => 'Tidak ada karyawan yang memenuhi pilihan batch. Karyawan yang sudah dibayar reguler dapat dipilih di batch tambahan.']);
        }

        $previous = $run->items()->get()->keyBy('employee_id');
        $adjustments = app(PayrollAdjustmentService::class);

        // Persist computed items in short chunked transactions to minimize lock duration.
        foreach ($items->chunk(25) as $chunk) {
            DB::transaction(function () use ($run, $chunk, $previous, $adjustments): void {
                foreach ($chunk as $data) {
                    $old = $previous->get($data['employee_id']);
                    $item = $run->items()->firstOrNew(['employee_id' => $data['employee_id']]);
                    $item->fill($data);
                    if ($old) {
                        if (array_key_exists('daily_allowance_manual_days', $old->calculation_basis ?? []) && isset($old->manual_overrides['proration_payable_days'])) {
                            $basis = $item->calculation_basis;
                            $basis['daily_allowance_manual_days'] = (int) $old->manual_overrides['proration_payable_days'];
                            $item->calculation_basis = $basis;
                        }
                        $item->forceFill([
                            'manual_overrides' => $old->manual_overrides,
                            'company_name' => $old->company_name ?: $item->company_name,
                            'company_identity' => $old->company_identity ?: $item->company_identity,
                            'company_details' => $old->company_name ? $old->company_details : $item->company_details,
                        ]);
                        if (! empty($old->manual_overrides['is_manual_entry'])) {
                            $item->forceFill([
                                'is_prorated' => false,
                                'proration_working_days' => 0,
                                'proration_payable_days' => 0,
                                'proration_factor' => 1.0,
                                'pph21_method' => 'none',
                                'denda_deduction' => 0,
                                'denda_breakdown' => [],
                                'kasbon_deduction' => 0,
                                'unpaid_leave_deduction' => 0,
                                'bpjs_kesehatan_company' => 0,
                                'bpjs_kesehatan_employee' => 0,
                                'bpjs_jkk_company' => 0,
                                'bpjs_jkm_company' => 0,
                                'bpjs_jht_company' => 0,
                                'bpjs_jht_employee' => 0,
                                'bpjs_jp_company' => 0,
                                'bpjs_jp_employee' => 0,
                                'bpjs_total_company' => 0,
                                'bpjs_total_employee' => 0,
                            ]);
                        }
                    }
                    if ($run->batch_purpose === 'additional') {
                        $adjustments->initializeAdditional($item);
                    }
                    $adjustments->apply($item, $old?->manual_overrides ?? []);
                    $item->save();
                }
            });
        }

        return DB::transaction(function () use ($run, $items, $start, $end, $generatedBy, $markAsDraft): PayrollRun {
            $run = PayrollRun::query()->lockForUpdate()->findOrFail($run->id);
            if ($run->isReleased() || $run->is_saved || $run->is_locked) {
                throw ValidationException::withMessages(['payroll' => 'Payroll terkunci atau sudah dirilis tidak dapat dihitung ulang.']);
            }
            $employeeIds = $items->pluck('employee_id')->all();
            $run->items()->whereNotIn('employee_id', $employeeIds)->delete();
            $run->update(['selected_employee_ids' => $employeeIds]);
            $savedItems = $run->items()->get();

            $run->update([
                'period_start' => $start->toDateString(),
                'period_end' => $end->toDateString(),
                'employees_count' => $savedItems->count(),
                'total_base_salary' => round((float) $savedItems->sum('base_salary'), 2),
                'total_allowances' => round((float) $savedItems->sum('allowances_total'), 2),
                'total_deductions' => round((float) $savedItems->sum('deductions_total'), 2),
                'total_net_salary' => round((float) $savedItems->sum('net_salary'), 2),
                'generated_at' => now(),
                'generated_by' => $generatedBy ?? $run->generated_by,
                ...($markAsDraft ? [
                    'status' => 'draft',
                    'is_saved' => false,
                    'saved_at' => null,
                    'saved_by' => null,
                    'released_at' => null,
                    'released_by' => null,
                ] : []),
            ]);

            return $run->refresh();
        });
    }

    public function generateThr(int $ownerId, string $referenceDate): PayrollRun
    {
        $ref = Carbon::parse($referenceDate);
        $period = $ref->format('Y-m');

        return DB::transaction(function () use ($ownerId, $ref, $period): PayrollRun {
            $existing = PayrollRun::query()->where('user_id', $ownerId)->where('period', $period)->where('type', 'thr')->first();
            if ($existing && ($existing->isReleased() || $existing->is_saved || $existing->is_locked)) {
                throw ValidationException::withMessages(['payroll' => 'THR sudah dirilis atau terkunci.']);
            }
            $run = PayrollRun::query()->updateOrCreate(
                ['user_id' => $ownerId, 'period' => $period, 'type' => 'thr'],
                [
                    'period_start' => $ref->copy()->startOfMonth()->toDateString(),
                    'period_end' => $ref->copy()->endOfMonth()->toDateString(),
                    'thr_reference_date' => $ref->toDateString(),
                    'generated_at' => now(),
                    'status' => 'draft',
                    'is_saved' => false,
                    'saved_at' => null,
                    'saved_by' => null,
                    'released_at' => null,
                    'released_by' => null,
                ]
            );

            $items = $this->thrItems($ownerId, $run, $ref);
            $run->items()->delete();
            if ($items->isNotEmpty()) {
                $run->items()->createMany($items->toArray());
            }

            $adjustments = app(PayrollAdjustmentService::class);
            foreach ($run->items()->with('employee')->get() as $item) {
                $employee = $item->employee;
                $item->pph21_method = $employee?->pph21_enabled ? $employee->pph21_method : 'none';
                $item->calculation_basis = ['ptkp_category' => $employee?->ptkp_category ?: 'TK/0'];
                $adjustments->calculateTax($item);
                $adjustments->itemTotals($item);
                $item->save();
            }
            $adjustments->refreshTotals($run);

            return $run->refresh();
        });
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function payrollItems(int $ownerId, PayrollRun $run, Carbon $start, Carbon $end, bool $includeSubCompanyEmployees = true, array $excludedEmployeeIds = []): Collection
    {
        $setting = CompanySetting::forAccount($ownerId)
            ->first();

        $employees = $this->employees($ownerId, $start, $end, $includeSubCompanyEmployees, $excludedEmployeeIds, $run->selected_employee_ids);
        if ($run->selected_employee_ids !== null) {
            $employees = $employees->whereIn('id', $run->selected_employee_ids);
        }
        if ($run->batch_purpose !== 'additional') {
            $existingManualEmployeeIds = $run->exists
                ? $run->items()
                    ->whereNotNull('manual_overrides')
                    ->get(['employee_id', 'manual_overrides'])
                    ->filter(fn ($item) => ! empty($item->manual_overrides['is_manual_entry']))
                    ->pluck('employee_id')
                    ->all()
                : [];

            $employees = $employees->filter(function (Employee $employee) use ($start, $existingManualEmployeeIds): bool {
                if (in_array($employee->id, $existingManualEmployeeIds, true)) {
                    return true;
                }

                if ($employee->offboarded_at && Carbon::parse($employee->offboarded_at)->toDateString() < $start->toDateString()) {
                    return false;
                }

                return true;
            });

            $alreadyPaid = \App\Models\PayrollItem::query()->where('user_id', $ownerId)
                ->whereHas('payrollRun', fn ($q) => $q->where('user_id', $ownerId)->where('period', $run->period)->where('type', 'regular')->where('batch_purpose', 'regular')->released())
                ->pluck('employee_id');
            $employees = $employees->whereNotIn('id', $alreadyPaid);
        }
        $religiousHolidaysByDate = PublicHoliday::forAccount($ownerId)
            ->when(! ($setting?->use_scheduled_daily_payroll ?? false), fn ($query) => $query->whereNotNull('religion'))
            ->where('date', '>=', $start->toDateString())
            ->where('date', '<', $end->copy()->addDay()->toDateString())
            ->get()
            ->groupBy(fn (PublicHoliday $holiday): string => $holiday->date->toDateString());

        $employeeIds = $employees->pluck('id')->map(fn ($id): int => (int) $id)->values()->all();
        $startDate = $start->toDateString();
        $endDate = $end->toDateString();
        $endNextDate = $end->copy()->addDay()->toDateString();

        // Batch-load deductions, work shifts, and quota early leave exemptions once
        // for the whole run to avoid per-employee / per-attendance N+1 queries.
        $deductionsByEmployee = $employeeIds !== []
            ? EmployeeDeduction::forAccount($ownerId)
                ->whereIn('employee_id', $employeeIds)
                ->where('deduction_date', '>=', $startDate)
                ->where('deduction_date', '<', $endNextDate)
                ->orderBy('deduction_date')
                ->orderBy('id')
                ->get()
                ->groupBy('employee_id')
            : collect();

        $workShifts = WorkShift::query()
            ->where('user_id', $ownerId)
            ->orderBy('id')
            ->get();

        $earlyLeaveExemptionsByEmployee = ($setting?->daily_allowance_half_pay_enabled && $employeeIds !== [])
            ? app(QuotaEarlyLeaveService::class)->exemptionsForEmployees($ownerId, $employeeIds, $startDate, $endDate)
            : [];

        $items = $employees
            ->map(fn (Employee $employee): array => $this->payrollItem(
                $ownerId,
                $run,
                $employee,
                $start,
                $end,
                $setting,
                $religiousHolidaysByDate,
                $deductionsByEmployee->get($employee->id, collect()),
                $workShifts,
                $earlyLeaveExemptionsByEmployee[(int) $employee->id] ?? [],
            ))
            ->values();

        return $this->applyServiceFee($items, $employees, (float) ($run->service_fee_total ?? 0));
    }

    /**
     * @param  list<int>  $excludedEmployeeIds
     * @param  list<int>|null  $selectedEmployeeIds
     * @return Collection<int, Employee>
     */
    private function employees(int $ownerId, Carbon $start, Carbon $end, bool $includeSubCompanyEmployees = true, array $excludedEmployeeIds = [], ?array $selectedEmployeeIds = null): Collection
    {
        $startDate = $start->toDateString();
        $endDate = $end->toDateString();
        $endNextDate = $end->copy()->addDay()->toDateString();

        return Employee::forAccount($ownerId)
            ->where('hire_date', '<', $endNextDate)
            ->where(function ($query) use ($ownerId, $startDate, $endDate, $selectedEmployeeIds): void {
                $query
                    ->where(function ($active): void {
                        $active->where('is_active', true)
                            ->whereIn('employment_status', ['active', 'probation', 'on_leave']);
                    })
                    ->orWhere(function ($resigned) use ($ownerId, $startDate, $endDate): void {
                        $resigned->where('employment_status', 'resigned')
                            ->where(function ($q) use ($ownerId, $startDate, $endDate): void {
                                $q->where(function ($offboarded) use ($startDate, $endDate): void {
                                    $offboarded->whereNotNull('offboarded_at')
                                        ->whereBetween('offboarded_at', [$startDate, $endDate]);
                                })
                                    ->orWhere(function ($withAtt) use ($ownerId, $startDate, $endDate): void {
                                        $withAtt->where(function ($o) use ($startDate): void {
                                            $o->whereNull('offboarded_at')
                                                ->orWhere('offboarded_at', '>=', $startDate);
                                        })->whereHas('attendances', function ($attQuery) use ($ownerId, $startDate, $endDate): void {
                                            $attQuery->forAccount($ownerId)
                                                ->whereBetween('attendance_date', [$startDate, $endDate])
                                                ->where(function ($att): void {
                                                    $att->whereNotNull('check_in_at')
                                                        ->orWhereIn('status', ['present', 'late', 'wfa']);
                                                });
                                        });
                                    });
                            });
                    });

                if (! empty($selectedEmployeeIds)) {
                    $query->orWhereIn('id', $selectedEmployeeIds);
                }
            })
            ->when(! $includeSubCompanyEmployees, fn ($query) => $query->whereNull('sub_company_id'))
            ->when($excludedEmployeeIds !== [], fn ($query) => $query->whereNotIn('id', $excludedEmployeeIds))
            ->with([
                'subCompany',
                'allowances' => function ($query) use ($ownerId, $startDate, $endDate): void {
                    $query
                        ->forAccount($ownerId)
                        ->where('is_active', true)
                        ->where(function ($builder) use ($endDate): void {
                            $builder->whereNull('effective_start_date')
                                ->orWhere('effective_start_date', '<=', $endDate);
                        })
                        ->where(function ($builder) use ($startDate): void {
                            $builder->whereNull('effective_end_date')
                                ->orWhere('effective_end_date', '>=', $startDate);
                        });
                },
                'overtimeRequests' => function ($query) use ($ownerId, $startDate, $endNextDate): void {
                    $query->forAccount($ownerId)
                        ->where('status', 'approved')
                        ->where('work_date', '>=', $startDate)
                        ->where('work_date', '<', $endNextDate);
                },
                'schedules' => function ($query) use ($ownerId, $startDate, $endNextDate): void {
                    $query->forAccount($ownerId)
                        ->where('work_date', '>=', $startDate)
                        ->where('work_date', '<', $endNextDate);
                },
                'attendances' => function ($query) use ($ownerId, $startDate, $endNextDate): void {
                    $query->withoutGlobalScope('account_owner')
                        ->where(fn ($q) => $q->where('user_id', $ownerId)->orWhereNull('user_id'))
                        ->where('attendance_date', '>=', $startDate)
                        ->where('attendance_date', '<', $endNextDate);
                },
                'leaveRequests' => function ($query) use ($ownerId, $startDate, $endNextDate): void {
                    $query->forAccount($ownerId)
                        ->where('status', 'approved')
                        ->where('start_date', '<', $endNextDate)
                        ->where('end_date', '>=', $startDate);
                },
            ])
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $items
     * @param  Collection<int, Employee>  $employees
     * @return Collection<int, array<string, mixed>>
     */
    private function applyServiceFee(Collection $items, Collection $employees, float $serviceFeeTotal): Collection
    {
        $serviceFeeCents = (int) round(max($serviceFeeTotal, 0) * 100);
        $eligibleEmployees = $employees
            ->filter(fn (Employee $employee): bool => (float) $employee->service_fee_points > 0)
            ->values();
        $totalPoints = (float) $eligibleEmployees->sum('service_fee_points');

        if ($serviceFeeCents === 0 || $totalPoints <= 0) {
            return $items;
        }

        $allocatedCents = 0;
        $shares = [];
        foreach ($eligibleEmployees as $index => $employee) {
            $isLast = $index === $eligibleEmployees->count() - 1;
            $share = $isLast
                ? $serviceFeeCents - $allocatedCents
                : (int) floor($serviceFeeCents * ((float) $employee->service_fee_points / $totalPoints));
            $shares[$employee->id] = $share / 100;
            $allocatedCents += $share;
        }

        return $items->map(function (array $item) use ($shares): array {
            $serviceFeeShare = (float) ($shares[$item['employee_id']] ?? 0);
            if ($serviceFeeShare <= 0) {
                return $item;
            }

            $bonusBreakdown = $item['bonus_breakdown'];
            $bonusBreakdown['Service Fee'] = $serviceFeeShare;
            $item['bonus_breakdown'] = $bonusBreakdown;
            $item['allowances_total'] = round((float) $item['allowances_total'] + $serviceFeeShare, 2);
            $item['net_salary'] = round((float) $item['net_salary'] + $serviceFeeShare, 2);

            return $item;
        });
    }

    /**
     * @param  Collection<string, Collection<int, PublicHoliday>>|null  $religiousHolidaysByDate
     * @return array<string, mixed>
     */
    private function payrollItem(
        int $ownerId,
        PayrollRun $run,
        Employee $employee,
        Carbon $start,
        Carbon $end,
        ?CompanySetting $setting,
        ?Collection $religiousHolidaysByDate = null,
        ?Collection $preloadedDeductions = null,
        ?Collection $preloadedWorkShifts = null,
        ?array $preloadedEarlyLeaveExemptions = null,
    ): array {
        $monthlyBaseSalary = (float) ($employee->base_salary ?? 0);
        [$prorationFactor, $workingDays, $payableDays] = $this->prorationDetails($employee, $start, $end, $setting);
        $activeWorkingDays = $setting ? $setting->resolveActiveWorkingDays($start, $end, $employee) : 22;

        $scheduledScheme = \App\Support\ScheduledPayrollRules::enabled($setting, $employee);
        $qualifyingHolidayDates = $scheduledScheme ? [] : $this->qualifyingReligiousHolidayDates($employee, $religiousHolidaysByDate);

        $isDailyWorker = $employee->employment_type === 'DW';
        $dailyWage = (float) ($employee->daily_wage ?? 0);
        // Daily workers attending on an explicit matching religious holiday are paid via overtime, not normal daily wage.
        $paidAttendanceDays = $isDailyWorker
            ? $employee->attendances
                ->whereIn('status', ['present', 'late', 'wfa'])
                ->unique('attendance_date')
                ->filter(fn ($att): bool => ! isset($qualifyingHolidayDates[$att->attendance_date?->toDateString() ?? '']))
                ->count()
            : 0;
        $baseSalary = $isDailyWorker
            ? round($dailyWage * $paidAttendanceDays, 2)
            : round($monthlyBaseSalary * $prorationFactor, 2);

        $isWhitelisted = (bool) ($employee->is_whitelisted ?? false);
        $earlyLeaveExemptions = $setting?->daily_allowance_half_pay_enabled && ! $isWhitelisted
            ? ($preloadedEarlyLeaveExemptions ?? app(QuotaEarlyLeaveService::class)->exemptionsForPeriod($ownerId, (int) $employee->id, $start->toDateString(), $end->toDateString()))
            : [];
        $unrecordedCutoffDates = $isWhitelisted
            ? []
            : $this->unrecordedAttendanceCutoffDates($employee, $start, $end, $setting);
        $attendanceSummary = $this->summarizeAttendanceForPeriod($employee, $start, $end, $setting, $unrecordedCutoffDates);
        $validAttendanceLookup = array_fill_keys($attendanceSummary['valid_dates'], true);

        $holidayBonus = [];
        $schemeDays = null;
        if ($scheduledScheme) {
            [$employmentStart, $employmentEnd] = $this->employmentBounds($employee, $start, $end);
            $nationalDates = ($religiousHolidaysByDate ?? collect())->filter(fn ($rows) => $rows->contains(fn ($holiday) => $holiday->is_national_holiday && $holiday->holiday_type === 'national'))->keys()->all();
            $schemeDays = \App\Support\ScheduledPayrollRules::days($employee, $employmentStart, $employmentEnd, $attendanceSummary, array_fill_keys($nationalDates, true));
            $workingDays = $activeWorkingDays = 26;
            $payableDays = $schemeDays['payable_days'];
            $prorationFactor = $payableDays / 26;
            $baseSalary = round($monthlyBaseSalary * $prorationFactor, 2);
            $validAttendanceLookup = $schemeDays['worked_dates'];
            foreach ($schemeDays['holiday_dates'] as $date) {
                $extra = $monthlyBaseSalary / 26;
                foreach ($employee->allowances as $allowance) {
                    if (EmployeeAllowance::normalizeCalculationType($allowance->calculation_type) === 'daily' && $this->eligibleDailyAllowanceDays($allowance, $employmentStart, $employmentEnd, [$date => true]) > 0) {
                        $extra += (float) $allowance->amount;
                    }
                }
                $holidayBonus['Bonus Kerja Hari Libur Nasional ('.$date.')'] = round($extra, 2);
            }
            $unrecordedCutoffDates = [];
        }

        $unpaidLeaveDays = $scheduledScheme ? 0 : $this->unpaidLeaveDays($employee, $start, $end);
        $monthlyAllowanceAbsenceDays = $scheduledScheme ? 0 : $attendanceSummary['alpha_days'] + $unpaidLeaveDays;
        $monthlyAllowanceFactor = max(0.0, $prorationFactor - ($monthlyAllowanceAbsenceDays / $activeWorkingDays));

        $allowanceResult = $this->resolveAllowanceBreakdown(
            $employee,
            $start,
            $end,
            $monthlyAllowanceFactor,
            $setting,
            $validAttendanceLookup,
            $earlyLeaveExemptions,
        );
        $allowanceGrouped = collect($allowanceResult['breakdown']);
        $allowancesTotal = $allowanceResult['total'] + array_sum($holidayBonus);
        $monthlyAllowancesNominal = $allowanceResult['monthly_total_nominal'];

        $unpaidLeaveDeduction = round(
            $isDailyWorker ? 0 : ($monthlyBaseSalary / $activeWorkingDays) * $unpaidLeaveDays,
            2,
        );

        // Overtime calculation (approved requests + any worked matching religious holiday attendances)
        $eventOvertimePay = (float) $employee->overtimeRequests->where('is_event', true)->sum('event_nominal');
        [$overtimeHours, $regularOvertimePay] = $this->calculateRegularOvertime(
            $employee,
            $qualifyingHolidayDates,
            $setting,
            $monthlyBaseSalary,
            $isDailyWorker,
            $dailyWage,
            $activeWorkingDays,
            array_fill_keys($schemeDays['holiday_dates'] ?? [], true),
        );
        $overtimePay = round($eventOvertimePay + $regularOvertimePay, 2);

        // BPJS calculation: applies when company has BPJS enabled and employee has bpjs active and configured
        $bpjsWageBase = $monthlyBaseSalary + $monthlyAllowancesNominal;
        $hasBpjsKes = (bool) ($setting?->bpjs_kesehatan_enabled ?? false)
            && (bool) ($employee->bpjs_kesehatan_enabled ?? false)
            && (! empty($employee->bpjs_kesehatan_number) || $employee->bpjs_kesehatan_enabled === true && ($setting?->bpjs_kesehatan_enabled ?? false));
        $hasBpjsTk = (bool) ($setting?->bpjs_ketenagakerjaan_enabled ?? false)
            && (bool) ($employee->bpjs_ketenagakerjaan_enabled ?? false);

        $empBpjsJkk = (bool) ($setting?->bpjs_jkk_enabled ?? true) && (bool) ($employee->bpjs_jkk_enabled ?? true);
        $empBpjsJkm = (bool) ($setting?->bpjs_jkm_enabled ?? true) && (bool) ($employee->bpjs_jkm_enabled ?? true);
        $empBpjsJht = (bool) ($setting?->bpjs_jht_enabled ?? true) && (bool) ($employee->bpjs_jht_enabled ?? true);
        $empBpjsJp = (bool) ($setting?->bpjs_jp_enabled ?? true) && (bool) ($employee->bpjs_jp_enabled ?? false);

        // Private insurance: check employee level or fallback to company setting if enabled for employee
        $hasPrivateInsurance = (bool) ($employee->private_insurance_enabled ?? false)
            || ((bool) ($setting?->private_insurance_enabled ?? false) && (float) ($setting?->private_insurance_nominal ?? 0) > 0 && $employee->private_insurance_enabled !== false);
        $privateInsuranceNominal = (float) ($employee->private_insurance_nominal ?? 0);
        if ($privateInsuranceNominal <= 0 && $hasPrivateInsurance && (float) ($setting?->private_insurance_nominal ?? 0) > 0) {
            $privateInsuranceNominal = (float) ($setting?->private_insurance_nominal ?? 0);
        }
        $privateInsuranceName = $employee->private_insurance_name
            ?: ($setting?->private_insurance_name ?: 'Asuransi Swasta');

        $isBpjsKesActive = (bool) ($setting?->bpjs_kesehatan_enabled ?? false)
            && (bool) ($employee->bpjs_kesehatan_enabled ?? false);
        $bpjsKesClass = $isBpjsKesActive
            ? ($employee->bpjs_kesehatan_class ?: ($setting?->bpjs_kesehatan_default_class ?: 'I'))
            : null;

        // salary_type: 'gross' (default) atau 'net'
        $salaryType = (string) ($employee->salary_type ?? 'gross');
        $isNetSalary = $salaryType === 'net';

        // Gaji yang dilaporkan ke BPJS Kesehatan (bisa berbeda dari upah aktual)
        $kesReportedWage = ($employee->bpjs_kesehatan_reported_wage !== null
            && (float) $employee->bpjs_kesehatan_reported_wage > 0)
            ? (float) $employee->bpjs_kesehatan_reported_wage
            : null;

        $bpjs = \App\Support\BpjsCalculator::calculate(
            calculationBase: $bpjsWageBase,
            bpjsKesEnabled: (bool) ($setting?->bpjs_kesehatan_enabled ?? false),
            bpjsTkEnabled: (bool) ($setting?->bpjs_ketenagakerjaan_enabled ?? false),
            empBpjsKesEnabled: (bool) ($employee->bpjs_kesehatan_enabled ?? false),
            empBpjsTkEnabled: (bool) ($employee->bpjs_ketenagakerjaan_enabled ?? false),
            empBpjsJpEnabled: $empBpjsJp,
            jkkRate: (float) ($setting?->bpjs_jkk_rate ?? 0.240),
            kesWageCap: (float) ($setting?->bpjs_kesehatan_wage_cap ?? 12_000_000),
            jpWageCap: (float) ($setting?->bpjs_jp_wage_cap ?? 11_086_300),
            empBpjsJkkEnabled: $empBpjsJkk,
            empBpjsJkmEnabled: $empBpjsJkm,
            empBpjsJhtEnabled: $empBpjsJht,
            privateInsuranceEnabled: $hasPrivateInsurance,
            privateInsuranceNominal: $privateInsuranceNominal,
            isNetSalary: $isNetSalary,
            kesCalculationBase: $kesReportedWage,
        );

        // PPh 21 Calculation
        $isPph21Active = (bool) ($employee->pph21_enabled ?? ($employee->pph21_method !== 'none'));
        if (! $isPph21Active || $employee->pph21_method === 'none') {
            $pph21Method = 'none';
            $pph21Rate = 0.0;
            $pph21Allowance = 0.0;
            $pph21Deduction = 0.0;
            $pph21CompanyBorne = 0.0;
        } elseif (in_array($employee->pph21_method, ['ter_bulanan', 'ter_bulanan_net', 'ter_bulanan_gross_up'], true)) {
            $pph21Method = (string) $employee->pph21_method;

            // Taxable Gross Income for TER Bulanan:
            // Base salary (prorated if applicable) + Allowances + Overtime + Taxable company benefits
            // (BPJS JKK, JKM, BPJS Kes perusahaan, plus employee BPJS portions borne by company when salary_type = 'net')
            $taxableBenefits = round((float) ($bpjs['taxable_additions'] ?? 0), 2);
            $taxableGross = round($baseSalary + $allowancesTotal + $overtimePay + $taxableBenefits, 2);

            $terCalculator = app(Pph21TerCalculatorService::class);
            $ptkpCategory = (string) ($employee->ptkp_category ?: 'TK/0');
            $terResult = $terCalculator->calculateMonthly($ptkpCategory, $taxableGross, $pph21Method);

            $pph21Rate = (float) $terResult['tax_rate_percent'];
            $pph21Allowance = (float) $terResult['allowance'];
            $pph21Deduction = (float) $terResult['deduction'];
            $pph21CompanyBorne = (float) $terResult['company_borne'];
        } elseif ($employee->pph21_method === 'ter_harian') {
            $pph21Method = 'ter_harian';
            if ($isDailyWorker && $paidAttendanceDays > 0 && $dailyWage > 0) {
                $terCalculator = app(Pph21TerCalculatorService::class);
                $dailyResult = $terCalculator->calculateDaily($dailyWage, $paidAttendanceDays);
                $pph21Rate = (float) $dailyResult['tax_rate_percent'];
                $pph21Allowance = 0.0;
                $pph21Deduction = (float) $dailyResult['tax_amount'];
                $pph21CompanyBorne = 0.0;
            } else {
                $pph21Rate = round((float) ($employee->pph21_rate ?? 0), 2);
                $monthlyTax = round($pph21Rate, 2);
                [$pph21Allowance, $pph21Deduction, $pph21CompanyBorne] = $this->pph21Amounts($pph21Method, $monthlyTax);
            }
        } else {
            $pph21Method = (string) ($employee->pph21_method ?? 'gross');
            $pph21Rate = round((float) ($employee->pph21_rate ?? 0), 2);
            $monthlyTax = round($pph21Rate, 2);

            [$pph21Allowance, $pph21Deduction, $pph21CompanyBorne] = $this->pph21Amounts(
                $pph21Method,
                $monthlyTax,
            );
        }

        $deductionPool = $preloadedDeductions ?? EmployeeDeduction::forAccount($ownerId)
            ->where('employee_id', $employee->id)
            ->where('deduction_date', '>=', $start->toDateString())
            ->where('deduction_date', '<', $end->copy()->addDay()->toDateString())
            ->orderBy('deduction_date')
            ->orderBy('id')
            ->get();

        $kasbonInstallments = $deductionPool
            ->where('type', 'kasbon')
            ->filter(fn ($row): bool => ($row->status ?? 'approved') === 'approved')
            ->values();
        $kasbonDeduction = round((float) $kasbonInstallments->sum('amount'), 2);

        if ($isWhitelisted) {
            $manualDendaDeduction = 0.0;
            $manualBreakdownItems = [];
            $attendanceLateDeduction = 0.0;
            $lateBreakdownItems = [];
            $attendanceEarlyLeaveDeduction = 0.0;
            $earlyLeaveBreakdownItems = [];
            $unrecordedCutoffDates = [];
            $unrecordedCutoffDeduction = 0.0;
            $unrecordedBreakdownItems = [];
            $dendaBreakdown = [];
        } else {
            $manualDendas = $deductionPool->where('type', 'denda')->values();

            $manualDendaDeduction = round((float) $manualDendas->sum('amount'), 2);
            $manualBreakdownItems = $manualDendas->map(function ($denda) use ($start): array {
                return [
                    'id' => 'manual_'.$denda->id,
                    'type' => 'manual_denda',
                    'type_label' => 'Denda Manual',
                    'reference_id' => $denda->id,
                    'date' => $denda->deduction_date?->toDateString() ?? $start->toDateString(),
                    'title' => 'Denda Manual',
                    'description' => ! empty($denda->notes) ? $denda->notes : 'Potongan denda manual',
                    'amount' => round((float) $denda->amount, 2),
                    'is_reverted' => false,
                ];
            })->values()->all();

            $statusService = app(\App\Services\AttendanceStatusService::class);
            [$employmentStart, $employmentEnd] = $this->employmentBounds($employee, $start, $end);
            $employmentStartDate = $employmentStart->toDateString();
            $employmentEndDate = $employmentEnd->toDateString();

            $schedulesByDate = $employee->relationLoaded('schedules')
                ? $employee->schedules->keyBy(fn ($s): string => $s->work_date?->toDateString() ?? '')
                : collect();
            $shiftLookup = $preloadedWorkShifts !== null
                ? [
                    'by_code' => $preloadedWorkShifts->filter(fn (WorkShift $s): bool => ! empty($s->code))->keyBy(fn (WorkShift $s): string => mb_strtolower(trim((string) $s->code))),
                    'by_name' => $preloadedWorkShifts->filter(fn (WorkShift $s): bool => ! empty($s->name))->keyBy(fn (WorkShift $s): string => mb_strtolower(trim((string) $s->name))),
                    'by_id' => $preloadedWorkShifts->keyBy('id'),
                    'day_off' => $preloadedWorkShifts->first(fn (WorkShift $s): bool => (bool) $s->is_day_off),
                    'active' => $preloadedWorkShifts->filter(fn (WorkShift $s): bool => ! (bool) $s->is_day_off)->values(),
                    'active_with_start' => $preloadedWorkShifts->filter(fn (WorkShift $s): bool => ! (bool) $s->is_day_off && ! empty($s->start_time))->values(),
                ]
                : null;

            $attendanceLateDeduction = 0.0;
            $lateBreakdownItems = [];
            $attendanceEarlyLeaveDeduction = 0.0;
            $earlyLeaveBreakdownItems = [];
            $halfDayDates = [];
            foreach ($employee->attendances as $att) {
                $attDateStr = $att->attendance_date?->toDateString() ?? '';
                if ($attDateStr !== '' && ($attDateStr < $employmentStartDate || $attDateStr > $employmentEndDate)) {
                    continue;
                }

                $att->setRelation('employee', $employee);
                $resolvedShift = $shiftLookup !== null
                    ? $this->resolveShiftFromLoaded($att, $ownerId, $schedulesByDate, $shiftLookup)
                    : null;

                $penalty = $statusService->calculateLatePenaltyForAttendance(
                    $att,
                    $setting,
                    $employee,
                    shift: $resolvedShift,
                    syncAttendanceRecord: true,
                    activeWorkingDays: $activeWorkingDays,
                );
                $earlyPenalty = $statusService->calculateEarlyLeavePenaltyForAttendance(
                    $att,
                    $setting,
                    shift: $resolvedShift,
                    syncAttendanceRecord: true,
                    employee: $employee,
                );
                $lateHalfDay = (int) ($att->late_minutes ?? 0) > (float) ($setting?->daily_allowance_late_hours ?? 2) * 60;
                $earlyExempt = $earlyLeaveExemptions[$attDateStr] ?? 0;
                $earlyHalfDay = max(0, (int) ($att->early_leave_minutes ?? 0) - $earlyExempt) > (float) ($setting?->daily_allowance_early_hours ?? 2) * 60;
                if ($setting?->daily_allowance_half_pay_enabled && ! $isWhitelisted
                    && isset($validAttendanceLookup[$attDateStr]) && ($lateHalfDay || $earlyHalfDay)) {
                    if (! isset($halfDayDates[$attDateStr])) {
                        $halfDayDates[$attDateStr] = true;
                        $halfDayPenalty = round(($isDailyWorker ? $dailyWage : $monthlyBaseSalary / $activeWorkingDays) * 0.5, 2);
                        $attendanceLateDeduction += $halfDayPenalty;
                        $lateBreakdownItems[] = [
                            'id' => 'half_day_'.$att->id, 'type' => 'late_attendance',
                            'type_label' => 'Potongan Gapok Setengah Hari', 'reference_id' => $att->id,
                            'date' => $attDateStr, 'title' => 'Potongan Gapok Setengah Hari',
                            'description' => $lateHalfDay && $earlyHalfDay ? 'Terlambat dan pulang awal melewati ambang (dihitung sekali)'
                                : ($lateHalfDay ? 'Terlambat melewati ambang setengah hari' : 'Pulang awal melewati ambang setengah hari'),
                            'amount' => $halfDayPenalty, 'is_reverted' => false, 'is_half_day' => true,
                        ];
                    }

                    continue;
                }
                if ($penalty > 0) {
                    $attendanceLateDeduction += $penalty;
                    $dateStr = $att->attendance_date?->toDateString() ?? '';
                    $lateMin = (int) ($att->late_minutes ?? 0);
                    $desc = $lateMin > 0 ? "Terlambat {$lateMin} menit" : 'Terlambat presensi';
                    $isHalfDay = (bool) ($att->is_half_day ?? false);
                    if ($isHalfDay) {
                        $desc .= ' (Setengah hari)';
                    }
                    $lateBreakdownItems[] = [
                        'id' => 'late_'.$att->id,
                        'type' => 'late_attendance',
                        'type_label' => $isHalfDay ? 'Keterlambatan (Potong Setengah Hari)' : 'Keterlambatan Presensi',
                        'reference_id' => $att->id,
                        'date' => $dateStr,
                        'title' => $isHalfDay ? 'Potongan Setengah Hari (Terlambat)' : 'Denda Keterlambatan',
                        'description' => $desc,
                        'amount' => round($penalty, 2),
                        'is_reverted' => false,
                        'is_half_day' => $isHalfDay,
                    ];
                }

                if ($earlyPenalty > 0) {
                    $attendanceEarlyLeaveDeduction += $earlyPenalty;
                    $dateStr = $att->attendance_date?->toDateString() ?? '';
                    $earlyMin = (int) ($att->early_leave_minutes ?? 0);
                    $earlyLeaveBreakdownItems[] = [
                        'id' => 'early_'.$att->id,
                        'type' => 'early_leave_attendance',
                        'type_label' => 'Pulang Mendahului',
                        'reference_id' => $att->id,
                        'date' => $dateStr,
                        'title' => 'Denda Pulang Mendahului',
                        'description' => $earlyMin > 0 ? "Pulang lebih awal {$earlyMin} menit" : 'Pulang mendahului jam kerja',
                        'amount' => round($earlyPenalty, 2),
                        'is_reverted' => false,
                    ];
                }
            }
            $attendanceLateDeduction = round($attendanceLateDeduction, 2);
            $attendanceEarlyLeaveDeduction = round($attendanceEarlyLeaveDeduction, 2);

            // Jika karyawan tidak clock in dan clock out sampai batas cutoff maka berlaku potongan Alpha senilai prorate 1 hari kerja
            // Monthly allowances already exclude alpha days in the earnings breakdown.
            $alphaDailyProrateRate = round($monthlyBaseSalary / $activeWorkingDays, 2);
            $unrecordedCutoffDeduction = round(count($unrecordedCutoffDates) * $alphaDailyProrateRate, 2);
            $unrecordedBreakdownItems = [];
            foreach ($unrecordedCutoffDates as $missingDate) {
                $unrecordedBreakdownItems[] = [
                    'id' => 'unrecorded_'.$missingDate,
                    'type' => 'unrecorded_cutoff',
                    'type_label' => 'Potongan Alpha',
                    'reference_id' => null,
                    'date' => $missingDate,
                    'title' => 'Potongan Alpha (Tidak Absen Sampai Cutoff)',
                    'description' => 'Potongan Alpha 1 hari kerja (prorata)',
                    'amount' => $alphaDailyProrateRate,
                    'is_reverted' => false,
                ];
            }

            $dendaBreakdown = array_merge($lateBreakdownItems, $earlyLeaveBreakdownItems, $unrecordedBreakdownItems, $manualBreakdownItems);
        }

        if ($setting?->daily_allowance_half_pay_enabled && ! $isWhitelisted) {
            // Attendance penalty evaluation above may refresh minute totals from the assigned shift.
            $allowanceResult = $this->resolveAllowanceBreakdown($employee, $start, $end, $monthlyAllowanceFactor, $setting, $validAttendanceLookup, $earlyLeaveExemptions);
            $allowanceGrouped = collect($allowanceResult['breakdown']);
            $allowancesTotal = $allowanceResult['total'] + array_sum($holidayBonus);
        }
        $manualDeductionBreakdown = [];
        $otherDeductions = $deductionPool
            ->reject(fn ($d): bool => in_array($d->type, ['kasbon', 'denda'], true))
            ->values();

        foreach ($otherDeductions as $otherDeduction) {
            $label = ! empty($otherDeduction->notes) ? $otherDeduction->notes : ucfirst(str_replace('_', ' ', $otherDeduction->type));
            $manualDeductionBreakdown[$label] = round(($manualDeductionBreakdown[$label] ?? 0) + (float) $otherDeduction->amount, 2);
        }
        $dailyAllowanceDeductions = [];
        foreach ($allowanceResult['daily_details'] as $name => $detail) {
            if ((float) ($detail['half_pay_deduction'] ?? 0) > 0) {
                $label = \App\Support\PayrollLabel::halfPayDeduction($name);
                $dailyAllowanceDeductions[$label] = (float) $detail['half_pay_deduction'];
                $manualDeductionBreakdown[$label] = (float) ($manualDeductionBreakdown[$label] ?? 0) + $dailyAllowanceDeductions[$label];
            }
        }
        $manualDeductionTotal = round(collect($manualDeductionBreakdown)->sum(), 2);

        $dendaDeduction = round($manualDendaDeduction + $attendanceLateDeduction + $attendanceEarlyLeaveDeduction + $unrecordedCutoffDeduction, 2);
        $deductionsTotal = round(
            $kasbonDeduction + $dendaDeduction + $unpaidLeaveDeduction + $pph21Deduction + $manualDeductionTotal + $bpjs['bpjs_total_employee'],
            2
        );

        // BPJS Perusahaan dan Tunjangan PPH dikategorikan sebagai benefit, tidak dihitung ke dalam gaji
        $takeHomePayDeductions = round(
            $kasbonDeduction + $dendaDeduction + $unpaidLeaveDeduction + (in_array($pph21Method, ['gross_up', 'ter_bulanan_gross_up'], true) ? 0 : $pph21Deduction) + $manualDeductionTotal + $bpjs['bpjs_total_employee'],
            2
        );
        $companySavingEnabled = (bool) ($setting?->company_saving_enabled ?? false);
        $companySavingDeduction = $companySavingEnabled ? round(max((float) ($setting?->company_saving_employee_amount ?? 0), 0), 2) : 0.0;
        $companySavingBenefit = $companySavingEnabled ? round(max((float) ($setting?->company_saving_company_amount ?? 0), 0), 2) : 0.0;
        $deductionsTotal = round($deductionsTotal + $companySavingDeduction, 2);
        $takeHomePayDeductions = round($takeHomePayDeductions + $companySavingDeduction, 2);

        $netSalary = round(max(($baseSalary + $allowancesTotal + $overtimePay) - $takeHomePayDeductions, 0), 2);

        return [
            'user_id' => $ownerId,
            'payroll_run_id' => $run->id,
            'employee_id' => $employee->id,
            'company_identity' => ['owner_id' => $ownerId, 'sub_company_id' => $employee->sub_company_id],
            'company_name' => $employee->subCompany?->name ?: ($setting?->name ?: 'Perusahaan'),
            'company_details' => $employee->subCompany ? $employee->subCompany->address : $setting?->details,
            'calculation_basis' => [
                'base_salary' => $monthlyBaseSalary,
                'fixed_allowances' => $allowanceResult['monthly_basis'],
                'daily_allowances' => $allowanceResult['daily_breakdown'],
                'daily_allowance_details' => $allowanceResult['daily_details'],
                'daily_allowance_deductions' => $dailyAllowanceDeductions,
                'kasbon_installments' => $kasbonInstallments
                    ->map(fn ($row): array => [
                        'id' => $row->id,
                        'amount' => $row->amount,
                        'installment_number' => $row->installment_number,
                        'installment_count' => $row->installment_count,
                    ])
                    ->all(),
                'monthly' => ! $isDailyWorker,
                'scheduled_daily_payroll' => $scheduledScheme,
                'generated_payable_days' => $payableDays,
                'tax_paid_days' => $paidAttendanceDays,
                'ptkp_category' => $employee->ptkp_category ?: 'TK/0',
                'unpaid_days' => $unpaidLeaveDays,
                'monthly_allowance_absence_days' => $monthlyAllowanceAbsenceDays,
                'valid_attendance_days' => $attendanceSummary['valid_days'],
                'valid_attendance_dates' => $attendanceSummary['valid_dates'],
                'alpha_days' => $attendanceSummary['alpha_days'],
                'alpha_dates' => $attendanceSummary['alpha_dates'],
                'has_alpha' => $attendanceSummary['has_alpha'],
                'expected_working_days' => $attendanceSummary['expected_working_days'],
                'leave_days' => $attendanceSummary['leave_days'],
            ],
            'base_salary' => $baseSalary,
            'allowances_total' => $allowancesTotal,
            'is_prorated' => $prorationFactor < 1,
            'proration_working_days' => $workingDays,
            'proration_payable_days' => $payableDays,
            'proration_factor' => round($prorationFactor, 6),
            'overtime_hours' => $overtimeHours,
            'overtime_pay' => $overtimePay,
            'pph21_method' => $pph21Method,
            'salary_type' => $salaryType,
            'pph21_rate' => $pph21Rate,
            'pph21_allowance' => $pph21Allowance,
            'pph21_deduction' => $pph21Deduction,
            'pph21_company_borne' => $pph21CompanyBorne,
            'bpjs_kesehatan_company' => $bpjs['bpjs_kesehatan_company'],
            'bpjs_kesehatan_employee' => $bpjs['bpjs_kesehatan_employee'],
            'bpjs_kesehatan_class' => $bpjsKesClass,
            'bpjs_kesehatan_reported_wage' => $kesReportedWage,
            'bpjs_jkk_company' => $bpjs['bpjs_jkk_company'],
            'bpjs_jkm_company' => $bpjs['bpjs_jkm_company'],
            'bpjs_jht_company' => $bpjs['bpjs_jht_company'],
            'bpjs_jht_employee' => $bpjs['bpjs_jht_employee'],
            'bpjs_jp_company' => $bpjs['bpjs_jp_company'],
            'bpjs_jp_employee' => $bpjs['bpjs_jp_employee'],
            'bpjs_total_company' => $bpjs['bpjs_total_company'],
            'bpjs_total_employee' => $bpjs['bpjs_total_employee'],
            'private_insurance_name' => $hasPrivateInsurance ? $privateInsuranceName : null,
            'private_insurance_nominal' => $hasPrivateInsurance ? $privateInsuranceNominal : 0.0,
            'kasbon_deduction' => $kasbonDeduction,
            'denda_deduction' => $dendaDeduction,
            'denda_breakdown' => $dendaBreakdown,
            'unpaid_leave_deduction' => $unpaidLeaveDeduction,
            'manual_deduction_total' => $manualDeductionTotal,
            'manual_deduction_breakdown' => $manualDeductionBreakdown,
            'company_saving_deduction' => $companySavingDeduction,
            'company_saving_benefit' => $companySavingBenefit,
            'deductions_total' => $deductionsTotal,
            'net_salary' => $netSalary,
            'allowance_breakdown' => $allowanceGrouped->toArray(),
            'variable_allowance_breakdown' => [],
            'bonus_breakdown' => $holidayBonus,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function employmentBounds(Employee $employee, Carbon $start, Carbon $end): array
    {
        $employmentStart = $employee->hire_date && $employee->hire_date->greaterThan($start)
            ? Carbon::parse($employee->hire_date)->startOfDay()
            : $start->copy()->startOfDay();
        $employmentEnd = $employee->offboarded_at && $employee->offboarded_at->lessThan($end)
            ? Carbon::parse($employee->offboarded_at)->startOfDay()
            : $end->copy()->startOfDay();

        return [$employmentStart, $employmentEnd];
    }

    /**
     * @return array{0: float, 1: int, 2: int}
     */
    private function prorationDetails(Employee $employee, Carbon $start, Carbon $end, ?CompanySetting $setting = null): array
    {
        $workingDays = $setting?->resolveActiveWorkingDays($start, $end, $employee) ?? 22;
        [$employmentStart, $employmentEnd] = $this->employmentBounds($employee, $start, $end);

        if ($employmentStart->greaterThan($employmentEnd)) {
            return [0.0, $workingDays, 0];
        }

        $schedules = $employee->schedules->keyBy(
            fn ($schedule): string => $schedule->work_date->toDateString()
        );
        $scheduledDays = 0;
        $workingDaysType = $setting?->working_days_type ?? 'fixed';

        for ($date = $start->copy(); $date->lte($end); $date = $date->addDay()) {
            $schedule = $schedules->get($date->toDateString());
            if ($workingDaysType === '6_days') {
                $isWorkingDay = $schedule ? ! $schedule->is_day_off : ($date->dayOfWeekIso <= 6);
            } else {
                $isWorkingDay = $schedule ? ! $schedule->is_day_off : $date->isWeekday();
            }

            if (! $isWorkingDay) {
                continue;
            }

            if ($date->betweenIncluded($employmentStart, $employmentEnd)) {
                $scheduledDays++;
            }
        }

        $startStr = $start->toDateString();
        $endStr = $end->toDateString();

        // 1. Absensi aktual dalam periode penggajian (minimal sudah clock in atau berstatus hadir/wfa/on_leave)
        // Abaikan absensi di luar masa aktif kerja karyawan (misal absensi setelah offboarded_at)
        $attendanceDates = $employee->attendances
            ->filter(function ($att) use ($startStr, $endStr, $employmentStart, $employmentEnd): bool {
                $attDate = $att->attendance_date ? Carbon::parse($att->attendance_date)->toDateString() : null;
                if (! $attDate || $attDate < $startStr || $attDate > $endStr) {
                    return false;
                }
                if ($attDate < $employmentStart->toDateString() || $attDate > $employmentEnd->toDateString()) {
                    return false;
                }

                return ! empty($att->check_in_at) || in_array($att->status, ['present', 'late', 'wfa', 'on_leave', 'sick'], true);
            })
            ->map(fn ($att) => Carbon::parse($att->attendance_date)->toDateString())
            ->filter();

        // 2. Izin dan cuti yang disetujui (termasuk sick leave, unpaid leave, annual leave, dll.)
        $leaveDates = collect();
        foreach ($employee->leaveRequests as $leave) {
            if ($leave->status !== 'approved') {
                continue;
            }

            $lStart = Carbon::parse($leave->start_date)->max($start);
            $lEnd = Carbon::parse($leave->end_date)->min($end);

            if ($lStart->lte($lEnd)) {
                for ($d = $lStart->copy(); $d->lte($lEnd); $d = $d->addDay()) {
                    $leaveDates->push($d->toDateString());
                }
            }
        }

        $recordedActiveDays = $attendanceDates->toBase()->merge($leaveDates)->unique()->count();

        $isFullPeriod = $employmentStart->lte($start->copy()->startOfDay()) && $employmentEnd->gte($end->copy()->startOfDay());

        if ($isFullPeriod) {
            $payableDays = $workingDays;
        } else {
            // Untuk karyawan prorata (masuk mid-periode / resign mid-periode):
            // Gunakan jumlah hari absensi aktif (clock in) + sick leave + unpaid leave jika ada data presensi/cuti,
            // atau fallback ke hitungan hari kerja terjadwal dalam rentang masa kerja.
            $payableDays = $recordedActiveDays > 0
                ? min($recordedActiveDays, $workingDays)
                : min($scheduledDays, $workingDays);
        }

        $factor = $workingDays > 0 ? min($payableDays / $workingDays, 1.0) : 1.0;

        return [$factor, $workingDays, $payableDays];
    }

    /**
     * Summarize valid attendance days and Alpha (absent) occurrences within the payroll period.
     *
     * @param  list<string>|null  $unrecordedCutoffDates
     * @return array{
     *     valid_days: int,
     *     valid_dates: list<string>,
     *     alpha_days: int,
     *     alpha_dates: list<string>,
     *     has_alpha: bool,
     *     expected_working_days: int,
     *     leave_days: int
     * }
     */
    public function summarizeAttendanceForPeriod(
        Employee $employee,
        \Carbon\CarbonInterface $start,
        \Carbon\CarbonInterface $end,
        ?CompanySetting $setting = null,
        ?array $unrecordedCutoffDates = null,
    ): array {
        $start = Carbon::instance($start);
        $end = Carbon::instance($end);
        [$employmentStart, $employmentEnd] = $this->employmentBounds($employee, $start, $end);
        if ($employmentStart->greaterThan($employmentEnd)) {
            return [
                'valid_days' => 0,
                'valid_dates' => [],
                'alpha_days' => 0,
                'alpha_dates' => [],
                'has_alpha' => false,
                'expected_working_days' => 0,
                'leave_days' => 0,
            ];
        }

        $isWhitelisted = (bool) ($employee->is_whitelisted ?? false);
        $workingDaysType = $setting?->working_days_type ?? 'fixed';

        $schedules = $employee->schedules->keyBy(
            fn ($schedule): string => $schedule->work_date->toDateString()
        );
        $attendancesByDate = $employee->attendances
            ->filter(fn ($att): bool => $att->attendance_date !== null)
            ->groupBy(fn ($att): string => $att->attendance_date->toDateString());

        $approvedLeaveDates = [];
        foreach ($employee->leaveRequests->where('status', 'approved') as $leave) {
            $lStart = Carbon::parse($leave->start_date)->startOfDay()->max($employmentStart->copy()->startOfDay());
            $lEnd = Carbon::parse($leave->end_date)->startOfDay()->min($employmentEnd->copy()->startOfDay());

            for ($d = $lStart->copy(); $d->lte($lEnd); $d = $d->addDay()) {
                $approvedLeaveDates[$d->toDateString()] = true;
            }
        }

        $cutoffDay = $setting?->attendance_revision_cutoff_day ?? 'end_of_month';
        $cutoffDate = PayrollCutoffPeriod::isWorkingDaysMode($cutoffDay)
            ? $end->copy()->endOfDay()
            : PayrollCutoffPeriod::cutoffDateForMonth($end, $cutoffDay, $setting);
        $evalEnd = $employmentEnd->copy()->endOfDay()->min($cutoffDate)->min(now());

        $unrecordedLookup = $isWhitelisted
            ? []
            : array_flip($unrecordedCutoffDates ?? $this->unrecordedAttendanceCutoffDates($employee, $start, $end, $setting));

        $validDates = [];
        $alphaDates = [];
        $expectedWorkingDays = 0;
        $leaveDays = 0;

        for ($date = $employmentStart->copy(); $date->lte($employmentEnd); $date = $date->addDay()) {
            $dateStr = $date->toDateString();
            $schedule = $schedules->get($dateStr);
            if ($workingDaysType === '6_days') {
                $isWorkingDay = $schedule ? ! $schedule->is_day_off : ($date->dayOfWeekIso <= 6);
            } else {
                $isWorkingDay = $schedule ? ! $schedule->is_day_off : $date->isWeekday();
            }

            if ($isWorkingDay) {
                $expectedWorkingDays++;
            }

            $dayAttendances = $attendancesByDate->get($dateStr, collect());
            $hasValidAttendance = $dayAttendances->contains(function ($att): bool {
                if (in_array($att->status, ['present', 'late', 'wfa'], true)) {
                    return true;
                }

                return ($att->check_in_at !== null || $att->check_out_at !== null)
                    && ! in_array($att->status, ['absent', 'on_leave', 'sick'], true);
            });

            if ($hasValidAttendance) {
                $validDates[$dateStr] = true;

                continue;
            }

            $hasLeave = isset($approvedLeaveDates[$dateStr])
                || $dayAttendances->contains(fn ($att): bool => in_array($att->status, ['on_leave', 'sick'], true));
            if ($hasLeave) {
                if ($isWorkingDay) {
                    $leaveDays++;
                }

                continue;
            }

            $hasExplicitAbsent = $dayAttendances->contains(
                fn ($att): bool => $att->status === 'absent'
                    && $att->check_in_at === null
                    && $att->check_out_at === null
            );

            if (! $isWhitelisted && ($hasExplicitAbsent || isset($unrecordedLookup[$dateStr]))) {
                $alphaDates[$dateStr] = true;

                continue;
            }

            if ($isWorkingDay && $isWhitelisted) {
                $validDates[$dateStr] = true;

                continue;
            }

            if ($isWorkingDay && $schedule && (bool) $schedule->is_wfa && $date->copy()->startOfDay()->lte($evalEnd)) {
                $validDates[$dateStr] = true;
            }
        }

        if (! $isWhitelisted) {
            foreach (array_keys($unrecordedLookup) as $missingDate) {
                if (! isset($validDates[$missingDate])) {
                    $alphaDates[$missingDate] = true;
                }
            }
        }

        $sortedValidDates = array_keys($validDates);
        sort($sortedValidDates);
        $sortedAlphaDates = array_keys($alphaDates);
        sort($sortedAlphaDates);

        return [
            'valid_days' => count($sortedValidDates),
            'valid_dates' => $sortedValidDates,
            'alpha_days' => count($sortedAlphaDates),
            'alpha_dates' => $sortedAlphaDates,
            'has_alpha' => $sortedAlphaDates !== [],
            'expected_working_days' => $expectedWorkingDays,
            'leave_days' => $leaveDays,
        ];
    }

    /**
     * Calculate monthly (prorated) and daily allowances for the payroll period.
     *
     * @param  array<string, bool>  $validAttendanceDates
     * @return array{
     *     breakdown: array<string, float>,
     *     monthly_basis: array<string, float>,
     *     daily_breakdown: array<string, float>,
     *     daily_details: array<string, array{name: string, daily_amount: float, valid_days: int, total: float}>,
     *     monthly_total_nominal: float,
     *     total: float
     * }
     */
    /**
     * Resolve an attendance's shift purely from preloaded schedules and work shifts,
     * mirroring AttendanceStatusService::resolveShift() without per-attendance queries.
     *
     * @param  Collection<string, mixed>  $schedulesByDate
     * @param  array{
     *     by_code: Collection<string, WorkShift>,
     *     by_name: Collection<string, WorkShift>,
     *     by_id: Collection<int, WorkShift>,
     *     day_off: WorkShift|null,
     *     active: Collection<int, WorkShift>,
     *     active_with_start: Collection<int, WorkShift>,
     * }  $shiftLookup
     */
    private function resolveShiftFromLoaded(
        \App\Models\EmployeeAttendance $attendance,
        int $ownerId,
        Collection $schedulesByDate,
        array $shiftLookup,
    ): ?WorkShift {
        $dateStr = $attendance->attendance_date?->toDateString() ?? '';
        $schedule = $dateStr !== '' ? $schedulesByDate->get($dateStr) : null;

        if ($schedule) {
            if (! empty($schedule->shift_code)) {
                $normalizedCode = mb_strtolower(trim((string) $schedule->shift_code));
                $byCode = $shiftLookup['by_code']->get($normalizedCode);
                if ($byCode) {
                    return $byCode;
                }

                $byName = $shiftLookup['by_name']->get($normalizedCode);
                if ($byName) {
                    return $byName;
                }
            }

            if (! empty($schedule->start_time) && ! (bool) $schedule->is_day_off) {
                $byTime = $shiftLookup['active']->first(function (WorkShift $shift) use ($schedule): bool {
                    if ($shift->start_time !== $schedule->start_time) {
                        return false;
                    }

                    return empty($schedule->end_time) || $shift->end_time === $schedule->end_time;
                });
                if ($byTime) {
                    return $byTime;
                }

                return new WorkShift([
                    'user_id' => $ownerId,
                    'name' => $schedule->shift_code ?: 'Jadwal Kerja',
                    'code' => $schedule->shift_code ?: 'CUSTOM',
                    'start_time' => $schedule->start_time,
                    'end_time' => $schedule->end_time,
                    'is_day_off' => false,
                    'is_wfa' => (bool) $schedule->is_wfa,
                ]);
            }

            if ((bool) $schedule->is_day_off) {
                return $shiftLookup['day_off'] ?? new WorkShift([
                    'user_id' => $ownerId,
                    'name' => 'OFF',
                    'code' => 'OFF',
                    'is_day_off' => true,
                ]);
            }
        }

        if (! empty($attendance->shift_id)) {
            $byId = $shiftLookup['by_id']->get($attendance->shift_id);
            if ($byId) {
                return $byId;
            }
        }

        if (! empty($attendance->check_in_at) && $shiftLookup['active_with_start']->isNotEmpty()) {
            $checkIn = Carbon::parse($attendance->check_in_at, config('app.timezone'))->setTimezone(config('app.timezone'));
            $checkInMinute = ((int) $checkIn->format('H')) * 60 + (int) $checkIn->format('i');

            $bestShift = $shiftLookup['active_with_start']->map(function (WorkShift $shift) use ($checkInMinute): array {
                $startMinute = ((int) substr((string) $shift->start_time, 0, 2)) * 60 + (int) substr((string) $shift->start_time, 3, 2);
                $dist = abs($checkInMinute - $startMinute);
                $dist = min($dist, 1440 - $dist);

                return ['shift' => $shift, 'distance' => $dist];
            })->sortBy('distance')->first();

            if ($bestShift && $bestShift['distance'] <= 240) {
                return $bestShift['shift'];
            }
        }

        return $shiftLookup['active_with_start']->first();
    }

    private function resolveAllowanceBreakdown(
        Employee $employee,
        Carbon $start,
        Carbon $end,
        float $prorationFactor,
        ?CompanySetting $setting,
        array $validAttendanceDates = [],
        ?array $earlyLeaveExemptions = null,
    ): array {
        $breakdown = [];
        $monthlyBasis = [];
        $dailyBreakdown = [];
        $dailyDetails = [];
        $monthlyTotalNominal = 0.0;

        [$employmentStart, $employmentEnd] = $this->employmentBounds($employee, $start, $end);

        $halfPayDates = [];
        if ($setting?->daily_allowance_half_pay_enabled) {
            $employmentStartStr = $employmentStart->toDateString();
            $employmentEndStr = $employmentEnd->toDateString();
            $earlyLeaveExemptions ??= app(QuotaEarlyLeaveService::class)->exemptionsForPeriod((int) $employee->user_id, (int) $employee->id, $employmentStartStr, $employmentEndStr);
            $attendances = $employee->relationLoaded('attendances')
                ? $employee->attendances->filter(function ($attendance) use ($employmentStartStr, $employmentEndStr): bool {
                    $dateStr = $attendance->attendance_date?->toDateString() ?? '';

                    return ! (bool) ($attendance->is_backup ?? false)
                        && $dateStr >= $employmentStartStr
                        && $dateStr <= $employmentEndStr;
                })
                : \App\Models\EmployeeAttendance::forAccount((int) $employee->user_id)
                    ->where('employee_id', $employee->id)
                    ->where('is_backup', false)
                    ->where('attendance_date', '>=', $employmentStartStr)
                    ->where('attendance_date', '<', $employmentEnd->copy()->addDay()->toDateString())
                    ->get(['attendance_date', 'late_minutes', 'early_leave_minutes']);
            foreach ($attendances as $attendance) {
                $earlyExempt = $earlyLeaveExemptions[$attendance->attendance_date->toDateString()] ?? 0;
                if ((float) $attendance->late_minutes > (float) $setting->daily_allowance_late_hours * 60
                    || max(0, (float) $attendance->early_leave_minutes - $earlyExempt) > (float) $setting->daily_allowance_early_hours * 60) {
                    $halfPayDates[$attendance->attendance_date->toDateString()] = true;
                }
            }
        }
        $halfPayNames = array_map(fn ($name) => mb_strtolower(trim($name)), $setting?->daily_allowance_half_pay_names ?? ['Tunjangan Makan', 'Tunjangan Transport']);

        foreach ($employee->allowances as $allowance) {
            $name = (string) $allowance->name;
            $nominal = (float) $allowance->amount;
            $calcType = EmployeeAllowance::normalizeCalculationType($allowance->calculation_type);

            if ($calcType === 'daily') {
                $days = $this->eligibleDailyAllowanceDays(
                    $allowance,
                    $employmentStart,
                    $employmentEnd,
                    $validAttendanceDates,
                );
                $halfDays = [];
                if ($nominal > 0 && in_array(mb_strtolower(trim($name)), $halfPayNames, true)) {
                    foreach (array_keys($halfPayDates) as $date) {
                        if (isset($validAttendanceDates[$date]) && $this->eligibleDailyAllowanceDays($allowance, $employmentStart, $employmentEnd, [$date => true]) > 0) {
                            $halfDays[] = $date;
                        }
                    }
                }
                $computed = round($nominal * $days, 2);
                $dailyBreakdown[$name] = round(($dailyBreakdown[$name] ?? 0.0) + $computed, 2);
                $breakdown[$name] = round(($breakdown[$name] ?? 0.0) + $computed, 2);
                $dailyDetails[$name] = [
                    'name' => $name,
                    'daily_amount' => isset($dailyDetails[$name])
                        ? round((float) $dailyDetails[$name]['daily_amount'] + $nominal, 2)
                        : round($nominal, 2),
                    'valid_days' => $days,
                    ...($halfDays !== [] || ! empty($dailyDetails[$name]['half_pay_dates']) ? [
                        'half_pay_dates' => array_values(array_unique(array_merge($dailyDetails[$name]['half_pay_dates'] ?? [], $halfDays))),
                        'half_pay_deduction' => round((float) ($dailyDetails[$name]['half_pay_deduction'] ?? 0) + $nominal * count($halfDays) * 0.5, 2),
                    ] : []),
                    'total' => $dailyBreakdown[$name],
                ];

                continue;
            }

            $monthlyTotalNominal += $nominal;
            $monthlyBasis[$name] = round(($monthlyBasis[$name] ?? 0.0) + $nominal, 2);
            $breakdown[$name] = round(($breakdown[$name] ?? 0.0) + ($nominal * $prorationFactor), 2);
        }

        ksort($breakdown);
        ksort($monthlyBasis);
        ksort($dailyBreakdown);
        ksort($dailyDetails);

        return [
            'breakdown' => $breakdown,
            'monthly_basis' => $monthlyBasis,
            'daily_breakdown' => $dailyBreakdown,
            'daily_details' => $dailyDetails,
            'monthly_total_nominal' => round($monthlyTotalNominal, 2),
            'total' => round(array_sum($breakdown), 2),
        ];
    }

    /**
     * Count valid attendance days within the allowance effective bounds and employee tenure bounds.
     *
     * @param  array<string, bool>  $validAttendanceDates
     */
    private function eligibleDailyAllowanceDays(
        EmployeeAllowance $allowance,
        Carbon $employmentStart,
        Carbon $employmentEnd,
        array $validAttendanceDates,
    ): int {
        $rangeStart = $allowance->effective_start_date
            ? $employmentStart->copy()->max(Carbon::parse($allowance->effective_start_date)->startOfDay())
            : $employmentStart->copy();
        $rangeEnd = $allowance->effective_end_date
            ? $employmentEnd->copy()->min(Carbon::parse($allowance->effective_end_date)->startOfDay())
            : $employmentEnd->copy();

        if ($rangeStart->greaterThan($rangeEnd)) {
            return 0;
        }

        $startStr = $rangeStart->toDateString();
        $endStr = $rangeEnd->toDateString();
        $eligibleDays = 0;

        foreach (array_keys($validAttendanceDates) as $dateStr) {
            if ($dateStr >= $startStr && $dateStr <= $endStr) {
                $eligibleDays++;
            }
        }

        return $eligibleDays;
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function thrItems(int $ownerId, PayrollRun $run, Carbon $ref): Collection
    {
        $companySetting = CompanySetting::forAccount($ownerId)->first();
        $employees = Employee::forAccount($ownerId)
            ->where('is_active', true)
            ->whereIn('employment_status', ['active', 'probation', 'on_leave'])
            ->whereNotNull('hire_date')
            ->orderBy('first_name')->orderBy('last_name')
            ->with(['subCompany' => fn ($q) => $q->forAccount($ownerId)])
            ->get(['id', 'hire_date', 'base_salary', 'user_id', 'sub_company_id']);

        return $employees->map(function (Employee $employee) use ($ownerId, $run, $ref, $companySetting): array {
            $baseSalary = (float) ($employee->base_salary ?? 0);
            $hireDate = Carbon::parse($employee->hire_date);
            $monthsOfService = $hireDate->greaterThan($ref)
                ? 0
                : max(0, (int) floor($hireDate->diffInMonths($ref)));
            $thrAmount = $monthsOfService >= 12
                ? $baseSalary
                : ($monthsOfService <= 0 ? 0.0 : round(($monthsOfService / 12) * $baseSalary, 2));

            return [
                'user_id' => $ownerId,
                'payroll_run_id' => $run->id,
                'employee_id' => $employee->id,
                'company_name' => $employee->subCompany?->name ?: ($companySetting?->name ?: 'Perusahaan'),
                'company_details' => $employee->subCompany ? $employee->subCompany->address : $companySetting?->details,
                'company_identity' => ['owner_id' => $ownerId, 'sub_company_id' => $employee->sub_company_id],
                'base_salary' => $baseSalary,
                'allowances_total' => 0,
                'overtime_hours' => 0,
                'overtime_pay' => 0,
                'pph21_method' => null,
                'pph21_rate' => 0,
                'pph21_allowance' => 0,
                'pph21_deduction' => 0,
                'pph21_company_borne' => 0,
                'kasbon_deduction' => 0,
                'denda_deduction' => 0,
                'denda_breakdown' => [],
                'deductions_total' => 0,
                'net_salary' => $thrAmount,
                'thr_months_of_service' => min($monthsOfService, 12),
                'thr_amount' => $thrAmount,
                'allowance_breakdown' => [],
                'created_at' => now(),
                'updated_at' => now(),
            ];
        })->values();
    }

    /**
     * @return array{0: float, 1: float, 2: float}
     */
    private function pph21Amounts(string $method, float $monthlyTax): array
    {
        return match ($method) {
            'gross', 'ter_bulanan' => [0, $monthlyTax, 0],
            'net', 'ter_bulanan_net' => [0, 0, $monthlyTax],
            'gross_up', 'ter_bulanan_gross_up' => [$monthlyTax, $monthlyTax, 0],
            'ter_harian' => [0, $monthlyTax, 0],
            'none' => [0, 0, 0],
            default => [0, 0, 0],
        };
    }

    private function deductionTotal(int $ownerId, Employee $employee, Carbon $start, Carbon $end, string $type): float
    {
        return round((float) EmployeeDeduction::forAccount($ownerId)
            ->where('employee_id', $employee->id)
            ->where('type', $type)
            ->whereBetween('deduction_date', [$start->toDateString(), $end->toDateString()])
            ->sum('amount'), 2);
    }

    private function payableOvertimeHours(float $actualHours, ?CompanySetting $setting): float
    {
        if (($setting?->overtime_calculation_mode ?? 'hourly') !== 'threshold_daily') {
            return $actualHours;
        }

        $threshold = max((int) ($setting?->overtime_threshold_hours ?? 8), 1);

        return floor($actualHours / $threshold) * 8;
    }

    /**
     * Collect dates in period explicitly tagged as a public holiday for this employee's religion.
     *
     * @param  Collection<string, Collection<int, PublicHoliday>>|null  $religiousHolidaysByDate
     * @return array<string, true>
     */
    private function qualifyingReligiousHolidayDates(Employee $employee, ?Collection $religiousHolidaysByDate): array
    {
        if (! $religiousHolidaysByDate || $religiousHolidaysByDate->isEmpty()) {
            return [];
        }

        $matchedDates = [];
        foreach ($religiousHolidaysByDate as $dateStr => $holidays) {
            if ($holidays->contains(fn (PublicHoliday $holiday): bool => $holiday->matchesEmployeeReligion($employee))) {
                $matchedDates[$dateStr] = true;
            }
        }

        return $matchedDates;
    }

    /**
     * Compute payable overtime hours and regular overtime nominal (formula, fixed, or minute_tiered).
     *
     * @param  array<string, true>  $qualifyingHolidayDates
     * @return array{0: float, 1: float}
     */
    private function calculateRegularOvertime(
        Employee $employee,
        array $qualifyingHolidayDates,
        ?CompanySetting $setting,
        float $monthlyBaseSalary,
        bool $isDailyWorker,
        float $dailyWage,
        int $activeWorkingDays,
        array $nationalHolidayDates = [],
    ): array {
        $scheduledScheme = \App\Support\ScheduledPayrollRules::enabled($setting, $employee);
        $setting = \App\Support\EmployeeOvertimeRules::effectiveSetting($setting, $employee);
        $entries = [];
        $coveredDates = [];

        foreach ($employee->overtimeRequests->where('is_event', false) as $ot) {
            $dateStr = $ot->work_date?->toDateString();
            if ($scheduledScheme && isset($nationalHolidayDates[$dateStr]) && str_starts_with((string) $ot->reason, 'Lembur masuk hari libur keagamaan')) {
                continue;
            }
            if ($dateStr) {
                $coveredDates[$dateStr] = true;
            }

            $hours = (float) $ot->total_hours;
            $minutes = $this->resolveOvertimeRequestMinutes($ot);
            if ($minutes > 0 || $hours > 0) {
                $entries[] = [
                    'date' => $dateStr,
                    'hours' => $hours,
                    'minutes' => $minutes,
                ];
            }
        }

        // Synthesize worked duration for qualifying religious holidays not already captured in OvertimeRequest.
        if ($qualifyingHolidayDates !== []) {
            foreach ($employee->attendances as $att) {
                $attDate = $att->attendance_date?->toDateString();
                if (! $attDate || ! isset($qualifyingHolidayDates[$attDate]) || isset($coveredDates[$attDate])) {
                    continue;
                }
                if (! in_array($att->status, ['present', 'late', 'wfa'], true) || empty($att->check_in_at) || empty($att->check_out_at)) {
                    continue;
                }

                $checkIn = Carbon::parse($att->check_in_at);
                $checkOut = Carbon::parse($att->check_out_at);
                $workedMinutes = (int) $checkIn->diffInMinutes($checkOut);
                if ($workedMinutes <= 0) {
                    continue;
                }

                $coveredDates[$attDate] = true;
                $entries[] = [
                    'hours' => round($workedMinutes / 60, 2),
                    'minutes' => $workedMinutes,
                ];
            }
        }

        if ($entries === []) {
            return [0.0, 0.0];
        }

        if ($scheduledScheme) {
            $entries = \App\Support\ScheduledPayrollRules::overtimeEntries($entries);
            if (! $employee->override_overtime) {
                $hours = array_sum(array_column($entries, 'hours'));

                return [$hours, round($hours * \App\Support\ScheduledPayrollRules::hourlyRate($monthlyBaseSalary), 2)];
            }
        }
        $actualHours = round(collect($entries)->sum('hours'), 2);
        $calculationMode = (string) ($setting?->overtime_calculation_mode ?? 'hourly');
        $rateType = (string) ($setting?->overtime_rate_type ?? 'formula');

        if ($calculationMode === 'minute_tiered' || $rateType === 'minute_tiered') {
            $tiers = (array) ($setting?->overtime_minute_tiers ?? []);
            $pay = 0.0;
            foreach ($entries as $entry) {
                $pay += TieredMinuteCalculator::calculate((int) $entry['minutes'], $tiers, allowZeroFallback: false);
            }

            return [$actualHours, round($pay, 2)];
        }

        $overtimeHours = $scheduledScheme ? $actualHours : $this->payableOvertimeHours($actualHours, $setting);
        if ($overtimeHours <= 0) {
            return [$overtimeHours, 0.0];
        }

        if ($rateType === 'fixed' && ($employee->override_overtime || (float) ($setting?->overtime_fixed_rate_per_hour ?? 0) > 0)) {
            return [$overtimeHours, round($overtimeHours * (float) $setting->overtime_fixed_rate_per_hour, 2)];
        }

        $effectiveMonthlyBase = $monthlyBaseSalary > 0
            ? $monthlyBaseSalary
            : ($isDailyWorker ? ($dailyWage * $activeWorkingDays) : 0.0);
        $hourlyRate = $effectiveMonthlyBase / max((int) ($setting?->overtime_hour_divisor ?? 173), 1);
        $multiplierHour1 = (float) ($setting?->overtime_multiplier_hour1 ?? 1.5);
        $multiplierSubsequent = (float) ($setting?->overtime_multiplier_subsequent ?? 2.0);
        $firstHour = min($overtimeHours, 1.0);
        $remainingHours = max($overtimeHours - 1.0, 0.0);

        return [
            $overtimeHours,
            round(($firstHour * $multiplierHour1 + $remainingHours * $multiplierSubsequent) * $hourlyRate, 2),
        ];
    }

    private function resolveOvertimeRequestMinutes(\App\Models\OvertimeRequest $ot): int
    {
        if (! empty($ot->start_time) && ! empty($ot->end_time)) {
            $start = Carbon::parse($ot->start_time);
            $end = Carbon::parse($ot->end_time);
            if ($end->lte($start)) {
                $end->addDay();
            }

            return max(0, (int) $start->diffInMinutes($end) - (int) ($ot->break_minutes ?? 0));
        }

        return max(0, (int) round((float) $ot->total_hours * 60));
    }

    private function unpaidLeaveDays(Employee $employee, Carbon $start, Carbon $end): int
    {
        [$employmentStart, $employmentEnd] = $this->employmentBounds($employee, $start, $end);
        if ($employmentStart->greaterThan($employmentEnd)) {
            return 0;
        }

        return $employee->leaveRequests
            ->where('leave_type', 'unpaid')
            ->sum(function ($leave) use ($employmentStart, $employmentEnd): int {
                $leaveStart = Carbon::parse($leave->start_date)->startOfDay()->max($employmentStart);
                $leaveEnd = Carbon::parse($leave->end_date)->startOfDay()->min($employmentEnd);

                return $leaveStart->greaterThan($leaveEnd) ? 0 : (int) ($leaveStart->diffInDays($leaveEnd) + 1);
            });
    }

    private function unrecordedAttendanceCutoffDays(Employee $employee, Carbon $start, Carbon $end, ?CompanySetting $setting): int
    {
        return count($this->unrecordedAttendanceCutoffDates($employee, $start, $end, $setting));
    }

    /**
     * @return array<string>
     */
    private function unrecordedAttendanceCutoffDates(Employee $employee, Carbon $start, Carbon $end, ?CompanySetting $setting): array
    {
        if (! (bool) ($setting?->unrecorded_cutoff_penalty_enabled ?? false) || (bool) ($employee->is_whitelisted ?? false)) {
            return [];
        }

        [$employmentStart, $employmentEnd] = $this->employmentBounds($employee, $start, $end);
        if ($employmentStart->greaterThan($employmentEnd)) {
            return [];
        }

        $cutoffDay = $setting->attendance_revision_cutoff_day ?? 'end_of_month';
        $cutoffDate = PayrollCutoffPeriod::isWorkingDaysMode($cutoffDay)
            ? $end->copy()->endOfDay()
            : PayrollCutoffPeriod::cutoffDateForMonth($end, $cutoffDay, $setting);

        $schedules = $employee->schedules->keyBy(
            fn ($schedule): string => $schedule->work_date->toDateString()
        );
        $attendances = $employee->attendances->keyBy(
            fn ($att): string => $att->attendance_date?->toDateString() ?? ''
        );
        $approvedLeaves = $employee->leaveRequests;

        $missingDates = [];
        $evalEnd = $employmentEnd->copy()->endOfDay()->min(now());
        if ($employmentStart->greaterThan($evalEnd)) {
            return [];
        }

        $workingDaysType = $setting?->working_days_type ?? 'fixed';

        for ($date = $employmentStart->copy(); $date->lte($evalEnd); $date = $date->addDay()) {
            if ($date->greaterThan($cutoffDate)) {
                break;
            }

            $dateStr = $date->toDateString();
            $schedule = $schedules->get($dateStr);
            if ($workingDaysType === '6_days') {
                $isWorkingDay = $schedule ? ! $schedule->is_day_off : ($date->dayOfWeekIso <= 6);
            } else {
                $isWorkingDay = $schedule ? ! $schedule->is_day_off : $date->isWeekday();
            }

            if (! $isWorkingDay) {
                continue;
            }

            // Shifts with WFA do not require attendance and must not trigger cutoff deductions
            if ($schedule && (bool) $schedule->is_wfa) {
                continue;
            }

            $attendance = $attendances->get($dateStr);
            if ($attendance && ($attendance->check_in_at !== null || $attendance->check_out_at !== null || in_array($attendance->status, ['present', 'late', 'on_leave', 'wfa'], true))) {
                continue;
            }

            $hasLeave = $approvedLeaves->contains(function ($leave) use ($dateStr): bool {
                $startStr = Carbon::parse($leave->start_date)->toDateString();
                $endStr = Carbon::parse($leave->end_date)->toDateString();

                return $dateStr >= $startStr && $dateStr <= $endStr;
            });

            if (! $hasLeave) {
                $missingDates[] = $dateStr;
            }
        }

        return $missingDates;
    }
}
