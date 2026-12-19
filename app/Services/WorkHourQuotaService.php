<?php

namespace App\Services;

use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\EmployeeSchedule;
use App\Models\OvertimeRequest;
use App\Models\WorkShift;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class WorkHourQuotaService
{
    public const float DEFAULT_WEEKLY_QUOTA_HOURS = 40.0;

    public const string DEFAULT_ROUNDING_MODE = '30_minutes';

    /**
     * Compute weekly work-hour quota summaries keyed by attendance ID.
     *
     * @param  Collection<int, EmployeeAttendance>  $attendances
     * @return array<int, array{
     *     week_start: string,
     *     week_end: string,
     *     quota_hours: float,
     *     quota_minutes: int,
     *     worked_minutes: int,
     *     remaining_minutes: int,
     *     compensation_minutes: int,
     *     day_worked_minutes: int,
     *     day_expected_minutes: int,
     *     day_delta_minutes: int,
     *     worked_label: string,
     *     quota_label: string,
     *     remaining_label: string,
     *     compensation_label: string,
     *     day_delta_label: string,
     *     rounding_mode: string,
     *     status: string,
     * }>
     */
    public function summarizeForAttendances(
        int $ownerId,
        Collection $attendances,
        ?CompanySetting $setting = null,
        ?Carbon $asOf = null,
    ): array {
        if ($attendances->isEmpty()) {
            return [];
        }

        $setting ??= CompanySetting::query()->where('user_id', $ownerId)->first();
        if ($setting !== null && $setting->work_hour_quota_enabled === false) {
            return [];
        }

        $roundingMode = in_array($setting?->work_hour_quota_rounding, ['none', '30_minutes', '60_minutes'], true)
            ? (string) $setting->work_hour_quota_rounding
            : self::DEFAULT_ROUNDING_MODE;
        $defaultQuotaHours = (float) ($setting?->weekly_work_hour_quota ?? self::DEFAULT_WEEKLY_QUOTA_HOURS);
        if ($defaultQuotaHours <= 0) {
            $defaultQuotaHours = self::DEFAULT_WEEKLY_QUOTA_HOURS;
        }

        $employeeIds = $attendances->pluck('employee_id')->filter()->unique()->values();
        if ($employeeIds->isEmpty()) {
            return [];
        }

        $weekRanges = [];
        $minWeekStart = null;
        $maxWeekEnd = null;

        foreach ($attendances as $attendance) {
            if (! $attendance->attendance_date || ! $attendance->employee_id) {
                continue;
            }

            $date = Carbon::parse($attendance->attendance_date)->startOfDay();
            $weekStart = $date->copy()->startOfWeek(Carbon::MONDAY)->toDateString();
            $weekEnd = $date->copy()->endOfWeek(Carbon::SUNDAY)->toDateString();

            $weekRanges[$attendance->id] = [$weekStart, $weekEnd];

            if ($minWeekStart === null || $weekStart < $minWeekStart) {
                $minWeekStart = $weekStart;
            }
            if ($maxWeekEnd === null || $weekEnd > $maxWeekEnd) {
                $maxWeekEnd = $weekEnd;
            }
        }

        if ($minWeekStart === null || $maxWeekEnd === null) {
            return [];
        }

        $employeesById = Employee::query()
            ->where('user_id', $ownerId)
            ->whereIn('id', $employeeIds)
            ->get(['id', 'timezone', 'weekly_work_hour_quota', 'is_whitelisted'])
            ->keyBy('id');

        $shifts = WorkShift::query()
            ->where('user_id', $ownerId)
            ->get(['id', 'code', 'name', 'start_time', 'end_time', 'is_day_off', 'late_tolerance_minutes']);
        $shiftsById = $shifts->keyBy('id');
        $shiftsByCode = $shifts->keyBy('code');

        $weekAttendances = EmployeeAttendance::query()
            ->where('user_id', $ownerId)
            ->whereIn('employee_id', $employeeIds)
            ->whereDate('attendance_date', '>=', $minWeekStart)
            ->whereDate('attendance_date', '<=', $maxWeekEnd)
            ->when($asOf, fn ($query) => $query->whereDate('attendance_date', '<=', $asOf->toDateString()))
            ->get([
                'id',
                'employee_id',
                'shift_id',
                'attendance_date',
                'timezone',
                'status',
                'late_minutes',
                'early_leave_minutes',
                'check_in_at',
                'check_out_at',
                'break_duration_minutes',
                'break_start_at',
                'break_end_at',
            ]);

        $schedulesByKey = EmployeeSchedule::query()
            ->where('user_id', $ownerId)
            ->whereIn('employee_id', $employeeIds)
            ->whereDate('work_date', '>=', $minWeekStart)
            ->whereDate('work_date', '<=', $maxWeekEnd)
            ->get(['employee_id', 'work_date', 'shift_code', 'start_time', 'end_time', 'is_day_off'])
            ->keyBy(static fn (EmployeeSchedule $s): string => $s->employee_id.'_'.$s->work_date->toDateString());

        $approvedOvertimesByKey = OvertimeRequest::query()
            ->where('user_id', $ownerId)
            ->whereIn('employee_id', $employeeIds)
            ->where('status', 'approved')
            ->where('is_event', false)
            ->whereDate('work_date', '>=', $minWeekStart)
            ->whereDate('work_date', '<=', $maxWeekEnd)
            ->get(['employee_id', 'work_date', 'total_hours'])
            ->groupBy(static fn (OvertimeRequest $o): string => $o->employee_id.'_'.$o->work_date->toDateString());

        $dayMetricsByAttId = [];
        $weeklyBuckets = [];

        foreach ($weekAttendances as $att) {
            if (! $att->attendance_date) {
                continue;
            }

            $dateStr = $att->attendance_date->toDateString();
            $weekStart = Carbon::parse($dateStr)->startOfWeek(Carbon::MONDAY)->toDateString();
            $bucketKey = $att->employee_id.'_'.$weekStart;
            $emp = $employeesById->get($att->employee_id);
            if ($emp && (bool) ($emp->is_whitelisted ?? false)) {
                continue;
            }
            $tz = $this->normalizeTimezone($att->timezone)
                ?? $this->normalizeTimezone($emp?->timezone)
                ?? $this->normalizeTimezone(config('app.timezone'))
                ?? 'UTC';
            if ($asOf && $att->check_in_at) {
                if ($att->check_in_at->gt($asOf)) {
                    continue;
                }
                if ($att->check_out_at === null || $att->check_out_at->gt($asOf)) {
                    $att->check_out_at = $asOf;
                }
                if ($att->break_start_at && $att->break_end_at === null) {
                    $att->break_duration_minutes = (int) $att->break_duration_minutes + max(0, (int) $att->break_start_at->diffInMinutes($asOf, false));
                }
            }

            $schedule = $schedulesByKey->get($att->employee_id.'_'.$dateStr);
            $shift = $this->resolveShiftForDay($schedule, $att->shift_id, $shiftsById, $shiftsByCode);
            $isDayOff = $schedule ? (bool) $schedule->is_day_off : (bool) ($shift?->is_day_off ?? false);

            $startTimeStr = $shift?->start_time ?: $schedule?->start_time;
            $endTimeStr = $shift?->end_time ?: $schedule?->end_time;

            $expectedMinutes = 0;
            $shiftStart = null;
            $shiftEnd = null;
            if (! $isDayOff && ! empty($startTimeStr) && ! empty($endTimeStr)) {
                $shiftStart = Carbon::parse($dateStr.' '.$startTimeStr, $tz);
                $shiftEnd = Carbon::parse($dateStr.' '.$endTimeStr, $tz);
                if ($shiftEnd->lte($shiftStart)) {
                    $shiftEnd = $shiftEnd->addDay();
                }
                $expectedMinutes = (int) $shiftStart->diffInMinutes($shiftEnd);
            }

            $approvedOtMinutes = (int) round(
                (float) ($approvedOvertimesByKey->get($att->employee_id.'_'.$dateStr)?->sum('total_hours') ?? 0) * 60
            );

            $workedMinutes = 0;
            $deltaMinutes = 0;

            if ($att->status === 'on_leave') {
                $workedMinutes = $expectedMinutes;
                $deltaMinutes = 0;
            } elseif ($att->status === 'absent') {
                $workedMinutes = 0;
                $deltaMinutes = -$expectedMinutes;
            } elseif ($att->check_in_at !== null && $att->check_out_at !== null) {
                $checkIn = Carbon::parse($att->check_in_at, config('app.timezone'))->setTimezone($tz);
                $checkOut = Carbon::parse($att->check_out_at, config('app.timezone'))->setTimezone($tz);

                $effectiveStart = $checkIn;
                if ($shiftStart !== null) {
                    $tolerance = (int) ($setting?->late_tolerance_minutes ?? $shift?->late_tolerance_minutes ?? 15);
                    if ((int) ($att->late_minutes ?? 0) === 0 && $att->status === 'present' && $checkIn->lte($shiftStart->copy()->addMinutes($tolerance)->endOfMinute())) {
                        $effectiveStart = $shiftStart;
                    } elseif ($checkIn->lt($shiftStart)) {
                        $effectiveStart = $shiftStart;
                    }
                }

                $rawWorked = max(0, (int) $effectiveStart->diffInMinutes($checkOut, false));
                if (($att->break_duration_minutes ?? 0) > 0) {
                    $rawWorked = max(0, $rawWorked - (int) $att->break_duration_minutes);
                }

                // If approved non-event overtime exceeds raw clock-out extra, credit the remaining approved overtime.
                $rawExtra = max(0, $rawWorked - $expectedMinutes);
                if (! $asOf && $approvedOtMinutes > $rawExtra) {
                    $rawWorked += ($approvedOtMinutes - $rawExtra);
                }

                $rawDelta = $rawWorked - $expectedMinutes;
                $deltaMinutes = self::roundDeltaMinutes($rawDelta, $roundingMode);
                $workedMinutes = max(0, $expectedMinutes + $deltaMinutes);
            } elseif (! $asOf && $approvedOtMinutes > 0) {
                $deltaMinutes = self::roundDeltaMinutes($approvedOtMinutes - $expectedMinutes, $roundingMode);
                $workedMinutes = max(0, $expectedMinutes + $deltaMinutes);
            }

            $dayMetricsByAttId[$att->id] = [
                'worked_minutes' => $workedMinutes,
                'expected_minutes' => $expectedMinutes,
                'delta_minutes' => $deltaMinutes,
            ];

            if (! isset($weeklyBuckets[$bucketKey])) {
                $weeklyBuckets[$bucketKey] = [
                    'worked_minutes' => 0,
                    'compensation_minutes' => 0,
                ];
            }

            $weeklyBuckets[$bucketKey]['worked_minutes'] += $workedMinutes;
            $weeklyBuckets[$bucketKey]['compensation_minutes'] += $deltaMinutes;
        }

        $result = [];
        foreach ($attendances as $attendance) {
            if (! isset($weekRanges[$attendance->id])) {
                continue;
            }

            [$weekStart, $weekEnd] = $weekRanges[$attendance->id];
            $emp = $employeesById->get($attendance->employee_id);
            $quotaHours = (float) ($emp?->weekly_work_hour_quota ?? $defaultQuotaHours);
            if ($quotaHours <= 0) {
                $quotaHours = $defaultQuotaHours;
            }

            $quotaMinutes = (int) round($quotaHours * 60);
            $bucket = $weeklyBuckets[$attendance->employee_id.'_'.$weekStart] ?? [
                'worked_minutes' => 0,
                'compensation_minutes' => 0,
            ];

            $workedMinutes = $bucket['worked_minutes'];
            $remainingMinutes = max(0, $quotaMinutes - $workedMinutes);
            $compensationMinutes = $bucket['compensation_minutes'];
            $dayMetric = $dayMetricsByAttId[$attendance->id] ?? [
                'worked_minutes' => 0,
                'expected_minutes' => 0,
                'delta_minutes' => 0,
            ];

            $status = $compensationMinutes < 0
                ? 'deficit'
                : ($compensationMinutes > 0 ? 'surplus' : ($remainingMinutes === 0 ? 'fulfilled' : 'balanced'));

            $result[$attendance->id] = [
                'week_start' => $weekStart,
                'week_end' => $weekEnd,
                'quota_hours' => $quotaHours,
                'quota_minutes' => $quotaMinutes,
                'worked_minutes' => $workedMinutes,
                'remaining_minutes' => $remainingMinutes,
                'compensation_minutes' => $compensationMinutes,
                'day_worked_minutes' => $dayMetric['worked_minutes'],
                'day_expected_minutes' => $dayMetric['expected_minutes'],
                'day_delta_minutes' => $dayMetric['delta_minutes'],
                'worked_label' => self::formatMinutes($workedMinutes),
                'quota_label' => self::formatMinutes($quotaMinutes),
                'remaining_label' => self::formatMinutes($remainingMinutes),
                'compensation_label' => self::formatSignedMinutes($compensationMinutes),
                'day_delta_label' => self::formatSignedMinutes($dayMetric['delta_minutes']),
                'rounding_mode' => $roundingMode,
                'status' => $status,
            ];
        }

        return $result;
    }

    public static function roundDeltaMinutes(int $deltaMinutes, string $roundingMode): int
    {
        if ($deltaMinutes === 0 || $roundingMode === 'none') {
            return $deltaMinutes;
        }

        $step = $roundingMode === '60_minutes' ? 60 : 30;

        if ($deltaMinutes < 0) {
            return -(int) (ceil(abs($deltaMinutes) / $step) * $step);
        }

        return (int) (floor($deltaMinutes / $step) * $step);
    }

    public static function formatMinutes(int $minutes): string
    {
        $abs = abs($minutes);
        $hours = intdiv($abs, 60);
        $mins = $abs % 60;

        if ($hours > 0 && $mins > 0) {
            return "{$hours}j {$mins}m";
        }
        if ($hours > 0) {
            return "{$hours}j";
        }

        return "{$mins}m";
    }

    public static function formatSignedMinutes(int $minutes): string
    {
        if ($minutes === 0) {
            return '0m';
        }

        $prefix = $minutes > 0 ? '+' : '-';

        return $prefix.self::formatMinutes(abs($minutes));
    }

    /**
     * @param  Collection<int, WorkShift>  $shiftsById
     * @param  Collection<string, WorkShift>  $shiftsByCode
     */
    private function resolveShiftForDay(
        ?EmployeeSchedule $schedule,
        ?int $shiftId,
        Collection $shiftsById,
        Collection $shiftsByCode,
    ): ?WorkShift {
        if ($schedule) {
            if (! empty($schedule->shift_code)) {
                $matched = $shiftsByCode->get($schedule->shift_code);
                if ($matched) {
                    return $matched;
                }
            }

            return null;
        }

        return $shiftId ? $shiftsById->get($shiftId) : null;
    }

    private function normalizeTimezone(?string $timezone): ?string
    {
        if (! is_string($timezone)) {
            return null;
        }

        $trimmed = trim($timezone);
        if ($trimmed === '') {
            return null;
        }

        $mapped = match (strtoupper($trimmed)) {
            'WIB' => 'Asia/Jakarta',
            'WITA' => 'Asia/Makassar',
            'WIT' => 'Asia/Jayapura',
            default => $trimmed,
        };

        return in_array($mapped, timezone_identifiers_list(), true) ? $mapped : null;
    }
}
