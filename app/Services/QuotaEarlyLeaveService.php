<?php

namespace App\Services;

use App\Models\AttendanceCorrectionRequest;
use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\EmployeeSchedule;
use App\Models\User;
use App\Models\WorkShift;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuotaEarlyLeaveService
{
    public const TYPE = 'quota_early_leave';

    public function summary(Employee $employee, ?Carbon $now = null): ?array
    {
        $setting = CompanySetting::forAccount((int) $employee->user_id)->first();
        if ($setting?->work_hour_quota_enabled === false || $employee->is_whitelisted) {
            return null;
        }
        $timezone = $employee->timezone ?: config('app.timezone');
        $now ??= Carbon::now($timezone);
        $today = $now->copy()->setTimezone($timezone);
        $open = EmployeeAttendance::query()->where('user_id', $employee->user_id)->where('employee_id', $employee->id)
            ->whereNotNull('check_in_at')->whereNull('check_out_at')->where('is_backup', false)
            ->whereDate('attendance_date', '>=', $today->copy()->subDay()->toDateString())->whereDate('attendance_date', '<=', $today->toDateString())->latest('attendance_date')->first();
        $weekDate = $open ? Carbon::parse($open->attendance_date->toDateString(), $timezone) : $today;
        $start = $weekDate->copy()->startOfWeek(Carbon::MONDAY);
        $end = $start->copy()->endOfWeek(Carbon::SUNDAY);
        $marker = new EmployeeAttendance(['user_id' => $employee->user_id, 'employee_id' => $employee->id, 'attendance_date' => $weekDate->toDateString()]);
        $marker->id = -1;
        $quota = app(WorkHourQuotaService::class)->summarizeForAttendances((int) $employee->user_id, collect([$marker]), $setting, $now)[-1] ?? null;
        if (! $quota) {
            return null;
        }
        $requests = AttendanceCorrectionRequest::query()->where('user_id', $employee->user_id)->where('employee_id', $employee->id)
            ->where('request_type', self::TYPE)->whereDate('attendance_date', '>=', $start->toDateString())->whereDate('attendance_date', '<=', $end->toDateString())->latest('id')->get();
        $reserved = (int) $requests->where('status', 'approved')->sum('quota_early_leave_minutes');
        $surplus = max(0, $quota['worked_minutes'] - $quota['quota_minutes']);
        $available = max(0, $surplus - $reserved);
        $shiftEnd = $open ? $this->shiftEnd($open, $timezone) : null;
        $alreadyRequested = $open && $requests->contains(fn ($row) => $row->attendance_date->toDateString() === $open->attendance_date->toDateString() && in_array($row->status, ['pending', 'approved'], true));

        return $quota + [
            'surplus_minutes' => $surplus, 'surplus_label' => WorkHourQuotaService::formatMinutes($surplus),
            'available_minutes' => $available, 'available_label' => WorkHourQuotaService::formatMinutes($available),
            'reserved_minutes' => $reserved,
            'can_request_early_leave' => $available > 0 && $open && $shiftEnd && $shiftEnd->gt($now) && ! $alreadyRequested,
            'shift_end' => $shiftEnd?->toIso8601String(),
            'attendance_date' => $open?->attendance_date->toDateString(),
            'requests' => $requests->map(fn ($row) => [
                'id' => $row->id, 'date' => $row->attendance_date->toDateString(), 'time' => $row->check_out_at?->copy()->setTimezone($timezone)->format('H:i'),
                'minutes' => $row->quota_early_leave_minutes, 'status' => $row->status, 'rejection_reason' => $row->rejection_reason,
            ])->values()->all(),
        ];
    }

    public function submit(Employee $employee, Carbon $departure, string $reason): AttendanceCorrectionRequest
    {
        return DB::transaction(function () use ($employee, $departure, $reason) {
            $employee = Employee::query()->where('user_id', $employee->user_id)->lockForUpdate()->findOrFail($employee->id);
            $summary = $this->summary($employee);
            if (! ($summary['can_request_early_leave'] ?? false)) {
                throw ValidationException::withMessages(['departure_at' => 'Pengajuan membutuhkan surplus kuota, absensi aktif, dan belum ada pengajuan pulang awal pada tanggal ini.']);
            }
            $end = Carbon::parse($summary['shift_end']);
            $minutes = (int) ceil($departure->diffInMinutes($end, false));
            if ($departure->lt(now()) || $minutes <= 0 || $minutes > $summary['available_minutes']) {
                throw ValidationException::withMessages(['departure_at' => 'Waktu pulang harus setelah saat ini, sebelum akhir shift, dan durasinya tidak melebihi surplus kuota yang tersedia.']);
            }

            return AttendanceCorrectionRequest::query()->create([
                'user_id' => $employee->user_id, 'employee_id' => $employee->id,
                'attendance_date' => $summary['attendance_date'], 'timezone' => $employee->timezone,
                'request_type' => self::TYPE, 'check_out_at' => $departure->copy()->setTimezone(config('app.timezone')),
                'quota_early_leave_minutes' => $minutes, 'reason' => 'Pulang mendahului (surplus kuota): '.$reason, 'status' => 'pending',
            ]);
        });
    }

    public function approve(AttendanceCorrectionRequest $request, User $actor): void
    {
        DB::transaction(function () use ($request, $actor): void {
            $employee = Employee::query()->where('user_id', $request->user_id)->lockForUpdate()->findOrFail($request->employee_id);
            $locked = AttendanceCorrectionRequest::query()->lockForUpdate()->findOrFail($request->id);
            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['approval' => 'Pengajuan sudah diproses.']);
            }
            $summary = $this->summary($employee);
            if (! $summary || $summary['attendance_date'] !== $locked->attendance_date->toDateString()
                || $summary['available_minutes'] < $locked->quota_early_leave_minutes || ! $locked->check_out_at || $locked->check_out_at->lt(now())) {
                throw ValidationException::withMessages(['approval' => 'Surplus/absensi berubah atau waktu pulang yang diminta sudah lewat. Tolak pengajuan dan minta karyawan mengajukan ulang.']);
            }
            $locked->update(['status' => 'approved', 'approved_by' => $actor->id, 'approved_at' => now(), 'rejection_reason' => null]);
        });
    }

    public function exemptMinutes(int $ownerId, int $employeeId, string $date): int
    {
        return (int) AttendanceCorrectionRequest::query()->where('user_id', $ownerId)->where('employee_id', $employeeId)
            ->whereDate('attendance_date', $date)->where('request_type', self::TYPE)->where('status', 'approved')->max('quota_early_leave_minutes');
    }

    public function exemptionsForPeriod(int $ownerId, int $employeeId, string $start, string $end): array
    {
        return AttendanceCorrectionRequest::query()->where('user_id', $ownerId)->where('employee_id', $employeeId)
            ->where('request_type', self::TYPE)->where('status', 'approved')
            ->whereDate('attendance_date', '>=', $start)->whereDate('attendance_date', '<=', $end)
            ->get(['attendance_date', 'quota_early_leave_minutes'])
            ->groupBy(fn ($row) => $row->attendance_date->toDateString())
            ->map(fn ($rows) => (int) $rows->max('quota_early_leave_minutes'))->all();
    }

    /**
     * Batch-load quota early leave exemptions for multiple employees in one query.
     *
     * @param  list<int>  $employeeIds
     * @return array<int, array<string, int>>
     */
    public function exemptionsForEmployees(int $ownerId, array $employeeIds, string $start, string $end): array
    {
        if ($employeeIds === []) {
            return [];
        }

        $endNextDate = Carbon::parse($end)->addDay()->toDateString();

        return AttendanceCorrectionRequest::query()
            ->where('user_id', $ownerId)
            ->whereIn('employee_id', $employeeIds)
            ->where('request_type', self::TYPE)
            ->where('status', 'approved')
            ->where('attendance_date', '>=', $start)
            ->where('attendance_date', '<', $endNextDate)
            ->get(['employee_id', 'attendance_date', 'quota_early_leave_minutes'])
            ->groupBy('employee_id')
            ->map(fn ($rows) => $rows
                ->groupBy(fn ($row) => $row->attendance_date->toDateString())
                ->map(fn ($dayRows) => (int) $dayRows->max('quota_early_leave_minutes'))
                ->all())
            ->all();
    }

    private function shiftEnd(EmployeeAttendance $attendance, string $timezone): ?Carbon
    {
        $schedule = EmployeeSchedule::query()->where('user_id', $attendance->user_id)->where('employee_id', $attendance->employee_id)->whereDate('work_date', $attendance->attendance_date->toDateString())->first();
        $shift = $attendance->shift;
        if (! $shift && $schedule?->shift_code) {
            $shift = WorkShift::query()->where('user_id', $attendance->user_id)->where('code', $schedule->shift_code)->first();
        }
        if (($schedule?->is_day_off ?? $shift?->is_day_off) || $schedule?->is_wfa || $shift?->is_wfa) {
            return null;
        }
        $startTime = $schedule?->start_time ?: $shift?->start_time;
        $endTime = $schedule?->end_time ?: $shift?->end_time;
        if (! $startTime || ! $endTime) {
            return null;
        }
        $date = $attendance->attendance_date->toDateString();
        $start = Carbon::parse($date.' '.$startTime, $timezone);
        $end = Carbon::parse($date.' '.$endTime, $timezone);

        return $end->lte($start) ? $end->addDay() : $end;
    }
}
