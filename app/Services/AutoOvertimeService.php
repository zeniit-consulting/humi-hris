<?php

namespace App\Services;

use App\Models\CompanySetting;
use App\Models\EmployeeAttendance;
use App\Models\EmployeeSchedule;
use App\Models\OvertimeRequest;
use App\Models\PublicHoliday;
use App\Models\WorkShift;
use Illuminate\Support\Carbon;

class AutoOvertimeService
{
    public const string AUTO_OVERTIME_REASON_PREFIX = 'Otomatis dari kelebihan jam absensi pulang';

    public function detectOvertime(EmployeeAttendance $attendance, int $ownerId, ?string $timezone = null): ?array
    {
        if (! $attendance->check_out_at || ! $attendance->attendance_date) {
            return null;
        }

        $setting = CompanySetting::forAccount($ownerId)->first();
        if (! ($setting?->overtime_prompt_enabled ?? true)) {
            return null;
        }

        $timezone = $this->resolveTimezone($attendance, $timezone);
        $shift = $this->resolveShift($attendance, $ownerId);
        if (! $shift || $shift->is_day_off || empty($shift->end_time)) {
            return null;
        }

        $date = $attendance->attendance_date->toDateString();
        $shiftEnd = Carbon::parse($date.' '.$shift->end_time, $timezone);
        if (! empty($shift->start_time) && $shift->end_time < $shift->start_time) {
            $shiftEnd->addDay();
        }
        $checkOut = Carbon::parse($attendance->check_out_at, config('app.timezone'))->setTimezone($timezone);
        if ($checkOut->lte($shiftEnd)) {
            return null;
        }
        $minutes = (int) $shiftEnd->diffInMinutes($checkOut);
        if ($minutes < 1 || $minutes <= (int) ($setting?->overtime_prompt_after_minutes ?? 0)) {
            return null;
        }

        $existing = OvertimeRequest::query()
            ->where('user_id', $ownerId)
            ->where('employee_id', $attendance->employee_id)
            ->whereDate('work_date', $date)
            ->where('is_event', false)
            ->whereIn('status', ['pending', 'approved'])
            ->latest('id')->first();
        $parameters = $existing
            ? ['date' => $date, 'view' => 'history']
            : [
                'from_attendance' => $attendance->id,
                'work_date' => $date,
                'start_time' => $shiftEnd->format('H:i'),
                'end_time' => $checkOut->format('H:i'),
            ];

        return [
            'excess_minutes' => $minutes,
            'shift_name' => $shift->name ?: $shift->code,
            'shift_end_at' => $shiftEnd->toIso8601String(),
            'check_out_at' => $checkOut->toIso8601String(),
            'timezone' => $timezone,
            'existing_overtime_id' => $existing?->id,
            'form_url' => route('portal.overtimes', $parameters, false),
        ];
    }

    public function syncFromAttendance(EmployeeAttendance $attendance, int $ownerId, ?string $timezone = null): ?OvertimeRequest
    {
        if (empty($attendance->check_out_at) || empty($attendance->employee_id) || empty($attendance->attendance_date)) {
            return null;
        }

        $timezone = $this->resolveTimezone($attendance, $timezone);
        $attendanceDate = Carbon::parse($attendance->attendance_date)->toDateString();

        // Religious holiday work counts as full overtime regardless of regular shift or auto-overtime toggle.
        $religiousHolidayOvertime = $this->syncReligiousHolidayAttendance($attendance, $ownerId, $attendanceDate, $timezone);
        if ($religiousHolidayOvertime !== null) {
            return $religiousHolidayOvertime;
        }

        $setting = CompanySetting::query()
            ->where('user_id', $ownerId)
            ->first();

        if (! $setting || ! $setting->auto_overtime_from_attendance) {
            return null;
        }

        $shift = $this->resolveShift($attendance, $ownerId);

        if (! $shift || $shift->is_day_off || empty($shift->end_time)) {
            $this->deleteStalePendingAutoOvertime($ownerId, (int) $attendance->employee_id, $attendanceDate);

            return null;
        }

        $shiftEnd = Carbon::parse($attendanceDate.' '.$shift->end_time, $timezone);

        if (! empty($shift->start_time) && $shift->end_time < $shift->start_time) {
            $shiftEnd = $shiftEnd->addDay();
        }

        $checkOut = Carbon::parse($attendance->check_out_at, config('app.timezone'))->setTimezone($timezone);

        if ($checkOut->lte($shiftEnd)) {
            $this->deleteStalePendingAutoOvertime($ownerId, (int) $attendance->employee_id, $attendanceDate);

            return null;
        }

        $excessMinutes = (int) $shiftEnd->diffInMinutes($checkOut);
        $minMinutes = max((int) ($setting->auto_overtime_min_minutes ?? 30), 1);

        if ($excessMinutes < $minMinutes) {
            $this->deleteStalePendingAutoOvertime($ownerId, (int) $attendance->employee_id, $attendanceDate);

            return null;
        }

        $totalHours = round($excessMinutes / 60, 2);
        $startTimeStr = $shiftEnd->format('H:i');
        $endTimeStr = $checkOut->format('H:i');
        $reason = self::AUTO_OVERTIME_REASON_PREFIX.' (Shift: '.($shift->name ?: $shift->code).')';

        $existing = OvertimeRequest::query()
            ->where('user_id', $ownerId)
            ->where('employee_id', $attendance->employee_id)
            ->whereDate('work_date', $attendanceDate)
            ->where('is_event', false)
            ->first();

        if ($existing) {
            if ($existing->status === 'pending') {
                $existing->update([
                    'start_time' => $startTimeStr,
                    'end_time' => $endTimeStr,
                    'break_minutes' => 0,
                    'total_hours' => $totalHours,
                    'reason' => $reason,
                ]);
            }

            return $existing;
        }

        return OvertimeRequest::create([
            'user_id' => $ownerId,
            'employee_id' => $attendance->employee_id,
            'work_date' => $attendanceDate,
            'start_time' => $startTimeStr,
            'end_time' => $endTimeStr,
            'break_minutes' => 0,
            'total_hours' => $totalHours,
            'reason' => $reason,
            'status' => 'pending',
            'is_event' => false,
            'notes' => null,
        ]);
    }

