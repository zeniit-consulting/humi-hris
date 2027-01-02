<?php

namespace App\Services;

use App\Models\CompanySetting;
use App\Models\EmployeeAttendance;
use App\Models\EmployeeSchedule;
use App\Models\LeaveRequest;
use App\Models\WorkShift;
use Illuminate\Support\Carbon;

class AttendanceStatusService
{
    public function resolveStatus(array $data, int $ownerId, ?string $timezone = null): string
    {
        return $this->resolveStatusAttributes($data, $ownerId, $timezone)['status'];
    }

    /**
     * Determine whether an open attendance (without check_out_at) should remain active.
     * Anchored on check_in_at with a 24-hour window, unless the next scheduled shift in the database has already started.
     */
    public function isOpenAttendanceActive(EmployeeAttendance $attendance, Carbon $referenceTime, string $timezone): bool
    {
        $attendanceDate = $attendance->attendance_date?->toDateString();
        $referenceLocal = $referenceTime->copy()->setTimezone($timezone);
        $referenceDate = $referenceLocal->toDateString();

        if ($attendanceDate === null) {
            return false;
        }

        if ($attendanceDate === $referenceDate) {
            return true;
        }

        $anchorTime = $attendance->check_in_at
            ? Carbon::parse($attendance->check_in_at, config('app.timezone'))->setTimezone($timezone)
            : ($attendance->shift?->start_time
                ? Carbon::parse($attendanceDate.' '.$attendance->shift->start_time, $timezone)
                : Carbon::parse($attendanceDate.' 00:00:00', $timezone));

        if ($referenceLocal->gt($anchorTime->copy()->addHours(24))) {
            return false;
        }

        // If the next scheduled non-day-off shift in the database has already started, switch to that shift.
        $nextSchedule = EmployeeSchedule::query()
            ->where('employee_id', $attendance->employee_id)
            ->where('is_day_off', false)
            ->whereDate('work_date', '>', $attendanceDate)
            ->whereDate('work_date', '<=', $referenceDate)
            ->orderBy('work_date')
            ->first(['work_date', 'shift_code', 'start_time']);

        if ($nextSchedule) {
            $nextStartTime = $nextSchedule->start_time;
            if (! $nextStartTime && $nextSchedule->shift_code) {
                $nextStartTime = WorkShift::query()
                    ->where('user_id', $attendance->user_id)
                    ->where('is_day_off', false)
                    ->where(function ($query) use ($nextSchedule): void {
                        $query->where('code', $nextSchedule->shift_code)
                            ->orWhere('name', $nextSchedule->shift_code);
                    })
                    ->value('start_time');
            }

            if ($nextStartTime) {
                $nextWorkDate = Carbon::parse($nextSchedule->work_date)->toDateString();
                $nextShiftStart = Carbon::parse($nextWorkDate.' '.$nextStartTime, $timezone);
                if ($referenceLocal->greaterThanOrEqualTo($nextShiftStart)) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * @return array{
     *     status: string,
     *     late_minutes: int|null,
     *     late_level: string|null,
     *     late_penalty: float,
     *     early_leave_minutes: int|null,
     *     early_leave_penalty: float,
     *     is_half_day: bool
     * }
     */
    public function resolveStatusAttributes(array $data, int $ownerId, ?string $timezone = null): array
    {
        $timezone ??= config('app.timezone');
        $status = (string) ($data['status'] ?? 'present');
        $result = [
            'status' => $status,
            'late_minutes' => null,
            'late_level' => null,
            'late_penalty' => 0.0,
            'early_leave_minutes' => null,
            'early_leave_penalty' => 0.0,
            'is_half_day' => false,
        ];

        if (! in_array($status, ['present', 'late'], true) || (empty($data['check_in_at']) && empty($data['check_out_at']))) {
            return $result;
        }

        $employee = ! empty($data['employee_id'])
            ? \App\Models\Employee::query()->withoutGlobalScopes()->with('allowances')->find($data['employee_id'])
            : null;

        if ($employee && (bool) ($employee->is_whitelisted ?? false)) {
            if ($result['status'] === 'late') {
                $result['status'] = 'present';
            }

            return $result;
        }

        $shift = $this->resolveShift($data, $ownerId, $timezone);

        if (! $shift || $shift->is_day_off || (bool) ($shift->is_wfa ?? false)) {
            return $result;
        }

        $setting = CompanySetting::query()->where('user_id', $ownerId)->first();
        $effectiveSetting = $this->effectivePenaltySetting($setting, $employee);
        $attendanceDate = Carbon::parse($data['attendance_date'])->toDateString();

        $earlyLeave = $this->evaluateEarlyLeave($data, $shift, $effectiveSetting, $attendanceDate, $timezone);
        $result['early_leave_minutes'] = $earlyLeave['early_leave_minutes'];
        $result['early_leave_penalty'] = $earlyLeave['early_leave_penalty'];

        if (empty($data['check_in_at']) || $shift->start_time === null) {
            return $result;
        }

        $tolerance = (int) ($effectiveSetting?->late_tolerance_minutes ?? $shift->late_tolerance_minutes ?? 15);
        $shiftStart = Carbon::parse($attendanceDate.' '.$shift->start_time, $timezone);
        $latestAllowed = $shiftStart->copy()->addMinutes($tolerance)->endOfMinute();
        $checkIn = $data['check_in_at'] instanceof \DateTimeInterface
            ? Carbon::instance($data['check_in_at'])->setTimezone($timezone)
            : Carbon::parse($data['check_in_at'], config('app.timezone'))->setTimezone($timezone);

        if (! $checkIn->gt($latestAllowed)) {
            $result['status'] = 'present';

            return $result;
        }

        $lateMinutes = (int) $shiftStart->diffInMinutes($checkIn);

        $isHalfDay = false;
        if ((bool) ($effectiveSetting?->late_half_day_enabled ?? false)) {
            $cutoff = (int) ($effectiveSetting?->late_half_day_cutoff_minutes ?? 60);
            if ($lateMinutes >= $cutoff) {
                $isHalfDay = true;
            }
        }

        $latePenalty = $this->calculateLatePenalty($lateMinutes, $isHalfDay, $effectiveSetting, $employee);
        $lateLevel = $isHalfDay ? 'half_day' : $this->lateLevel($lateMinutes);

        // Auto deduct 0.5 days from annual leave if half-day rule is enabled and configured to deduct leave
        if ($isHalfDay && (bool) ($effectiveSetting?->late_half_day_deduct_leave ?? false) && ! empty($data['employee_id'])) {
            $this->syncHalfDayLeaveDeduction($ownerId, (int) $data['employee_id'], $attendanceDate, $lateMinutes);
        }

        return [
            'status' => 'late',
            'late_minutes' => $lateMinutes,
            'late_level' => $lateLevel,
            'late_penalty' => round($latePenalty, 2),
            'early_leave_minutes' => $earlyLeave['early_leave_minutes'],
            'early_leave_penalty' => $earlyLeave['early_leave_penalty'],
            'is_half_day' => $isHalfDay,
        ];
    }

    /**
     * Resolve effective company penalty settings with per-employee overrides applied.
     */
    public function effectivePenaltySetting(?CompanySetting $setting, ?\App\Models\Employee $employee): ?CompanySetting
    {
        if (
            ! $employee
            || (! (bool) ($employee->override_late_penalty ?? false) && ! (bool) ($employee->override_early_leave_penalty ?? false))
        ) {
            return $setting;
        }

        $effective = $setting ? clone $setting : new CompanySetting;

        foreach (['late', 'early_leave'] as $prefix) {
            if (! (bool) ($employee->{"override_{$prefix}_penalty"} ?? false)) {
                continue;
            }

            if ($employee->{"{$prefix}_penalty_enabled"} !== null) {
                $effective->{"{$prefix}_penalty_enabled"} = (bool) $employee->{"{$prefix}_penalty_enabled"};
            }
            if ($employee->{"{$prefix}_tolerance_minutes"} !== null) {
                $effective->{"{$prefix}_tolerance_minutes"} = (int) $employee->{"{$prefix}_tolerance_minutes"};
            }
            if ($employee->{"{$prefix}_penalty_type"} !== null) {
                $effective->{"{$prefix}_penalty_type"} = $employee->{"{$prefix}_penalty_type"};
            }
            if ($employee->{"{$prefix}_penalty_tiers"} !== null) {
                $effective->{"{$prefix}_penalty_tiers"} = (array) $employee->{"{$prefix}_penalty_tiers"};
            }
            if ($employee->{"{$prefix}_base_penalty_minutes"} !== null) {
                $effective->{"{$prefix}_base_penalty_minutes"} = (int) $employee->{"{$prefix}_base_penalty_minutes"};
            }
            if ($employee->{"{$prefix}_base_penalty_amount"} !== null) {
                $effective->{"{$prefix}_base_penalty_amount"} = (float) $employee->{"{$prefix}_base_penalty_amount"};
            }
            if ($employee->{"{$prefix}_incremental_penalty_amount"} !== null) {
                $effective->{"{$prefix}_incremental_penalty_amount"} = (float) $employee->{"{$prefix}_incremental_penalty_amount"};
            }
            if ($employee->{"{$prefix}_incremental_unit_minutes"} !== null) {
                $effective->{"{$prefix}_incremental_unit_minutes"} = max(1, (int) $employee->{"{$prefix}_incremental_unit_minutes"});
            }
        }

        return $effective;
    }

    public function calculateLatePenalty(
        int $lateMinutes,
        bool $isHalfDay,
        ?CompanySetting $setting,
        ?\App\Models\Employee $employee = null,
        ?int $activeWorkingDays = null
    ): float {
        $setting = $this->effectivePenaltySetting($setting, $employee);

        if (! $setting) {
            return 0.0;
        }

        if ($employee && (bool) ($employee->override_late_penalty ?? false) && ! (bool) $setting->late_penalty_enabled) {
            return 0.0;
        }

        $cutoff = (int) ($setting->late_half_day_cutoff_minutes ?? 60);
        $effectiveHalfDay = $isHalfDay || ((bool) ($setting->late_half_day_enabled ?? false) && $lateMinutes >= $cutoff);

        if ($effectiveHalfDay && (bool) ($setting->late_half_day_enabled ?? false)) {
            $penaltyType = $setting->late_half_day_penalty_type ?? 'prorate_half_day';

            if ($penaltyType === 'nominal' && (float) ($setting->late_half_day_penalty_amount ?? 0) > 0) {
                return (float) $setting->late_half_day_penalty_amount;
            }

            // Half-day attendance deductions apply to base salary only.
            if ($employee) {
                $baseSalary = (float) ($employee->base_salary ?? 0);
                $activeDays = $activeWorkingDays ?? $setting->resolveActiveWorkingDays(null, null, $employee);
                $dailyRate = $employee->employment_type === 'DW'
                    ? (float) ($employee->daily_wage ?? 0)
                    : ($baseSalary / $activeDays);

                return round(0.5 * $dailyRate, 2);
            }

            if ((float) ($setting->late_half_day_penalty_amount ?? 0) > 0) {
                return (float) $setting->late_half_day_penalty_amount;
            }
        }

        if (! (bool) $setting->late_penalty_enabled) {
            return 0.0;
        }

        return $this->calculateMinutePenalty(
            minutes: $lateMinutes,
            type: $setting->late_penalty_type ?? 'tiered',
            tiers: (array) ($setting->late_penalty_tiers ?? []),
            baseMinutes: (int) ($setting->late_base_penalty_minutes ?? 15),
            baseAmount: (float) ($setting->late_base_penalty_amount ?? 0),
            incrementAmount: (float) ($setting->late_incremental_penalty_amount ?? 0),
            unitMinutes: max(1, (int) ($setting->late_incremental_unit_minutes ?? 1)),
            allowZeroFallback: true,
        );
    }

    public function calculateEarlyLeavePenalty(
        int $earlyLeaveMinutes,
        ?CompanySetting $setting,
    ): float {
        if (! $setting || ! (bool) $setting->early_leave_penalty_enabled || $earlyLeaveMinutes <= 0) {
            return 0.0;
        }

        return $this->calculateMinutePenalty(
            minutes: $earlyLeaveMinutes,
            type: $setting->early_leave_penalty_type ?? 'tiered',
            tiers: (array) ($setting->early_leave_penalty_tiers ?? []),
            baseMinutes: (int) ($setting->early_leave_base_penalty_minutes ?? 30),
            baseAmount: (float) ($setting->early_leave_base_penalty_amount ?? 0),
            incrementAmount: (float) ($setting->early_leave_incremental_penalty_amount ?? 0),
            unitMinutes: max(1, (int) ($setting->early_leave_incremental_unit_minutes ?? 30)),
            allowZeroFallback: false,
        );
    }

    public function calculateEarlyLeavePenaltyForAttendance(
        EmployeeAttendance $attendance,
        ?CompanySetting $setting,
        ?WorkShift $shift = null,
        bool $syncAttendanceRecord = false,
        ?\App\Models\Employee $employee = null,
    ): float {
        $employee ??= $attendance->employee
            ?? ($attendance->employee_id ? \App\Models\Employee::query()->withoutGlobalScopes()->find($attendance->employee_id) : null);

        if ($employee && (bool) ($employee->is_whitelisted ?? false)) {
            if ($syncAttendanceRecord && $attendance->exists && ((float) ($attendance->early_leave_penalty ?? 0) > 0 || $attendance->early_leave_minutes !== null)) {
                $attendance->updateQuietly(['early_leave_minutes' => null, 'early_leave_penalty' => 0.0]);
            }

            return 0.0;
        }

        $ownerId = (int) ($attendance->user_id ?: ($employee?->user_id ?? 0));
        $setting ??= CompanySetting::query()->where('user_id', $ownerId)->first();
        $setting = $this->effectivePenaltySetting($setting, $employee);

        if (! $setting) {
            return (float) ($attendance->early_leave_penalty ?? 0);
        }

        $shift ??= $this->resolveShift([
            'shift_id' => $attendance->shift_id,
            'employee_id' => $attendance->employee_id,
            'attendance_date' => $attendance->attendance_date?->toDateString(),
            'check_in_at' => $attendance->check_in_at,
        ], $ownerId);

        if ($shift && ((bool) $shift->is_wfa || (bool) $shift->is_day_off)) {
            if ($syncAttendanceRecord && $attendance->exists && ((float) ($attendance->early_leave_penalty ?? 0) > 0 || $attendance->early_leave_minutes !== null)) {
                $attendance->updateQuietly(['early_leave_minutes' => null, 'early_leave_penalty' => 0.0]);
            }

            return 0.0;
        }

        $earlyMinutes = (int) ($attendance->early_leave_minutes ?? 0);

        if (! empty($attendance->check_out_at) && $shift && $shift->end_time !== null) {
            $timezone = $attendance->timezone ?: ($attendance->employee?->timezone ?: config('app.timezone'));
            $attendanceDate = Carbon::parse($attendance->attendance_date)->toDateString();
            $eval = $this->evaluateEarlyLeave([
                'employee_id' => $attendance->employee_id,
                'status' => $attendance->status,
                'check_out_at' => $attendance->check_out_at,
            ], $shift, $setting, $attendanceDate, $timezone);

            if ($syncAttendanceRecord && $attendance->exists) {
                $update = [];
                if ($attendance->early_leave_minutes !== $eval['early_leave_minutes']) {
                    $update['early_leave_minutes'] = $eval['early_leave_minutes'];
                }
                if ((float) ($attendance->early_leave_penalty ?? 0) !== (float) $eval['early_leave_penalty']) {
                    $update['early_leave_penalty'] = $eval['early_leave_penalty'];
                }
                if (! empty($update)) {
                    $attendance->updateQuietly($update);
                }
            }

            return (float) $eval['early_leave_penalty'];
        }

        if (! (bool) $setting->early_leave_penalty_enabled || $earlyMinutes <= 0) {
            if ($syncAttendanceRecord && $attendance->exists && (float) ($attendance->early_leave_penalty ?? 0) > 0) {
                $attendance->updateQuietly(['early_leave_penalty' => 0.0]);
            }

            return 0.0;
        }

        $exempt = app(QuotaEarlyLeaveService::class)->exemptMinutes($ownerId, (int) $attendance->employee_id, $attendance->attendance_date->toDateString());
        $calculated = round($this->calculateEarlyLeavePenalty(max(0, $earlyMinutes - $exempt), $setting), 2);
        if ($syncAttendanceRecord && $attendance->exists && (float) ($attendance->early_leave_penalty ?? 0) !== $calculated) {
            $attendance->updateQuietly(['early_leave_penalty' => $calculated]);
        }

        return $calculated;
    }

    /**
     * Evaluate early clock-out minutes and penalty against shift end time and tolerance.
     *
     * @return array{early_leave_minutes: int|null, early_leave_penalty: float}
     */
    private function evaluateEarlyLeave(
        array $data,
        WorkShift $shift,
        ?CompanySetting $setting,
        string $attendanceDate,
        string $timezone,
    ): array {
        $status = (string) ($data['status'] ?? 'present');
        if (! in_array($status, ['present', 'late'], true) || empty($data['check_out_at']) || $shift->end_time === null) {
            return [
                'early_leave_minutes' => null,
                'early_leave_penalty' => 0.0,
            ];
        }

        $shiftStart = $shift->start_time !== null
            ? Carbon::parse($attendanceDate.' '.$shift->start_time, $timezone)
            : Carbon::parse($attendanceDate.' 00:00:00', $timezone);
        $shiftEnd = Carbon::parse($attendanceDate.' '.$shift->end_time, $timezone);
        if ($shift->start_time !== null && $shiftEnd->lte($shiftStart)) {
            $shiftEnd->addDay();
        }

        $tolerance = max(0, (int) ($setting?->early_leave_tolerance_minutes ?? 0));
        $earliestAllowed = $shiftEnd->copy()->subMinutes($tolerance)->startOfMinute();
        $checkOut = $data['check_out_at'] instanceof \DateTimeInterface
            ? Carbon::instance($data['check_out_at'])->setTimezone($timezone)
            : Carbon::parse($data['check_out_at'], config('app.timezone'))->setTimezone($timezone);

        if (! $checkOut->lt($earliestAllowed)) {
            return [
                'early_leave_minutes' => null,
                'early_leave_penalty' => 0.0,
            ];
        }

        $earlyMinutes = (int) $checkOut->diffInMinutes($shiftEnd);
        $exempt = ! empty($data['employee_id']) ? app(QuotaEarlyLeaveService::class)->exemptMinutes((int) $setting?->user_id, (int) $data['employee_id'], $attendanceDate) : 0;
        $penalty = round($this->calculateEarlyLeavePenalty(max(0, $earlyMinutes - $exempt), $setting), 2);

        return [
            'early_leave_minutes' => $earlyMinutes,
            'early_leave_penalty' => $penalty,
        ];
    }

    /**
     * Calculate penalty using shared tiered or progressive minute rules.
     *
     * @param  array<int, array<string, mixed>>  $tiers
     */
    private function calculateMinutePenalty(
        int $minutes,
        string $type,
        array $tiers,
        int $baseMinutes,
        float $baseAmount,
        float $incrementAmount,
        int $unitMinutes,
        bool $allowZeroFallback = true,
    ): float {
        if ($type === 'progressive') {
            if ($minutes <= $baseMinutes) {
                return $baseAmount > 0 ? $baseAmount : 0.0;
            }

            $extraMinutes = $minutes - $baseMinutes;
            $increments = (int) floor($extraMinutes / max(1, $unitMinutes));

            return round($baseAmount + ($increments * $incrementAmount), 2);
        }

        if (empty($tiers)) {
            return 0.0;
        }

        usort($tiers, fn ($a, $b) => ((int) ($a['from_minute'] ?? 0)) <=> ((int) ($b['from_minute'] ?? 0)));

        $matchedPenalty = 0.0;
        $matched = false;
        $firstNonZeroPenalty = 0.0;
        $highestTierPenalty = 0.0;
        $maxTierMinute = 0;

        foreach ($tiers as $tier) {
            $amount = (float) ($tier['penalty_amount'] ?? 0);
            if ($firstNonZeroPenalty === 0.0 && $amount > 0) {
                $firstNonZeroPenalty = $amount;
            }

            $from = (int) ($tier['from_minute'] ?? 0);
            $to = isset($tier['to_minute']) && $tier['to_minute'] !== '' && $tier['to_minute'] !== null
                ? (int) $tier['to_minute']
                : null;

            if ($to !== null) {
                if ($to > $maxTierMinute) {
                    $maxTierMinute = $to;
                    $highestTierPenalty = $amount;
                }
            } else {
                $highestTierPenalty = $amount;
            }

            if ($minutes >= $from && ($to === null || $minutes <= $to)) {
                $matchedPenalty = $amount;
                $matched = true;
                break;
            }
        }

        if ($matched) {
            return $matchedPenalty;
        }

        if ($maxTierMinute > 0 && $minutes > $maxTierMinute && $highestTierPenalty > 0) {
            return $highestTierPenalty;
        }

        if ($allowZeroFallback && $minutes <= 0 && $firstNonZeroPenalty > 0) {
            return $firstNonZeroPenalty;
        }

        return 0.0;
    }

    public function calculateLatePenaltyForAttendance(
        EmployeeAttendance $attendance,
        ?CompanySetting $setting,
        ?\App\Models\Employee $employee = null,
        ?WorkShift $shift = null,
        bool $syncAttendanceRecord = false,
        ?int $activeWorkingDays = null
    ): float {
        $employee ??= $attendance->employee
            ?? ($attendance->employee_id ? \App\Models\Employee::query()->with('allowances')->find($attendance->employee_id) : null);
        $ownerId = (int) ($attendance->user_id ?: ($employee?->user_id ?? 0));
        $setting ??= CompanySetting::query()->where('user_id', $ownerId)->first();
        $setting = $this->effectivePenaltySetting($setting, $employee);

        if (! $setting) {
            return (float) ($attendance->late_penalty ?? 0);
        }

        if ($employee && (bool) ($employee->is_whitelisted ?? false)) {
            if (
                $syncAttendanceRecord
                && $attendance->exists
                && (
                    $attendance->status === 'late'
                    || $attendance->late_minutes !== null
                    || (float) ($attendance->late_penalty ?? 0) > 0
                    || (bool) ($attendance->is_half_day ?? false)
                )
            ) {
                $attendance->updateQuietly([
                    'status' => $attendance->status === 'late' ? 'present' : $attendance->status,
                    'late_minutes' => null,
                    'late_level' => null,
                    'late_penalty' => 0.0,
                    'is_half_day' => false,
                ]);
            }

            return 0.0;
        }

        $lateMinutes = (int) ($attendance->late_minutes ?? 0);
        $isHalfDay = (bool) ($attendance->is_half_day ?? false);

        $shift ??= $this->resolveShift([
            'shift_id' => $attendance->shift_id,
            'employee_id' => $attendance->employee_id,
            'attendance_date' => $attendance->attendance_date?->toDateString(),
            'check_in_at' => $attendance->check_in_at,
        ], $ownerId);

        if ($shift && (bool) $shift->is_wfa) {
            return 0.0;
        }

        if (! empty($attendance->check_in_at) && $shift && ! $shift->is_day_off && ! empty($shift->start_time)) {
            $tolerance = (int) ($setting->late_tolerance_minutes ?? $shift->late_tolerance_minutes ?? 15);

            $timezone = $attendance->timezone ?: config('app.timezone');
            $attendanceDate = Carbon::parse($attendance->attendance_date)->toDateString();
            $shiftStart = Carbon::parse($attendanceDate.' '.$shift->start_time, $timezone);
            $checkIn = Carbon::parse($attendance->check_in_at, config('app.timezone'))->setTimezone($timezone);

            $latestAllowed = $shiftStart->copy()->addMinutes($tolerance)->endOfMinute();
            if (! $checkIn->gt($latestAllowed)) {
                if ($syncAttendanceRecord && $attendance->exists) {
                    $attendance->fill([
                        'status' => $attendance->status === 'late' ? 'present' : $attendance->status,
                        'late_minutes' => null,
                        'late_level' => null,
                        'late_penalty' => 0.0,
                        'is_half_day' => false,
                    ]);
                    if ($attendance->isDirty()) {
                        $attendance->saveQuietly();
                    }
                }

                return 0.0;
            }

            if ($lateMinutes <= 0) {
                $lateMinutes = (int) $shiftStart->diffInMinutes($checkIn);
            }
        }

        $cutoff = (int) ($setting->late_half_day_cutoff_minutes ?? 60);
        if ((bool) ($setting->late_half_day_enabled ?? false) && $lateMinutes >= $cutoff) {
            $isHalfDay = true;
        }

        $isLate = $attendance->status === 'late' || $lateMinutes > 0 || $isHalfDay;

        if (! $isLate) {
            if ($syncAttendanceRecord && $attendance->exists && (float) ($attendance->late_penalty ?? 0) > 0) {
                $attendance->updateQuietly(['late_penalty' => 0.0]);
            }

            return 0.0;
        }

        $existingPenalty = (float) ($attendance->late_penalty ?? 0);
        $isLatePenaltyDisabledByOverride = $employee && (bool) ($employee->override_late_penalty ?? false) && ! (bool) $setting->late_penalty_enabled;
        $type = $setting->late_penalty_type ?? 'tiered';
        $hasConfiguredRules = $type === 'progressive' || ! empty($setting->late_penalty_tiers) || ((bool) ($setting->late_half_day_enabled ?? false) && $isHalfDay);

        if ($isLatePenaltyDisabledByOverride || (! (bool) $setting->late_penalty_enabled && ! ((bool) ($setting->late_half_day_enabled ?? false) && $isHalfDay))) {
            if ($syncAttendanceRecord && $attendance->exists && $existingPenalty > 0) {
                $attendance->updateQuietly(['late_penalty' => 0.0]);
            }

            return 0.0;
        }

        if (! $hasConfiguredRules && $existingPenalty > 0) {
            return $existingPenalty;
        }

        $activeDays = $activeWorkingDays;
        if ($activeDays === null && $setting && $attendance->attendance_date) {
            $attDate = Carbon::parse($attendance->attendance_date);
            $activeDays = $setting->resolveActiveWorkingDays($attDate->copy()->startOfMonth(), $attDate->copy()->endOfMonth(), $employee);
        }

        $calculatedPenalty = $this->calculateLatePenalty($lateMinutes, $isHalfDay, $setting, $employee, $activeDays);
        $finalPenalty = $hasConfiguredRules ? $calculatedPenalty : $existingPenalty;

        if ($syncAttendanceRecord && $attendance->exists) {
            $updateData = [];
            if ((float) ($attendance->late_penalty ?? 0) !== (float) $finalPenalty) {
                $updateData['late_penalty'] = $finalPenalty;
            }
            if ($lateMinutes > 0 && (int) ($attendance->late_minutes ?? 0) !== $lateMinutes) {
                $updateData['late_minutes'] = $lateMinutes;
            }
            if ($isHalfDay && ! (bool) ($attendance->is_half_day ?? false)) {
                $updateData['is_half_day'] = true;
            }
            if ($attendance->status !== 'late') {
                $updateData['status'] = 'late';
            }
            if (! empty($updateData)) {
                $attendance->updateQuietly($updateData);
            }
        }

        return $finalPenalty;
    }

    /**
     * Synchronize tardiness / lateness for existing attendance records.
     *
     * @return array{total: int, updated: int, late: int, on_time: int, half_day: int, leave_deducted: int, penalty_updated: int}
     */
    public function syncLateness(int $ownerId, ?string $startDate = null, ?string $endDate = null, ?int $employeeId = null): array
    {
        $setting = CompanySetting::forAccount($ownerId)->first();

        $query = EmployeeAttendance::forAccount($ownerId)
            ->with(['employee.allowances', 'shift']);

        if (! empty($startDate) && ! empty($endDate)) {
            if ($startDate === $endDate) {
                $query->whereDate('attendance_date', $startDate);
            } else {
                $query->whereDate('attendance_date', '>=', $startDate)
                    ->whereDate('attendance_date', '<=', $endDate);
            }
        } elseif (! empty($startDate)) {
            $query->whereDate('attendance_date', $startDate);
        }

        if (! empty($employeeId)) {
            $query->where('employee_id', $employeeId);
        }

        $records = $query->get();
        $originalPenalties = $records->mapWithKeys(fn (EmployeeAttendance $attendance): array => [
            $attendance->id => (float) ($attendance->late_penalty ?? 0),
        ]);

        $result = [
            'total' => $records->count(),
            'updated' => 0,
            'late' => 0,
            'on_time' => 0,
            'half_day' => 0,
            'leave_deducted' => 0,
        ];

        foreach ($records as $attendance) {
            $employee = $attendance->employee;
            if ($employee && (bool) ($employee->is_whitelisted ?? false)) {
                $needsCleanup = $attendance->status === 'late'
                    || $attendance->late_minutes !== null
                    || $attendance->late_level !== null
                    || (float) ($attendance->late_penalty ?? 0) > 0
                    || (bool) ($attendance->is_half_day ?? false)
                    || $attendance->early_leave_minutes !== null
                    || (float) ($attendance->early_leave_penalty ?? 0) > 0;
                if ($needsCleanup) {
                    $attendance->updateQuietly([
                        'status' => $attendance->status === 'late' ? 'present' : $attendance->status,
                        'late_minutes' => null,
                        'late_level' => null,
                        'late_penalty' => 0.0,
                        'is_half_day' => false,
                        'early_leave_minutes' => null,
                        'early_leave_penalty' => 0.0,
                    ]);
                    $result['updated']++;
                }
                if ($attendance->status === 'present' || $attendance->status === 'wfa') {
                    $result['on_time']++;
                }

                continue;
            }

            $effectiveSetting = $this->effectivePenaltySetting($setting, $employee);
            $attendanceDate = Carbon::parse($attendance->attendance_date)->toDateString();

            // When check_in_at is missing
            if (empty($attendance->check_in_at)) {
                if ($attendance->status === 'late') {
                    $lateMinutes = (int) ($attendance->late_minutes ?? 0);
                    $isHalfDay = (bool) ($attendance->is_half_day ?? false);
                    $penalty = round($this->calculateLatePenalty($lateMinutes, $isHalfDay, $effectiveSetting, $employee), 2);

                    if ((float) ($attendance->late_penalty ?? 0) != $penalty) {
                        $attendance->updateQuietly(['late_penalty' => $penalty]);
                        $result['updated']++;
                    }
                    $result['late']++;
                    if ($isHalfDay) {
                        $result['half_day']++;
                    }
                } elseif ($attendance->status === 'present') {
                    $result['on_time']++;
                }

                continue;
            }

            // Resolve shift for this attendance
            $shift = $this->resolveShift([
                'shift_id' => $attendance->shift_id,
                'employee_id' => $attendance->employee_id,
                'attendance_date' => $attendanceDate,
                'check_in_at' => $attendance->check_in_at,
            ], $ownerId);

            $newShiftId = $shift?->id ?: $attendance->shift_id;

            if (! $shift || (bool) $shift->is_day_off || empty($shift->start_time)) {
                if (! $shift || (! $shift->is_day_off && ! $shift->is_wfa && empty($shift->start_time))) {
                    $penalty = $attendance->status === 'late'
                        ? round($this->calculateLatePenalty((int) ($attendance->late_minutes ?? 0), (bool) $attendance->is_half_day, $effectiveSetting, $employee), 2)
                        : 0.0;
                    if ((float) ($attendance->late_penalty ?? 0) !== $penalty) {
                        $attendance->updateQuietly(['late_penalty' => $penalty]);
                        $result['updated']++;
                    }
                }
                // Shift has no start time or is day off
                if ($attendance->status === 'late') {
                    $result['late']++;
                } elseif ($attendance->status === 'present') {
                    $result['on_time']++;
                }

                continue;
            }

            $timezone = $attendance->timezone ?: ($employee?->timezone ?: config('app.timezone'));
            $shiftStart = Carbon::parse($attendanceDate.' '.$shift->start_time, $timezone);
            $tolerance = (int) ($effectiveSetting?->late_tolerance_minutes ?? $shift->late_tolerance_minutes ?? 15);

            $latestAllowed = $shiftStart->copy()->addMinutes($tolerance)->endOfMinute();
            $checkIn = $attendance->check_in_at instanceof \DateTimeInterface
                ? Carbon::instance($attendance->check_in_at)->setTimezone($timezone)
                : Carbon::parse($attendance->check_in_at, config('app.timezone'))->setTimezone($timezone);

            if ($checkIn->gt($latestAllowed)) {
                // LATE
                $lateMinutes = (int) $shiftStart->diffInMinutes($checkIn);
                $cutoff = (int) ($effectiveSetting?->late_half_day_cutoff_minutes ?? 60);
                $isHalfDay = (bool) ($effectiveSetting?->late_half_day_enabled ?? false) && $lateMinutes >= $cutoff;
                $penalty = round($this->calculateLatePenalty($lateMinutes, $isHalfDay, $effectiveSetting, $employee), 2);
                $lateLevel = $isHalfDay ? 'half_day' : $this->lateLevel($lateMinutes);

                $hasChanges = $attendance->status !== 'late'
                    || (int) $attendance->late_minutes !== $lateMinutes
                    || $attendance->late_level !== $lateLevel
                    || (float) ($attendance->late_penalty ?? 0) != $penalty
                    || (bool) ($attendance->is_half_day ?? false) !== $isHalfDay
                    || (! empty($newShiftId) && (int) $attendance->shift_id !== (int) $newShiftId);

                if ($hasChanges) {
                    $update = [
                        'status' => 'late',
                        'late_minutes' => $lateMinutes,
                        'late_level' => $lateLevel,
                        'late_penalty' => $penalty,
                        'is_half_day' => $isHalfDay,
                    ];
                    if (! empty($newShiftId) && (int) $attendance->shift_id !== (int) $newShiftId) {
                        $update['shift_id'] = $newShiftId;
                    }
                    $attendance->updateQuietly($update);
                    $result['updated']++;
                }

                if ($isHalfDay && (bool) ($effectiveSetting?->late_half_day_deduct_leave ?? false)) {
                    $deducted = $this->syncHalfDayLeaveDeduction($ownerId, (int) $attendance->employee_id, $attendanceDate, $lateMinutes);
                    if ($deducted) {
                        $result['leave_deducted']++;
                    }
                }

                $result['late']++;
                if ($isHalfDay) {
                    $result['half_day']++;
                }
            } else {
                // ON TIME (PRESENT)
                $hasChanges = $attendance->status === 'late'
                    || $attendance->late_minutes !== null
                    || $attendance->late_level !== null
                    || (float) ($attendance->late_penalty ?? 0) > 0
                    || (bool) ($attendance->is_half_day ?? false)
                    || (! empty($newShiftId) && (int) $attendance->shift_id !== (int) $newShiftId);

                if ($hasChanges) {
                    $update = [
                        'status' => 'present',
                        'late_minutes' => null,
                        'late_level' => null,
                        'late_penalty' => 0.0,
                        'is_half_day' => false,
                    ];
                    if (! empty($newShiftId) && (int) $attendance->shift_id !== (int) $newShiftId) {
                        $update['shift_id'] = $newShiftId;
                    }
                    $attendance->updateQuietly($update);
                    $result['updated']++;
                }

                $result['on_time']++;
            }

            $attendance->refresh();
            if (! empty($attendance->check_out_at) && ! (bool) ($shift->is_wfa ?? false)) {
                $earlyEval = $this->evaluateEarlyLeave([
                    'employee_id' => $attendance->employee_id,
                    'status' => $attendance->status,
                    'check_out_at' => $attendance->check_out_at,
                ], $shift, $effectiveSetting, $attendanceDate, $timezone);

                if (
                    $attendance->early_leave_minutes !== $earlyEval['early_leave_minutes']
                    || (float) ($attendance->early_leave_penalty ?? 0) !== (float) $earlyEval['early_leave_penalty']
                ) {
                    $attendance->updateQuietly([
                        'early_leave_minutes' => $earlyEval['early_leave_minutes'],
                        'early_leave_penalty' => $earlyEval['early_leave_penalty'],
                    ]);
                    $result['updated']++;
                }
            }

            if (! empty($attendance->check_out_at) && (bool) ($effectiveSetting?->auto_overtime_from_attendance ?? false)) {
                app(AutoOvertimeService::class)->syncFromAttendance($attendance, $ownerId, $timezone);
            }
        }

        $result['penalty_updated'] = $records->filter(
            fn (EmployeeAttendance $attendance): bool => (float) ($attendance->late_penalty ?? 0) !== $originalPenalties[$attendance->id],
        )->count();

        return $result;
    }

    public function resolveStatusForAttendance(EmployeeAttendance $attendance, int $ownerId): string
    {
        return $this->resolveStatus([
            'employee_id' => $attendance->employee_id,
            'shift_id' => $attendance->shift_id,
            'attendance_date' => $attendance->attendance_date?->toDateString(),
            'status' => $attendance->status,
            'check_in_at' => $attendance->check_in_at,
        ], $ownerId);
    }

    /**
     * Detect whether a pre-midnight check-in should attach to tomorrow's early/midnight shift.
     *
     * @return array{attendance_date: string, schedule: EmployeeSchedule, shift: WorkShift|null}|null
     */
    public function resolveUpcomingMidnightShift(
        \App\Models\Employee $employee,
        Carbon $referenceTime,
        int $ownerId,
        string $timezone,
        int $earlyWindowMinutes = 180,
    ): ?array {
        $referenceLocal = $referenceTime->copy()->setTimezone($timezone);
        $todayStr = $referenceLocal->toDateString();
        $tomorrowStr = $referenceLocal->copy()->addDay()->toDateString();

        $tomorrowSchedule = EmployeeSchedule::query()
            ->where('user_id', $ownerId)
            ->where('employee_id', $employee->id)
            ->where('is_day_off', false)
            ->whereDate('work_date', $tomorrowStr)
            ->first();

        if (! $tomorrowSchedule) {
            return null;
        }

        $tomorrowShift = $this->findWorkShiftByCode($ownerId, $tomorrowSchedule->shift_code);
        $tomorrowStartTime = $tomorrowShift?->start_time ?? $tomorrowSchedule->start_time;

        if (! $tomorrowStartTime) {
            return null;
        }

        $tomorrowShiftStart = Carbon::parse($tomorrowStr.' '.$tomorrowStartTime, $timezone);
        $minutesUntilStart = $referenceLocal->diffInMinutes($tomorrowShiftStart, false);

        if ($minutesUntilStart < 0 || $minutesUntilStart > $earlyWindowMinutes) {
            return null;
        }

        $tomorrowHasAttendance = EmployeeAttendance::query()
            ->where('employee_id', $employee->id)
            ->whereDate('attendance_date', $tomorrowStr)
            ->where('is_backup', false)
            ->exists();

        if ($tomorrowHasAttendance) {
            return null;
        }

        $todaySchedule = EmployeeSchedule::query()
            ->where('user_id', $ownerId)
            ->where('employee_id', $employee->id)
            ->whereDate('work_date', $todayStr)
            ->first();

        $todayAttendance = EmployeeAttendance::query()
            ->where('employee_id', $employee->id)
            ->whereDate('attendance_date', $todayStr)
            ->where('is_backup', false)
            ->first();

        $todayCompleted = $todayAttendance !== null && $todayAttendance->check_out_at !== null;
        $todayNoWork = ! $todaySchedule || (bool) $todaySchedule->is_day_off;

        if (! $todayCompleted && ! $todayNoWork) {
            if ($todayAttendance !== null) {
                return null;
            }

            $todayShift = $this->findWorkShiftByCode($ownerId, $todaySchedule->shift_code);
            $todayStartTime = $todayShift?->start_time ?? $todaySchedule->start_time;
            if ($todayStartTime) {
                $todayShiftStart = Carbon::parse($todayStr.' '.$todayStartTime, $timezone);
                $minutesFromTodayStart = abs($referenceLocal->diffInMinutes($todayShiftStart, false));
                if ($minutesFromTodayStart <= $minutesUntilStart) {
                    return null;
                }
            }
        }

        return [
            'attendance_date' => $tomorrowStr,
            'schedule' => $tomorrowSchedule,
            'shift' => $tomorrowShift,
        ];
    }

    private function findWorkShiftByCode(int $ownerId, ?string $shiftCode): ?WorkShift
    {
        $normalized = mb_strtolower(trim((string) $shiftCode));
        if ($normalized === '') {
            return null;
        }

        return WorkShift::query()
            ->where('user_id', $ownerId)
            ->where(function ($query) use ($normalized): void {
                $query->whereRaw('LOWER(TRIM(code)) = ?', [$normalized])
                    ->orWhereRaw('LOWER(TRIM(name)) = ?', [$normalized]);
            })
            ->first();
    }

    public function resolveShift(array $data, int $ownerId, ?string $timezone = null): ?WorkShift
    {
        $schedule = null;
        if (! empty($data['employee_id']) && ! empty($data['attendance_date'])) {
            $schedule = EmployeeSchedule::query()
                ->where('user_id', $ownerId)
                ->where('employee_id', $data['employee_id'])
                ->whereDate('work_date', Carbon::parse($data['attendance_date'])->toDateString())
                ->first();
        }

        if ($schedule) {
            if (! empty($schedule->shift_code)) {
                $shift = $this->findWorkShiftByCode($ownerId, $schedule->shift_code);
                if ($shift) {
                    return $shift;
                }
            }

            if (! empty($schedule->start_time) && ! (bool) $schedule->is_day_off) {
                $shiftByTime = WorkShift::query()
                    ->where('user_id', $ownerId)
                    ->where('is_day_off', false)
                    ->where('start_time', $schedule->start_time)
                    ->when(! empty($schedule->end_time), fn ($q) => $q->where('end_time', $schedule->end_time))
                    ->first();
                if ($shiftByTime) {
                    return $shiftByTime;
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
                $offShift = WorkShift::query()
                    ->where('user_id', $ownerId)
                    ->where('is_day_off', true)
                    ->first();
                if ($offShift) {
                    return $offShift;
                }

                return new WorkShift([
                    'user_id' => $ownerId,
                    'name' => 'OFF',
                    'code' => 'OFF',
                    'is_day_off' => true,
                ]);
            }
        }

        if (! empty($data['shift_id'])) {
            $shift = WorkShift::query()
                ->where('user_id', $ownerId)
                ->whereKey($data['shift_id'])
                ->first();
            if ($shift) {
                return $shift;
            }
        }

        // Fallback: match by check_in_at if available against active non-day-off shifts
        if (! empty($data['check_in_at'])) {
            $timezone ??= config('app.timezone');
            $checkIn = $data['check_in_at'] instanceof \DateTimeInterface
            ? Carbon::instance($data['check_in_at'])->setTimezone($timezone)
            : Carbon::parse($data['check_in_at'], config('app.timezone'))->setTimezone($timezone);
            $checkInMinute = ((int) $checkIn->format('H')) * 60 + (int) $checkIn->format('i');

            $shifts = WorkShift::query()
                ->where('user_id', $ownerId)
                ->where('is_day_off', false)
                ->whereNotNull('start_time')
                ->get();

            if ($shifts->isNotEmpty()) {
                $bestShift = $shifts->map(function (WorkShift $shift) use ($checkInMinute): array {
                    $startMinute = ((int) substr((string) $shift->start_time, 0, 2)) * 60 + (int) substr((string) $shift->start_time, 3, 2);
                    $dist = abs($checkInMinute - $startMinute);
                    $dist = min($dist, 1440 - $dist);

                    return ['shift' => $shift, 'distance' => $dist];
                })->sortBy('distance')->first();

                if ($bestShift && $bestShift['distance'] <= 240) {
                    return $bestShift['shift'];
                }
            }
        }

        return WorkShift::query()
            ->where('user_id', $ownerId)
            ->where('is_day_off', false)
            ->whereNotNull('start_time')
            ->orderBy('id')
            ->first();
    }

    public function syncHalfDayLeaveDeduction(int $ownerId, int $employeeId, string $date, int $lateMinutes): bool
    {
        $existing = LeaveRequest::query()->withoutGlobalScopes()
            ->where('employee_id', $employeeId)
            ->where('leave_type', 'annual')
            ->whereDate('start_date', $date)
            ->where('reason', 'like', '%keterlambatan%')
            ->first();

        if ($existing) {
            return false;
        }

        try {
            $leave = LeaveRequest::query()->withoutGlobalScopes()->create([
                'user_id' => $ownerId,
                'employee_id' => $employeeId,
                'leave_type' => 'annual',
                'start_date' => $date,
                'end_date' => $date,
                'total_days' => 0.5,
                'reason' => "Cuti setengah hari otomatis karena keterlambatan {$lateMinutes} menit (tanggal {$date})",
                'status' => 'approved',
                'approved_at' => now(),
            ]);

            return (bool) app(LeaveBalanceService::class)->deductBalance($leave);
        } catch (\Throwable) {
            // Ignore if leave balance deduction fails or policy not found
            return false;
        }
    }

    public function lateLevel(int $lateMinutes): string
    {
        if ($lateMinutes <= 30) {
            return 'level_1';
        }

        if ($lateMinutes <= 60) {
            return 'level_2';
        }

        return 'level_3';
    }
}