    /**
     * Re-sync existing attendances and pending auto-overtime rows after a WorkShift template is updated.
     */
    public function syncForShift(WorkShift $shift, int $ownerId): void
    {
        $scheduledKeys = EmployeeSchedule::query()
            ->where('user_id', $ownerId)
            ->where('shift_code', $shift->code)
            ->get(['employee_id', 'work_date'])
            ->mapWithKeys(fn (EmployeeSchedule $schedule): array => [
                $schedule->employee_id.'_'.$schedule->work_date->toDateString() => true,
            ])
            ->all();

        $attendances = EmployeeAttendance::query()
            ->where('user_id', $ownerId)
            ->whereNotNull('check_out_at')
            ->where(function ($query) use ($shift, $scheduledKeys): void {
                $query->where('shift_id', $shift->id);
                if (! empty($scheduledKeys)) {
                    $employeeIds = collect(array_keys($scheduledKeys))
                        ->map(static fn (string $key): int => (int) explode('_', $key)[0])
                        ->unique()
                        ->values()
                        ->all();
                    $query->orWhereIn('employee_id', $employeeIds);
                }
            })
            ->get();

        foreach ($attendances as $attendance) {
            $dateStr = $attendance->attendance_date?->toDateString();
            if (! $dateStr) {
                continue;
            }

            $key = $attendance->employee_id.'_'.$dateStr;
            if ((int) $attendance->shift_id !== (int) $shift->id && ! isset($scheduledKeys[$key])) {
                continue;
            }

            $this->syncFromAttendance($attendance, $ownerId);
        }
    }

    /**
     * Re-sync existing attendances and pending auto-overtime rows for modified employee schedule dates.
     *
     * @param  list<int>  $employeeIds
     */
    public function syncForScheduleDates(int $ownerId, array $employeeIds, string $startDate, string $endDate): void
    {
        if (empty($employeeIds)) {
            return;
        }

        $attendances = EmployeeAttendance::query()
            ->where('user_id', $ownerId)
            ->whereIn('employee_id', array_values(array_unique(array_map('intval', $employeeIds))))
            ->whereDate('attendance_date', '>=', $startDate)
            ->whereDate('attendance_date', '<=', $endDate)
            ->get();

        foreach ($attendances as $attendance) {
            $resolvedShift = $this->resolveShift($attendance, $ownerId);
            $nextShiftId = $resolvedShift?->id;
            if ($nextShiftId !== null && (int) $attendance->shift_id !== (int) $nextShiftId) {
                $attendance->updateQuietly(['shift_id' => $nextShiftId]);
                $attendance->refresh();
            }

            if ($attendance->check_out_at !== null) {
                $this->syncFromAttendance($attendance, $ownerId);
            }
        }
    }

    private function syncReligiousHolidayAttendance(
        EmployeeAttendance $attendance,
        int $ownerId,
        string $attendanceDate,
        string $timezone,
    ): ?OvertimeRequest {
        if (empty($attendance->check_in_at) || ! in_array($attendance->status, ['present', 'late', 'wfa'], true)) {
            return null;
        }

        $employee = $attendance->relationLoaded('employee')
            ? $attendance->employee
            : $attendance->employee()->first();

        if (! $employee) {
            return null;
        }

        $matchingHoliday = PublicHoliday::query()
            ->withoutGlobalScopes()
            ->where('user_id', $ownerId)
            ->whereDate('date', $attendanceDate)
            ->whereNotNull('religion')
            ->get()
            ->first(fn (PublicHoliday $holiday): bool => $holiday->matchesEmployeeReligion($employee));

        if (! $matchingHoliday) {
            return null;
        }

        $checkIn = Carbon::parse($attendance->check_in_at, config('app.timezone'))->setTimezone($timezone);
        $checkOut = Carbon::parse($attendance->check_out_at, config('app.timezone'))->setTimezone($timezone);
        $workedMinutes = (int) $checkIn->diffInMinutes($checkOut);

        if ($workedMinutes <= 0) {
            return null;
        }

        $totalHours = round($workedMinutes / 60, 2);
        $reason = sprintf('Lembur masuk hari libur keagamaan (%s - %s)', $matchingHoliday->name, $matchingHoliday->religion);

        $existing = OvertimeRequest::query()
            ->where('user_id', $ownerId)
            ->where('employee_id', $attendance->employee_id)
            ->whereDate('work_date', $attendanceDate)
            ->where('is_event', false)
            ->first();

        if ($existing) {
            if ($existing->status === 'pending' || str_starts_with((string) $existing->reason, 'Lembur masuk hari libur keagamaan')) {
                $existing->update([
                    'start_time' => $checkIn->format('H:i'),
                    'end_time' => $checkOut->format('H:i'),
                    'break_minutes' => 0,
                    'total_hours' => $totalHours,
                    'reason' => $reason,
                    'status' => 'approved',
                    'approved_at' => $existing->approved_at ?? now(),
                ]);
            }

            return $existing;
        }

        return OvertimeRequest::create([
            'user_id' => $ownerId,
            'employee_id' => $attendance->employee_id,
            'work_date' => $attendanceDate,
            'start_time' => $checkIn->format('H:i'),
            'end_time' => $checkOut->format('H:i'),
            'break_minutes' => 0,
            'total_hours' => $totalHours,
            'reason' => $reason,
            'status' => 'approved',
            'approved_at' => now(),
            'is_event' => false,
            'notes' => null,
        ]);
    }

    private function resolveShift(EmployeeAttendance $attendance, int $ownerId): ?WorkShift
    {
        $schedule = null;
        if (! empty($attendance->employee_id) && ! empty($attendance->attendance_date)) {
            $schedule = EmployeeSchedule::query()
                ->where('user_id', $ownerId)
                ->where('employee_id', $attendance->employee_id)
                ->whereDate('work_date', Carbon::parse($attendance->attendance_date)->toDateString())
                ->first();
        }

        if ($schedule) {
            if ((bool) $schedule->is_day_off) {
                return null;
            }

            if (! empty($schedule->shift_code)) {
                $shift = WorkShift::query()
                    ->where('user_id', $ownerId)
                    ->where('code', $schedule->shift_code)
                    ->first()
                    ?? WorkShift::query()
                        ->where('user_id', $ownerId)
                        ->where('name', $schedule->shift_code)
                        ->first();

                if ($shift) {
                    if ($attendance->exists && (int) $attendance->shift_id !== (int) $shift->id) {
                        $attendance->updateQuietly(['shift_id' => $shift->id]);
                    }

                    return $shift;
                }
            }

            if (! empty($schedule->end_time)) {
                return new WorkShift([
                    'user_id' => $ownerId,
                    'code' => $schedule->shift_code ?: 'CUSTOM',
                    'name' => $schedule->shift_code ?: 'Jadwal Kerja',
                    'start_time' => $schedule->start_time,
                    'end_time' => $schedule->end_time,
                    'is_day_off' => false,
                ]);
            }

            return null;
        }

        if (! empty($attendance->shift_id)) {
            return WorkShift::query()
                ->where('user_id', $ownerId)
                ->whereKey($attendance->shift_id)
                ->first();
        }

        return null;
    }

    private function resolveTimezone(EmployeeAttendance $attendance, ?string $timezone): string
    {
        $candidates = [
            $timezone,
            $attendance->timezone,
            $attendance->relationLoaded('employee') ? $attendance->employee?->timezone : $attendance->employee()->value('timezone'),
            config('app.timezone'),
        ];

        foreach ($candidates as $candidate) {
            $normalized = $this->normalizeTimezone($candidate);
            if ($normalized !== null) {
                return $normalized;
            }
        }

        return 'UTC';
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

    private function deleteStalePendingAutoOvertime(int $ownerId, int $employeeId, string $attendanceDate): void
    {
        OvertimeRequest::query()
            ->where('user_id', $ownerId)
            ->where('employee_id', $employeeId)
            ->whereDate('work_date', $attendanceDate)
            ->where('is_event', false)
            ->where('status', 'pending')
            ->where('reason', 'like', self::AUTO_OVERTIME_REASON_PREFIX.'%')
            ->delete();
    }
}
