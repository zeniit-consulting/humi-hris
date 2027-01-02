<?php

namespace App\Http\Controllers\Hris;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hris\StoreAttendanceRequest;
use App\Http\Requests\Hris\UpdateAttendanceRequest;
use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\EmployeeSchedule;
use App\Models\LeaveRequest;
use App\Models\WorkShift;
use App\Services\AttendanceStatusService;
use App\Services\MissingCheckoutLeaveSyncService;
use App\Services\WorkHourQuotaService;
use App\Support\AttendancePhoto;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class AttendanceController extends Controller
{
    /**
     * Display attendance page and monthly schedule panel.
     */
    public function index(Request $request): Response
    {
        $ownerId = $request->user()->accountOwnerId();

        $validated = $request->validate([
            'date' => ['nullable', 'date'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['nullable', 'string'],
            'employee_id' => ['nullable', 'integer', Rule::exists('employees', 'id')->where('user_id', $ownerId)],
            'sort_by' => ['nullable', 'in:employee,attendance_date,check_in_at,check_out_at'],
            'sort_dir' => ['nullable', 'in:asc,desc'],
            'per_page' => ['nullable', Rule::in([10, 25, 50, '10', '25', '50'])],
            'range' => ['nullable', 'in:today,this_week,this_month'],
            'horizontal_range' => ['nullable', 'in:this_week,this_month,custom'],
        ]);

        $perPage = in_array((int) ($validated['per_page'] ?? $request->input('per_page')), [10, 25, 50], true)
            ? (int) ($validated['per_page'] ?? $request->input('per_page'))
            : 10;

        $employees = Employee::query()
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get(['id', 'employee_code', 'first_name', 'last_name']);

        $startDate = $validated['start_date'] ?? $validated['date'] ?? today()->toDateString();
        $endDate = $validated['end_date'] ?? $validated['date'] ?? $startDate;

        $filters = [
            'date' => $startDate,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'status' => $validated['status'] ?? '',
            'employee_id' => isset($validated['employee_id']) ? (string) $validated['employee_id'] : '',
            'sort_by' => $validated['sort_by'] ?? 'attendance_date',
            'sort_dir' => $validated['sort_dir'] ?? 'desc',
            'per_page' => $perPage,
            'horizontal_range' => $validated['horizontal_range'] ?? 'this_week',
        ];

        $attendancesQuery = EmployeeAttendance::query()
            ->with(['employee:id,employee_code,first_name,last_name', 'shift:id,name', 'backupForEmployee:id,employee_code,first_name,last_name', 'backupByEmployee:id,employee_code,first_name,last_name'])
            ->when(
                $filters['start_date'] === $filters['end_date'],
                fn ($query) => $query->whereDate('attendance_date', $filters['start_date']),
                fn ($query) => $query->whereBetween('attendance_date', [$filters['start_date'], $filters['end_date']]),
            )
            ->when($filters['status'] !== '', fn ($query) => $query->where('status', $filters['status']))
            ->when($filters['employee_id'] !== '', fn ($query) => $query->where('employee_id', $filters['employee_id']));

        if ($filters['sort_by'] === 'attendance_date') {
            $attendancesQuery
                ->orderBy('attendance_date', $filters['sort_dir'])
                ->orderByRaw('check_in_at IS NULL')
                ->orderBy('check_in_at', $filters['sort_dir'])
                ->orderBy('id', $filters['sort_dir']);
        } elseif ($filters['sort_by'] === 'check_in_at') {
            $attendancesQuery
                ->orderByRaw('check_in_at IS NULL')
                ->orderBy('check_in_at', $filters['sort_dir']);
        } elseif ($filters['sort_by'] === 'check_out_at') {
            $attendancesQuery
                ->orderByRaw('check_out_at IS NULL')
                ->orderBy('check_out_at', $filters['sort_dir']);
        } else {
            $attendancesQuery->orderBy('attendance_date', 'desc')->orderBy('employee_id', $filters['sort_dir']);
        }

        $attendancesPaginator = $attendancesQuery
            ->paginate($perPage)
            ->withQueryString();

        $companySetting = CompanySetting::query()->where('user_id', $ownerId)->first();
        $workHourQuotaEnabled = (bool) ($companySetting?->work_hour_quota_enabled ?? true);
        $workHourQuotaRounding = (string) ($companySetting?->work_hour_quota_rounding ?? WorkHourQuotaService::DEFAULT_ROUNDING_MODE);
        $quotaByAttendanceId = $workHourQuotaEnabled
            ? app(WorkHourQuotaService::class)->summarizeForAttendances(
                $ownerId,
                collect($attendancesPaginator->items()),
                $companySetting,
            )
            : [];

        $employeeIds = collect($attendancesPaginator->items())
            ->pluck('employee_id')
            ->unique()
            ->values();

        $shiftLookup = $this->shiftLookup((int) $ownerId);

        $shiftByEmployee = $employeeIds->isEmpty()
            ? collect()
            : EmployeeSchedule::query()
                ->whereBetween('work_date', [$filters['start_date'], $filters['end_date']])
                ->whereIn('employee_id', $employeeIds)
                ->get()
                ->groupBy(fn (EmployeeSchedule $s) => $s->employee_id.'_'.$s->work_date->toDateString());

        $halfPayEnabled = (bool) ($companySetting?->daily_allowance_half_pay_enabled ?? false);
        $halfPayLateMinutes = (float) ($companySetting?->daily_allowance_late_hours ?? 2) * 60;
        $halfPayEarlyMinutes = (float) ($companySetting?->daily_allowance_early_hours ?? 2) * 60;
        $halfPayNames = array_map(
            fn ($name) => mb_strtolower(trim((string) $name)),
            $companySetting?->daily_allowance_half_pay_names ?? ['Tunjangan Makan', 'Tunjangan Transport'],
        );
        $halfPayAllowancesByEmployee = ($halfPayEnabled && $employeeIds->isNotEmpty())
            ? \App\Models\EmployeeAllowance::query()
                ->where('user_id', $ownerId)
                ->whereIn('employee_id', $employeeIds)
                ->where('is_active', true)
                ->get(['employee_id', 'name', 'calculation_type', 'amount', 'effective_start_date', 'effective_end_date'])
                ->filter(fn ($allowance) => \App\Models\EmployeeAllowance::normalizeCalculationType($allowance->calculation_type) === 'daily'
                    && (float) $allowance->amount > 0
                    && in_array(mb_strtolower(trim((string) $allowance->name)), $halfPayNames, true))
                ->groupBy('employee_id')
            : collect();

        $attendances = $attendancesPaginator->through(function (EmployeeAttendance $attendance) use (
            $shiftByEmployee,
            $quotaByAttendanceId,
            $shiftLookup,
            $halfPayEnabled,
            $halfPayLateMinutes,
            $halfPayEarlyMinutes,
            $halfPayAllowancesByEmployee,
        ) {
            $dateStr = $attendance->attendance_date?->format('Y-m-d') ?? '';
            $shiftSchedule = $shiftByEmployee->get($attendance->employee_id.'_'.$dateStr)?->first();
            $lateMinutes = (int) ($attendance->late_minutes ?? 0);
            $latePenalty = round((float) ($attendance->late_penalty ?? 0), 2);
            $earlyMinutes = (int) ($attendance->early_leave_minutes ?? 0);
            $earlyPenalty = round((float) ($attendance->early_leave_penalty ?? 0), 2);
            $isHalfDay = (bool) ($attendance->is_half_day ?? false);

            $penaltyBreakdown = [];
            if ($latePenalty > 0) {
                $penaltyBreakdown[] = [
                    'label' => $isHalfDay ? '1/2 hari dari gapok' : 'Denda keterlambatan',
                    'amount' => $latePenalty,
                ];
            }
            if ($earlyPenalty > 0) {
                $penaltyBreakdown[] = [
                    'label' => 'Denda pulang awal',
                    'amount' => $earlyPenalty,
                ];
            }
            if ($halfPayEnabled && ! (bool) ($attendance->is_backup ?? false) && ($lateMinutes > $halfPayLateMinutes || $earlyMinutes > $halfPayEarlyMinutes)) {
                foreach ($halfPayAllowancesByEmployee->get($attendance->employee_id, collect()) as $allowance) {
                    $effStart = $allowance->effective_start_date?->toDateString();
                    $effEnd = $allowance->effective_end_date?->toDateString();
                    if (($effStart && $dateStr < $effStart) || ($effEnd && $dateStr > $effEnd)) {
                        continue;
                    }
                    $shortName = (string) preg_replace('/^Tunjangan\s+/iu', 'Uang ', trim((string) $allowance->name));
                    $halfAmount = round((float) $allowance->amount * 0.5, 2);
                    if ($halfAmount > 0) {
                        $penaltyBreakdown[] = [
                            'label' => 'Pot. 50% '.$shortName,
                            'amount' => $halfAmount,
                        ];
                    }
                }
            }
            $totalPenalty = round(collect($penaltyBreakdown)->sum('amount'), 2);

            return [
                'id' => $attendance->id,
                'employee_id' => $attendance->employee_id,
                'employee_label' => $attendance->employee
                    ? $attendance->employee->employee_code.' - '.$attendance->employee->full_name
                    : '-',
                'attendance_date' => $dateStr,
                'timezone' => $this->validTimezone($attendance->timezone),
                'shift_name' => $this->resolveShiftName($shiftSchedule?->shift_code, $shiftLookup, $attendance->shift_id),
                'status' => $attendance->status,
                'is_backup' => (bool) ($attendance->is_backup ?? false),
                'backup_for_employee' => $attendance->backupForEmployee ? [
                    'id' => $attendance->backupForEmployee->id,
                    'employee_code' => $attendance->backupForEmployee->employee_code,
                    'full_name' => $attendance->backupForEmployee->full_name,
                ] : null,
                'backup_by_employee' => $attendance->backupByEmployee ? [
                    'id' => $attendance->backupByEmployee->id,
                    'employee_code' => $attendance->backupByEmployee->employee_code,
                    'full_name' => $attendance->backupByEmployee->full_name,
                ] : null,
                'late_minutes' => $attendance->late_minutes,
                'late_duration_label' => $this->formatLateDuration($attendance->late_minutes),
                'late_level' => $attendance->late_level,
                'late_penalty' => $latePenalty,
                'early_leave_minutes' => $attendance->early_leave_minutes,
                'early_leave_duration_label' => $this->formatLateDuration($attendance->early_leave_minutes),
                'early_leave_penalty' => $earlyPenalty,
                'total_penalty' => $totalPenalty,
                'penalty_breakdown' => $penaltyBreakdown,
                'is_half_day' => $isHalfDay,
                'check_in_at' => $attendance->check_in_at?->toIso8601String(),
                'check_in_latitude' => $attendance->check_in_latitude !== null ? (float) $attendance->check_in_latitude : null,
                'check_in_longitude' => $attendance->check_in_longitude !== null ? (float) $attendance->check_in_longitude : null,
                'break_start_at' => $attendance->break_start_at?->toIso8601String(),
                'break_end_at' => $attendance->break_end_at?->toIso8601String(),
                'break_duration_minutes' => $attendance->break_duration_minutes,
                'check_out_at' => $attendance->check_out_at?->toIso8601String(),
                'check_out_latitude' => $attendance->check_out_latitude !== null ? (float) $attendance->check_out_latitude : null,
                'check_out_longitude' => $attendance->check_out_longitude !== null ? (float) $attendance->check_out_longitude : null,
                'check_in_photo_url' => $attendance->check_in_photo_url,
                'check_out_photo_url' => $attendance->check_out_photo_url,
                'face_similarity_score' => $attendance->face_similarity_score !== null ? (float) $attendance->face_similarity_score : null,
                'has_photo' => ! empty($attendance->check_in_photo_url) || ! empty($attendance->check_out_photo_url),
                'notes' => $attendance->notes,
                'work_hour_quota' => $quotaByAttendanceId[$attendance->id] ?? null,
            ];
        });

        $todaySummaryRows = EmployeeAttendance::query()
            ->selectRaw('status, COUNT(*) as total')
            ->whereDate('attendance_date', today())
            ->groupBy('status')
            ->pluck('total', 'status');

        $chartRange = $validated['range'] ?? 'this_week';
        $today = Carbon::today();

        $chartStartDate = match ($chartRange) {
            'today' => $today->copy(),
            'this_month' => $today->copy()->startOfMonth(),
            default => $today->copy()->startOfWeek(),
        };

        $chartEndDate = match ($chartRange) {
            'today' => $today->copy(),
            'this_month' => $today->copy()->endOfMonth(),
            default => $today->copy(),
        };

        $dailyRaw = EmployeeAttendance::query()
            ->where('user_id', $ownerId)
            ->selectRaw('attendance_date, status, COUNT(*) as total')
            ->whereBetween('attendance_date', [$chartStartDate->toDateString(), $chartEndDate->toDateString()])
            ->groupBy('attendance_date', 'status')
            ->orderBy('attendance_date')
            ->get();

        $dailyGrouped = $dailyRaw->groupBy(
            fn (EmployeeAttendance $attendance) => $attendance->attendance_date->toDateString()
        );

        $dates = collect();
        $cursor = $chartStartDate->copy();

        while ($cursor->lte($chartEndDate)) {
            $dates->push($cursor->copy());
            $cursor = $cursor->addDay();
        }

        $activeEmployees = Employee::query()
            ->where('user_id', $ownerId)
            ->where('is_active', true)
            ->count();

        $attendanceChart = $dates->map(function ($date) use ($dailyGrouped, $activeEmployees) {
            $dateKey = $date->toDateString();
            $rows = collect($dailyGrouped->get($dateKey, []));
            $counts = $rows->pluck('total', 'status');

            $present = (int) ($counts['present'] ?? 0);
            $late = (int) ($counts['late'] ?? 0);
            $onLeave = (int) ($counts['on_leave'] ?? 0);
            $fallbackAbsent = max($activeEmployees - ($present + $late + $onLeave), 0);
            $absent = (int) ($counts['absent'] ?? $fallbackAbsent);

            $attendanceRate = $activeEmployees > 0
                ? round((($present + $late) / $activeEmployees) * 100, 1)
                : 0;

            return [
                'date' => $dateKey,
                'label' => $date->format('d M'),
                'present' => $present,
                'late' => $late,
                'on_leave' => $onLeave,
                'absent' => $absent,
                'attendance_rate' => $attendanceRate,
            ];
        })->values();

        $horizontalRange = $validated['horizontal_range'] ?? 'this_week';

        if ($horizontalRange === 'this_month') {
            $hStartDate = today()->startOfMonth();
            $hEndDate = today()->endOfMonth();
        } elseif ($horizontalRange === 'custom' && $filters['start_date'] !== $filters['end_date']) {
            $hStartDate = Carbon::parse($filters['start_date']);
            $hEndDate = Carbon::parse($filters['end_date']);
            if ($hEndDate->diffInDays($hStartDate) > 31) {
                $hEndDate = $hStartDate->copy()->addDays(31);
            }
        } else {
            $hStartDate = today()->startOfWeek();
            $hEndDate = today()->endOfWeek();
        }

        $allEmployees = Employee::query()
            ->where('user_id', $ownerId)
            ->where('is_active', true)
            ->when($filters['employee_id'] !== '', fn ($q) => $q->where('id', $filters['employee_id']))
            ->orderBy('employee_code')
            ->get(['id', 'employee_code', 'first_name', 'last_name', 'timezone', 'is_whitelisted']);

        $allAttendances = EmployeeAttendance::query()
            ->where('user_id', $ownerId)
            ->whereBetween('attendance_date', [$hStartDate->toDateString(), $hEndDate->toDateString()])
            ->when($filters['employee_id'] !== '', fn ($q) => $q->where('employee_id', $filters['employee_id']))
            ->get(['id', 'employee_id', 'attendance_date', 'status', 'timezone', 'check_in_at', 'check_out_at', 'late_minutes'])
            ->groupBy(fn ($a) => $a->employee_id.'_'.$a->attendance_date->toDateString());

        $allSchedules = EmployeeSchedule::query()
            ->where('user_id', $ownerId)
            ->whereBetween('work_date', [$hStartDate->toDateString(), $hEndDate->toDateString()])
            ->when($filters['employee_id'] !== '', fn ($q) => $q->where('employee_id', $filters['employee_id']))
            ->get(['id', 'employee_id', 'work_date', 'shift_code', 'is_day_off', 'is_wfa', 'start_time', 'end_time'])
            ->groupBy(fn ($s) => $s->employee_id.'_'.$s->work_date->toDateString());

        $allLeaves = LeaveRequest::query()
            ->where('user_id', $ownerId)
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $hEndDate->toDateString())
            ->whereDate('end_date', '>=', $hStartDate->toDateString())
            ->when($filters['employee_id'] !== '', fn ($q) => $q->where('employee_id', $filters['employee_id']))
            ->get(['id', 'employee_id', 'leave_type', 'start_date', 'end_date', 'reason']);

        $leavesByEmployeeDate = collect();
        foreach ($allLeaves as $l) {
            $lStart = Carbon::parse($l->start_date)->max($hStartDate);
            $lEnd = Carbon::parse($l->end_date)->min($hEndDate);
            for ($d = $lStart->copy(); $d->lte($lEnd); $d = $d->addDay()) {
                $leavesByEmployeeDate->put($l->employee_id.'_'.$d->toDateString(), $l);
            }
        }

        $hDates = collect();
        $curr = $hStartDate->copy();
        while ($curr->lte($hEndDate)) {
            $dayName = match ($curr->dayOfWeek) {
                Carbon::MONDAY => 'Sen',
                Carbon::TUESDAY => 'Sel',
                Carbon::WEDNESDAY => 'Rab',
                Carbon::THURSDAY => 'Kam',
                Carbon::FRIDAY => 'Jum',
                Carbon::SATURDAY => 'Sab',
                Carbon::SUNDAY => 'Min',
            };
            $hDates->push([
                'date' => $curr->toDateString(),
                'day_name' => $dayName,
                'day_num' => $curr->format('d'),
                'month_short' => $curr->translatedFormat('M'),
                'is_today' => $curr->isToday(),
                'is_weekend' => $curr->isWeekend(),
                'is_past' => $curr->lt(today()),
            ]);
            $curr = $curr->addDay();
        }

        $horizontalRows = $allEmployees->map(function (Employee $emp) use ($hDates, $allAttendances, $allSchedules, $leavesByEmployeeDate, $shiftLookup) {
            $days = [];
            $summary = [
                'present' => 0,
                'late' => 0,
                'on_leave' => 0,
                'absent' => 0,
                'missing' => 0,
                'wfa' => 0,
            ];

            foreach ($hDates as $dateInfo) {
                $dateKey = $dateInfo['date'];
                $sched = $allSchedules->get($emp->id.'_'.$dateKey)?->first();
                $att = $allAttendances->get($emp->id.'_'.$dateKey)?->first();
                $leave = $leavesByEmployeeDate->get($emp->id.'_'.$dateKey);

                $shiftCode = $sched?->shift_code;
                $isDayOff = (bool) ($sched?->is_day_off ?? false);
                $isWfa = (bool) ($sched?->is_wfa ?? false);

                if ($att) {
                    $status = $att->status;
                    if ($status === 'present' && ($att->late_minutes ?? 0) > 0) {
                        $status = 'late';
                    } elseif ($leave && ($status === 'absent' || $status === 'on_leave' || $att->check_in_at === null)) {
                        $status = 'on_leave';
                    }
                    if (isset($summary[$status])) {
                        $summary[$status]++;
                    }
                } else {
                    if ($leave) {
                        $status = 'on_leave';
                        $summary['on_leave']++;
                    } elseif ($isDayOff || $shiftCode === 'OFF' || ($dateInfo['is_weekend'] && ! $sched)) {
                        $status = 'off';
                    } elseif ((bool) ($emp->is_whitelisted ?? false)) {
                        $status = 'present';
                        $summary['present']++;
                    } elseif ($isWfa) {
                        $status = 'wfa';
                        $summary['wfa']++;
                    } elseif ($dateInfo['is_past'] || $dateInfo['is_today']) {
                        $status = 'missing';
                        $summary['missing']++;
                    } else {
                        $status = 'scheduled';
                    }
                }

                $leaveTypeLabel = match ($leave?->leave_type) {
                    'annual' => 'Cuti Tahunan',
                    'sick' => 'Izin Sakit',
                    'unpaid' => 'Cuti Tanpa Upah',
                    'other' => 'Izin Lainnya',
                    default => 'Cuti',
                };

                $statusLabel = match ($status) {
                    'present' => 'Hadir',
                    'late' => 'Terlambat'.($att && $att->late_minutes ? " ({$att->late_minutes}m)" : ''),
                    'on_leave' => $leaveTypeLabel,
                    'absent' => 'Absen',
                    'missing' => 'Tidak Absen',
                    'wfa' => 'WFA',
                    'off' => 'Libur (OFF)',
                    'scheduled' => 'Terjadwal',
                    default => ucfirst($status),
                };

                $cellShiftCode = $shiftCode ?: ($status === 'on_leave' ? 'CUTI' : ($status === 'off' ? 'OFF' : ($sched ? 'REG' : '-')));
                $cellShiftName = $shiftCode
                    ? $this->resolveShiftName($shiftCode, $shiftLookup)
                    : ($status === 'on_leave'
                        ? 'Cuti'
                        : ($status === 'off'
                            ? $this->resolveShiftName('OFF', $shiftLookup, defaultLabel: 'OFF')
                            : ($sched ? 'Reguler' : '-')));

                $rowTz = $this->validTimezone($att?->timezone) ?? $this->validTimezone($emp->timezone) ?? config('app.timezone');
                $checkInStr = $att?->check_in_at ? Carbon::parse($att->check_in_at, config('app.timezone'))->setTimezone($rowTz)->format('H:i') : null;
                $checkOutStr = $att?->check_out_at ? Carbon::parse($att->check_out_at, config('app.timezone'))->setTimezone($rowTz)->format('H:i') : null;

                $days[$dateKey] = [
                    'shift_code' => $cellShiftCode,
                    'shift_name' => $cellShiftName,
                    'status' => $status,
                    'status_label' => $statusLabel,
                    'check_in' => $checkInStr,
                    'check_out' => $checkOutStr,
                    'late_minutes' => $att?->late_minutes,
                ];
            }

            return [
                'employee_id' => $emp->id,
                'employee_code' => $emp->employee_code,
                'employee_name' => $emp->full_name,
                'days' => $days,
                'summary' => $summary,
            ];
        })->values();

        $horizontalView = [
            'dates' => $hDates->values(),
            'rows' => $horizontalRows,
            'range' => $horizontalRange,
            'start_date' => $hStartDate->toDateString(),
            'end_date' => $hEndDate->toDateString(),
        ];

        $todayPresent = (int) ($todaySummaryRows['present'] ?? 0);
        $todayLate = (int) ($todaySummaryRows['late'] ?? 0);
        $todayOnLeave = (int) ($todaySummaryRows['on_leave'] ?? 0);
        $todayFallbackAbsent = max($activeEmployees - ($todayPresent + $todayLate + $todayOnLeave), 0);

        return Inertia::render('hris/attendances/index', [
            'attendances' => $attendances,
            'attendanceChart' => $attendanceChart,
            'chartRange' => $chartRange,
            'horizontalView' => $horizontalView,
            'employees' => $employees->map(fn (Employee $employee) => [
                'id' => $employee->id,
                'label' => $employee->employee_code.' - '.$employee->full_name,
                'weekly_work_hour_quota' => $employee->weekly_work_hour_quota !== null ? (float) $employee->weekly_work_hour_quota : null,
            ]),
            'filters' => $filters,
            'todaySummary' => [
                'present' => $todayPresent,
                'late' => $todayLate,
                'on_leave' => $todayOnLeave,
                'absent' => (int) ($todaySummaryRows['absent'] ?? $todayFallbackAbsent),
            ],
            'statusOptions' => ['present', 'late', 'on_leave', 'wfa', 'absent'],
            'breakTrackingEnabled' => (bool) ($companySetting?->break_tracking_enabled ?? false),
            'workHourQuotaEnabled' => $workHourQuotaEnabled,
            'weeklyWorkHourQuota' => (float) ($companySetting?->weekly_work_hour_quota ?? WorkHourQuotaService::DEFAULT_WEEKLY_QUOTA_HOURS),
            'workHourQuotaRounding' => $workHourQuotaRounding,
        ]);
    }

    /**
     * Display a monthly attendance history for one employee.
     */
    public function showMonthly(Request $request, Employee $employee): Response
    {
        abort_unless($employee->user_id === $request->user()->accountOwnerId(), 404);

        $validated = $request->validate([
            'period' => ['nullable', 'date_format:Y-m'],
        ]);

        $period = $validated['period'] ?? today()->format('Y-m');
        $start = Carbon::createFromFormat('Y-m-d', $period.'-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $shiftLookup = $this->shiftLookup((int) $employee->user_id);

        $monthlyAttendances = EmployeeAttendance::query()
            ->with(['shift:id,code,name,start_time,end_time,is_day_off', 'backupForEmployee:id,employee_code,first_name,last_name', 'backupByEmployee:id,employee_code,first_name,last_name'])
            ->where('employee_id', $employee->id)
            ->whereBetween('attendance_date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('attendance_date')
            ->orderBy('id')
            ->get();
        $attendanceByDate = $monthlyAttendances->keyBy(fn (EmployeeAttendance $attendance) => $attendance->attendance_date->toDateString());

        $companySetting = CompanySetting::forAccount((int) $employee->user_id)->first();
        $quotaEnabled = (bool) ($companySetting?->work_hour_quota_enabled ?? true);
        $quotaSummary = ['enabled' => $quotaEnabled, 'exempt' => (bool) $employee->is_whitelisted, 'weeks' => [], 'month_worked_label' => null, 'month_worked_minutes' => null];
        if ($quotaEnabled && ! $employee->is_whitelisted) {
            // Virtual records request complete weekly buckets, including weeks with no attendance.
            $weekMarkers = collect();
            for ($week = $start->copy()->startOfWeek(Carbon::MONDAY), $index = 1; $week->lte($end); $week = $week->addWeek(), $index++) {
                $marker = new EmployeeAttendance([
                    'user_id' => $employee->user_id, 'employee_id' => $employee->id,
                    'attendance_date' => $week->copy()->max($start)->toDateString(),
                ]);
                $marker->id = -$index;
                $weekMarkers->push($marker);
            }
            $summaries = app(WorkHourQuotaService::class)->summarizeForAttendances(
                (int) $employee->user_id, $monthlyAttendances->concat($weekMarkers), $companySetting,
            );
            $monthMinutes = $monthlyAttendances->sum(fn ($attendance) => $summaries[$attendance->id]['day_worked_minutes'] ?? 0);
            $quotaSummary['month_worked_minutes'] = $monthMinutes;
            $quotaSummary['month_worked_label'] = WorkHourQuotaService::formatMinutes($monthMinutes);
            $quotaSummary['weeks'] = $weekMarkers->map(fn ($marker) => $summaries[$marker->id] ?? null)->filter()->values()->all();
        }

        $scheduleByDate = EmployeeSchedule::query()
            ->where('employee_id', $employee->id)
            ->whereBetween('work_date', [$start->toDateString(), $end->toDateString()])
            ->get(['work_date', 'shift_code', 'is_wfa', 'is_day_off'])
            ->keyBy(fn (EmployeeSchedule $schedule) => $schedule->work_date->toDateString());

        $leaves = LeaveRequest::query()
            ->where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->get(['id', 'leave_type', 'start_date', 'end_date', 'reason']);

        $leaveByDate = collect();
        foreach ($leaves as $leave) {
            $leaveStart = Carbon::parse($leave->start_date)->max($start);
            $leaveEnd = Carbon::parse($leave->end_date)->min($end);

            for ($d = $leaveStart->copy(); $d->lte($leaveEnd); $d = $d->addDay()) {
                $leaveByDate->put($d->toDateString(), $leave);
            }
        }

        $rows = collect();
        for ($date = $start->copy(); $date->lte($end); $date = $date->addDay()) {
            $dateKey = $date->toDateString();
            $attendance = $attendanceByDate->get($dateKey);
            $sched = $scheduleByDate->get($dateKey);
            $leave = $leaveByDate->get($dateKey);
            $isWfa = (bool) ($sched?->is_wfa ?? false);
            $isOff = (bool) ($sched?->is_day_off ?? false) || $sched?->shift_code === 'OFF';

            $leaveTypeLabel = match ($leave?->leave_type) {
                'annual' => 'Cuti Tahunan',
                'sick' => 'Izin Sakit',
                'unpaid' => 'Cuti Tanpa Upah',
                'other' => 'Izin Lainnya',
                default => 'Cuti',
            };
            $leaveNote = $leave ? ($leave->reason ? $leaveTypeLabel.': '.$leave->reason : $leaveTypeLabel) : null;

            if ($attendance) {
                $status = $attendance->status;
                $isMissing = false;
                $notes = $attendance->notes;

                if ($leave && ($status === 'absent' || $status === 'on_leave' || $attendance->check_in_at === null)) {
                    $status = 'on_leave';
                    $notes = $leaveNote ?? $notes;
                }

                $rows->push([
                    'id' => $attendance->id,
                    'attendance_date' => $dateKey,
                    'timezone' => $this->validTimezone($attendance->timezone),
                    'shift_name' => $this->resolveShiftName(
                        $sched?->shift_code,
                        $shiftLookup,
                        $attendance->shift_id,
                        $attendance->shift,
                        $status === 'on_leave' ? 'Cuti' : 'OFF',
                    ),
                    'status' => $status,
                    'is_backup' => (bool) ($attendance->is_backup ?? false),
                    'backup_for_employee' => $attendance->backupForEmployee ? [
                        'id' => $attendance->backupForEmployee->id,
                        'employee_code' => $attendance->backupForEmployee->employee_code,
                        'full_name' => $attendance->backupForEmployee->full_name,
                    ] : null,
                    'late_minutes' => $attendance->late_minutes,
                    'late_duration_label' => $this->formatLateDuration($attendance->late_minutes),
                    'late_level' => $attendance->late_level,
                    'late_penalty' => (float) ($attendance->late_penalty ?? 0),
                    'early_leave_minutes' => $attendance->early_leave_minutes,
                    'early_leave_duration_label' => $this->formatLateDuration($attendance->early_leave_minutes),
                    'early_leave_penalty' => (float) ($attendance->early_leave_penalty ?? 0),
                    'is_half_day' => (bool) ($attendance->is_half_day ?? false),
                    'check_in_at' => $attendance->check_in_at?->toIso8601String(),
                    'check_in_latitude' => $attendance->check_in_latitude !== null ? (float) $attendance->check_in_latitude : null,
                    'check_in_longitude' => $attendance->check_in_longitude !== null ? (float) $attendance->check_in_longitude : null,
                    'break_start_at' => $attendance->break_start_at?->toIso8601String(),
                    'break_end_at' => $attendance->break_end_at?->toIso8601String(),
                    'break_duration_minutes' => $attendance->break_duration_minutes,
                    'check_out_at' => $attendance->check_out_at?->toIso8601String(),
                    'check_out_latitude' => $attendance->check_out_latitude !== null ? (float) $attendance->check_out_latitude : null,
                    'check_out_longitude' => $attendance->check_out_longitude !== null ? (float) $attendance->check_out_longitude : null,
                    'check_in_photo_url' => $attendance->check_in_photo_url,
                    'check_out_photo_url' => $attendance->check_out_photo_url,
                    'face_similarity_score' => $attendance->face_similarity_score !== null ? (float) $attendance->face_similarity_score : null,
                    'has_photo' => ! empty($attendance->check_in_photo_url) || ! empty($attendance->check_out_photo_url),
                    'notes' => $notes,
                    'is_missing' => $isMissing,
                ]);
            } else {
                if ($leave) {
                    $status = 'on_leave';
                    $isMissing = false;
                    $notes = $leaveNote;
                } else {
                    if ((bool) ($employee->is_whitelisted ?? false) && ! $isOff) {
                        $status = 'present';
                        $isMissing = false;
                        $notes = 'Whitelist karyawan (tidak wajib absensi)';
                    } else {
                        $status = $isOff ? 'off' : ($isWfa ? 'wfa' : 'absent');
                        $isMissing = ! $isWfa && ! $isOff;
                        $notes = $isWfa ? 'Shift WFA (Bebas Absensi)' : null;
                    }
                }

                $rows->push([
                    'id' => null,
                    'attendance_date' => $dateKey,
                    'timezone' => $employee->timezone,
                    'shift_name' => $this->resolveShiftName(
                        $sched?->shift_code,
                        $shiftLookup,
                        defaultLabel: $leave ? 'Cuti' : 'OFF',
                    ),
                    'status' => $status,
                    'late_minutes' => null,
                    'late_level' => null,
                    'late_penalty' => 0.0,
                    'early_leave_minutes' => null,
                    'early_leave_penalty' => 0.0,
                    'is_half_day' => false,
                    'check_in_at' => null,
                    'check_in_latitude' => null,
                    'check_in_longitude' => null,
                    'break_start_at' => null,
                    'break_end_at' => null,
                    'break_duration_minutes' => null,
                    'check_out_at' => null,
                    'check_out_latitude' => null,
                    'check_out_longitude' => null,
                    'check_in_photo_url' => null,
                    'check_out_photo_url' => null,
                    'face_similarity_score' => null,
                    'has_photo' => false,
                    'notes' => $notes,
                    'is_missing' => $isMissing,
                ]);
            }
        }

        $summary = $rows
            ->countBy('status');

        return Inertia::render('hris/attendances/monthly', [
            'workHourQuota' => $quotaSummary,
            'employee' => [
                'id' => $employee->id,
                'employee_code' => $employee->employee_code,
                'full_name' => $employee->full_name,
                'label' => $employee->employee_code.' - '.$employee->full_name,
            ],
            'filters' => [
                'period' => $period,
            ],
            'period' => [
                'key' => $period,
                'label' => $start->translatedFormat('F Y'),
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
            ],
            'summary' => [
                'total' => $rows->count(),
                'present' => (int) ($summary['present'] ?? 0),
                'wfa' => (int) ($summary['wfa'] ?? 0),
                'late' => (int) ($summary['late'] ?? 0),
                'on_leave' => (int) ($summary['on_leave'] ?? 0),
                'absent' => (int) ($summary['absent'] ?? 0),
            ],
            'attendances' => $rows,
        ]);
    }

    public function syncMissingCheckouts(Request $request, MissingCheckoutLeaveSyncService $syncService): RedirectResponse
    {
        $validated = $request->validate(['date' => ['required', 'date']]);
        $result = $syncService->sync($request->user()->accountOwnerId(), $validated['date'], autoClockOut: false);

        return back()->with('success', "Sync lupa pulang selesai: {$result['checked']} absensi diperiksa, {$result['leave_deducted']} saldo cuti dipotong.");
    }

    public function syncLateness(Request $request, AttendanceStatusService $statusService): RedirectResponse
    {
        $ownerId = $request->user()->accountOwnerId();

        $validated = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'date' => ['nullable', 'date'],
            'employee_id' => ['nullable', 'integer', Rule::exists('employees', 'id')->where('user_id', $ownerId)],
            'all' => ['nullable', 'boolean'],
        ]);

        $startDate = $validated['start_date'] ?? $validated['date'] ?? null;
        $endDate = $validated['end_date'] ?? $validated['date'] ?? $startDate;

        if (! empty($validated['all'])) {
            $startDate = null;
            $endDate = null;
        }

        $employeeId = ! empty($validated['employee_id']) ? (int) $validated['employee_id'] : null;

        $result = $statusService->syncLateness($ownerId, $startDate, $endDate, $employeeId);

        $rangeInfo = $startDate && $endDate
            ? ($startDate === $endDate ? "tanggal {$startDate}" : "rentang {$startDate} s/d {$endDate}")
            : ($startDate ? "tanggal {$startDate}" : 'seluruh data presensi');

        $detailParts = ["{$result['total']} data diperiksa", "{$result['updated']} diperbarui", "{$result['late']} terlambat", "{$result['on_time']} tepat waktu", "{$result['penalty_updated']} nominal denda keterlambatan diperbarui"];
        if ($result['leave_deducted'] > 0) {
            $detailParts[] = "{$result['leave_deducted']} saldo cuti dipotong (setengah hari)";
        }

        return back()->with(
            'success',
            "Sinkronisasi keterlambatan selesai ({$rangeInfo}): ".implode(', ', $detailParts).'.'
        );
    }

    /**
     * Store new attendance record.
     */
    public function store(StoreAttendanceRequest $request, AttendanceStatusService $statusService): RedirectResponse
    {
        $validated = $request->validated();
        $ownerId = $request->user()->accountOwnerId();
        $timezone = $this->deviceTimezone($request);
        $this->normalizeAttendanceTimestamps($validated, $timezone);
        $validated['shift_id'] ??= $statusService->resolveShift($validated, $ownerId, $timezone)?->id;
        $validated = array_merge($validated, $statusService->resolveStatusAttributes($validated, $ownerId, $timezone));

        $attendance = EmployeeAttendance::updateOrCreate(
            [
                'employee_id' => $validated['employee_id'],
                'attendance_date' => $validated['attendance_date'],
            ],
            [
                'shift_id' => $validated['shift_id'] ?? null,
                'status' => $validated['status'],
                'timezone' => $timezone,
                'late_minutes' => $validated['late_minutes'] ?? null,
                'late_level' => $validated['late_level'] ?? null,
                'late_penalty' => $validated['late_penalty'] ?? 0,
                'early_leave_minutes' => $validated['early_leave_minutes'] ?? null,
                'early_leave_penalty' => $validated['early_leave_penalty'] ?? 0,
                'is_half_day' => (bool) ($validated['is_half_day'] ?? false),
                'check_in_at' => $validated['check_in_at'] ?? null,
                'break_start_at' => $validated['break_start_at'] ?? null,
                'break_end_at' => $validated['break_end_at'] ?? null,
                'break_duration_minutes' => EmployeeAttendance::resolveBreakDurationMinutes(
                    $validated['break_start_at'] ?? null,
                    $validated['break_end_at'] ?? null,
                ),
                'check_out_at' => $validated['check_out_at'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]
        );

        app(\App\Services\AutoOvertimeService::class)->syncFromAttendance($attendance, $ownerId, $timezone);

        return back();
    }

    /**
     * Update attendance record.
     */
    public function update(UpdateAttendanceRequest $request, EmployeeAttendance $employeeAttendance, AttendanceStatusService $statusService): RedirectResponse
    {
        $validated = $request->validated();
        $timezone = $this->deviceTimezone($request);
        $this->normalizeAttendanceTimestamps($validated, $timezone);
        $validated['timezone'] = $timezone;
        $statusInput = array_merge([
            'employee_id' => $employeeAttendance->employee_id,
            'shift_id' => $employeeAttendance->shift_id,
            'attendance_date' => $employeeAttendance->attendance_date?->toDateString(),
            'status' => $employeeAttendance->status,
            'check_in_at' => $employeeAttendance->check_in_at?->toIso8601String(),
            'check_out_at' => $employeeAttendance->check_out_at?->toIso8601String(),
        ], $validated);
        $validated = array_merge($validated, $statusService->resolveStatusAttributes($statusInput, $request->user()->accountOwnerId(), $timezone));

        if ($request->hasFile('check_in_photo')) {
            $file = $request->file('check_in_photo');
            $binary = file_get_contents($file->getRealPath());
            $ext = $file->getClientOriginalExtension() ?: 'jpg';
            $validated['check_in_photo_url'] = AttendancePhoto::storePhoto($binary, 'in', (int) $employeeAttendance->employee_id, $ext);
        } elseif (! empty($validated['check_in_photo']) && str_starts_with($validated['check_in_photo'], 'data:image/')) {
            $photoResult = AttendancePhoto::validate($validated['check_in_photo']);
            if ($photoResult['valid']) {
                $validated['check_in_photo_url'] = AttendancePhoto::storePhoto($photoResult['binary'], 'in', (int) $employeeAttendance->employee_id, $photoResult['ext'] ?? 'jpg');
            }
        }
        unset($validated['check_in_photo']);

        if ($request->hasFile('check_out_photo')) {
            $file = $request->file('check_out_photo');
            $binary = file_get_contents($file->getRealPath());
            $ext = $file->getClientOriginalExtension() ?: 'jpg';
            $validated['check_out_photo_url'] = AttendancePhoto::storePhoto($binary, 'out', (int) $employeeAttendance->employee_id, $ext);
        } elseif (! empty($validated['check_out_photo']) && str_starts_with($validated['check_out_photo'], 'data:image/')) {
            $photoResult = AttendancePhoto::validate($validated['check_out_photo']);
            if ($photoResult['valid']) {
                $validated['check_out_photo_url'] = AttendancePhoto::storePhoto($photoResult['binary'], 'out', (int) $employeeAttendance->employee_id, $photoResult['ext'] ?? 'jpg');
            }
        }
        unset($validated['check_out_photo']);

        $effectiveBreakStart = array_key_exists('break_start_at', $validated)
            ? $validated['break_start_at']
            : $employeeAttendance->break_start_at;
        $effectiveBreakEnd = array_key_exists('break_end_at', $validated)
            ? $validated['break_end_at']
            : $employeeAttendance->break_end_at;
        if ($effectiveBreakStart !== null && $effectiveBreakEnd !== null) {
            $validated['break_duration_minutes'] = EmployeeAttendance::resolveBreakDurationMinutes(
                $effectiveBreakStart,
                $effectiveBreakEnd,
            );
        } elseif ($effectiveBreakStart === null) {
            $validated['break_end_at'] = null;
            $validated['break_duration_minutes'] = null;
        }

        $employeeAttendance->update($validated);

        app(\App\Services\AutoOvertimeService::class)->syncFromAttendance($employeeAttendance, $request->user()->accountOwnerId(), $timezone);

        return back();
    }

    /**
     * Upload or re-upload attendance photo.
     */
    public function uploadPhoto(Request $request, EmployeeAttendance $employeeAttendance): RedirectResponse
    {
        $request->validate([
            'type' => ['required', 'in:in,out'],
            'photo' => ['required'],
        ]);

        $type = $request->input('type');
        $binary = null;
        $ext = 'jpg';

        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            $binary = file_get_contents($file->getRealPath());
            $ext = $file->getClientOriginalExtension() ?: 'jpg';
        } elseif (is_string($request->input('photo')) && str_starts_with($request->input('photo'), 'data:image/')) {
            $photoResult = AttendancePhoto::validate($request->input('photo'));
            if (! $photoResult['valid']) {
                return back()->withErrors(['photo' => $photoResult['error'] ?? 'Format foto tidak valid.']);
            }
            $binary = $photoResult['binary'];
            $ext = $photoResult['ext'] ?? 'jpg';
        }

        if ($binary === null) {
            return back()->withErrors(['photo' => 'File foto tidak ditemukan atau tidak valid.']);
        }

        $photoUrl = AttendancePhoto::storePhoto($binary, $type, (int) $employeeAttendance->employee_id, $ext);

        if ($type === 'in') {
            $employeeAttendance->update(['check_in_photo_url' => $photoUrl]);
        } else {
            $employeeAttendance->update(['check_out_photo_url' => $photoUrl]);
        }

        return back()->with('success', 'Foto kehadiran berhasil diperbarui.');
    }

    /**
     * Delete attendance record.
     */
    public function destroy(EmployeeAttendance $employeeAttendance): RedirectResponse
    {
        $employeeAttendance->delete();

        return back();
    }

    /**
     * Export attendance records to XLS or PDF file.
     */
    public function export(Request $request): SymfonyResponse
    {
        $ownerId = $request->user()->accountOwnerId();

        $validated = $request->validate([
            'date' => ['nullable', 'date'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['nullable', 'string'],
            'employee_id' => ['nullable', 'integer', Rule::exists('employees', 'id')->where('user_id', $ownerId)],
            'sort_by' => ['nullable', 'in:employee,attendance_date,check_in_at,check_out_at'],
            'sort_dir' => ['nullable', 'in:asc,desc'],
            'format' => ['nullable', 'in:xls,pdf'],
        ]);

        $startDate = $validated['start_date'] ?? $validated['date'] ?? today()->toDateString();
        $endDate = $validated['end_date'] ?? $validated['date'] ?? $startDate;
        $format = $validated['format'] ?? 'xls';

        $filters = [
            'date' => $startDate,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'status' => $validated['status'] ?? '',
            'employee_id' => isset($validated['employee_id']) ? (string) $validated['employee_id'] : '',
            'sort_by' => $validated['sort_by'] ?? 'attendance_date',
            'sort_dir' => $validated['sort_dir'] ?? 'desc',
            'format' => $format,
        ];

        $query = EmployeeAttendance::query()
            ->with(['employee:id,employee_code,first_name,last_name', 'shift:id,name', 'backupForEmployee:id,employee_code,first_name,last_name', 'backupByEmployee:id,employee_code,first_name,last_name'])
            ->when(
                $filters['start_date'] === $filters['end_date'],
                fn ($builder) => $builder->whereDate('attendance_date', $filters['start_date']),
                fn ($builder) => $builder->whereBetween('attendance_date', [$filters['start_date'], $filters['end_date']]),
            )
            ->when($filters['status'] !== '', fn ($builder) => $builder->where('status', $filters['status']))
            ->when($filters['employee_id'] !== '', fn ($builder) => $builder->where('employee_id', $filters['employee_id']));

        if ($filters['sort_by'] === 'attendance_date') {
            $query
                ->orderBy('attendance_date', $filters['sort_dir'])
                ->orderByRaw('check_in_at IS NULL')
                ->orderBy('check_in_at', $filters['sort_dir'])
                ->orderBy('id', $filters['sort_dir']);
        } elseif ($filters['sort_by'] === 'check_in_at') {
            $query->orderByRaw('check_in_at IS NULL')->orderBy('check_in_at', $filters['sort_dir']);
        } elseif ($filters['sort_by'] === 'check_out_at') {
            $query->orderByRaw('check_out_at IS NULL')->orderBy('check_out_at', $filters['sort_dir']);
        } else {
            $query->orderBy('attendance_date', 'desc')->orderBy('employee_id', $filters['sort_dir']);
        }

        $rows = $query->get();
        $company = CompanySetting::query()
            ->where('user_id', $ownerId)
            ->first();
        $workHourQuotaEnabled = (bool) ($company?->work_hour_quota_enabled ?? true);
        $quotaByAttendanceId = $workHourQuotaEnabled
            ? app(WorkHourQuotaService::class)->summarizeForAttendances($ownerId, $rows, $company)
            : [];
        $timezone = $this->deviceTimezone($request);
        $timezoneAbbr = $this->formatTimezoneAbbr($timezone);

        $statusLabels = [
            'present' => 'Hadir',
            'late' => 'Terlambat',
            'on_leave' => 'Cuti',
            'absent' => 'Absen',
        ];
        $dateRangeLabel = $filters['start_date'] === $filters['end_date']
            ? $filters['start_date']
            : "{$filters['start_date']} s/d {$filters['end_date']}";
        $companyName = $company?->name ?: 'Perusahaan';
        $companyDetails = $company?->details ?: '';
        $companyAddress = $company?->location_address ?: '';

        if ($format === 'pdf') {
            $companyLogoSrc = null;
            if ($company?->logo_path && Storage::disk('public')->exists($company->logo_path)) {
                $logoData = Storage::disk('public')->get($company->logo_path);
                $mime = Storage::disk('public')->mimeType($company->logo_path) ?: 'image/png';
                $companyLogoSrc = 'data:'.$mime.';base64,'.base64_encode($logoData);
            } elseif (file_exists(public_path('logo-color.png'))) {
                $logoData = file_get_contents(public_path('logo-color.png'));
                $companyLogoSrc = 'data:image/png;base64,'.base64_encode($logoData);
            }

            $mappedRows = $rows->map(function (EmployeeAttendance $row) use ($statusLabels, $timezone, $quotaByAttendanceId) {
                $rowTz = $this->validTimezone($row->timezone) ?? $timezone;
                $rowTzAbbr = $this->formatTimezoneAbbr($rowTz);

                $lateInfo = $row->late_minutes !== null && $row->late_minutes > 0
                    ? $this->formatLateDuration($row->late_minutes)
                    : '-';
                $quota = $quotaByAttendanceId[$row->id] ?? null;
                $quotaSummary = $quota
                    ? "{$quota['worked_label']} / {$quota['quota_label']} ({$quota['compensation_label']})"
                    : '-';

                return [
                    'attendance_date' => $row->attendance_date?->format('Y-m-d') ?? '-',
                    'employee_code' => $row->employee?->employee_code ?? '-',
                    'full_name' => $row->employee?->full_name ?? '-',
                    'shift_name' => $row->shift?->name ?? '-',
                    'status' => $row->status,
                    'status_label' => $statusLabels[$row->status] ?? $row->status,
                    'late_info' => $lateInfo,
                    'quota_summary' => $quotaSummary,
                    'check_in' => $this->localExportTime($row->check_in_at, $rowTz),
                    'check_out' => $this->localExportTime($row->check_out_at, $rowTz),
                    'timezone' => $rowTzAbbr,
                    'notes' => $row->notes,
                ];
            });

            $summary = [
                'total' => $rows->count(),
                'present' => $rows->where('status', 'present')->count(),
                'late' => $rows->where('status', 'late')->count(),
                'on_leave' => $rows->where('status', 'on_leave')->count(),
                'absent' => $rows->where('status', 'absent')->count(),
            ];

            $fileName = 'Laporan_Kehadiran_'.now()->format('Ymd_His').'.pdf';

            return Pdf::loadView('hris.attendances.export', [
                'documentTitle' => $fileName,
                'companyName' => $companyName,
                'companyDetails' => $companyDetails,
                'companyAddress' => $companyAddress,
                'companyLogoSrc' => $companyLogoSrc,
                'dateRangeLabel' => $dateRangeLabel,
                'statusFilterLabel' => $filters['status'] !== '' ? ($statusLabels[$filters['status']] ?? $filters['status']) : 'Semua',
                'timezoneAbbr' => $timezoneAbbr,
                'summary' => $summary,
                'workHourQuotaEnabled' => $workHourQuotaEnabled,
                'rows' => $mappedRows,
                'generatedAt' => now()->setTimezone($timezone)->locale('id')->translatedFormat('d F Y H:i'),
            ])
                ->setPaper('a4', 'landscape')
                ->download($fileName);
        }

        $fileName = 'attendances_'.now()->format('Ymd_His').'.xlsx';

        return response()->streamDownload(function () use ($ownerId, $rows, $companyName, $filters, $timezone, $timezoneAbbr, $statusLabels, $dateRangeLabel): void {
            $dates = [];
            $cursor = Carbon::parse($filters['start_date']);
            $end = Carbon::parse($filters['end_date']);
            while ($cursor->lte($end)) {
                $dates[] = $cursor->toDateString();
                $cursor->addDay();
            }

            $byEmployee = $rows->groupBy('employee_id');
            $employees = Employee::query()
                ->where('user_id', $ownerId)
                ->where('is_active', true)
                ->when($filters['employee_id'] !== '', fn ($q) => $q->whereKey((int) $filters['employee_id']))
                ->orderBy('first_name')
                ->orderBy('last_name')
                ->get(['id', 'employee_code', 'first_name', 'last_name']);

            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet;
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Rekap Kehadiran');

            $sheet->setCellValue('A1', $companyName.' - Rekap Kehadiran');
            $sheet->setCellValue('A2', 'Periode: '.$dateRangeLabel.' ('.$timezoneAbbr.')');

            $headerTopRow = 4;
            $headerSubRow = 5;

            $leftHeaders = ['Kode Pegawai', 'Nama Pegawai', 'Nama Shift'];
            foreach ($leftHeaders as $idx => $heading) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);
                $sheet->setCellValue($colLetter.$headerTopRow, $heading);
                $sheet->mergeCells("{$colLetter}{$headerTopRow}:{$colLetter}{$headerSubRow}");
                $sheet->getColumnDimension($colLetter)->setAutoSize(true);
            }

            $dateStartColIndex = count($leftHeaders) + 1;
            $dateEndColIndex = $dateStartColIndex + count($dates) - 1;
            $dateStartCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($dateStartColIndex);
            $dateEndCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($dateEndColIndex);
            $periodHeading = Carbon::parse($filters['start_date'])->locale('id')->translatedFormat('F Y');
            $sheet->setCellValue($dateStartCol.$headerTopRow, $periodHeading);
            if ($dateEndColIndex >= $dateStartColIndex) {
                $sheet->mergeCells("{$dateStartCol}{$headerTopRow}:{$dateEndCol}{$headerTopRow}");
            }

            foreach ($dates as $i => $d) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($dateStartColIndex + $i);
                $sheet->setCellValue($colLetter.$headerSubRow, Carbon::parse($d)->format('d'));
                $sheet->getColumnDimension($colLetter)->setAutoSize(true);
            }

            $rightHeaders = ['Total Hari Kerja', 'Total Libur', 'Total Cuti', 'Total Alfa'];
            foreach ($rightHeaders as $i => $heading) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($dateEndColIndex + 1 + $i);
                $sheet->setCellValue($colLetter.$headerTopRow, $heading);
                $sheet->mergeCells("{$colLetter}{$headerTopRow}:{$colLetter}{$headerSubRow}");
                $sheet->getColumnDimension($colLetter)->setAutoSize(true);
            }

            $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($dateEndColIndex + count($rightHeaders));
            $sheet->mergeCells("A1:{$lastCol}1");
            $sheet->mergeCells("A2:{$lastCol}2");
            $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
            $sheet->getStyle("A{$headerTopRow}:{$lastCol}{$headerSubRow}")->getFont()->setBold(true);
            $sheet->getStyle("A{$headerTopRow}:{$lastCol}{$headerSubRow}")->getAlignment()
                ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)
                ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
            $sheet->getStyle("A{$headerTopRow}:{$lastCol}{$headerSubRow}")->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFE2E8F0');

            $rowNum = $headerSubRow + 1;
            foreach ($employees as $emp) {
                $empRows = $byEmployee->get($emp->id, collect());
                $first = $empRows->first();
                $byDate = $empRows->keyBy(fn (EmployeeAttendance $r) => $r->attendance_date?->toDateString() ?? '');
                $workDays = $empRows->whereIn('status', ['present', 'late'])->count();
                $holidays = $empRows->whereIn('status', ['holiday', 'off'])->count();
                $leaves = $empRows->where('status', 'on_leave')->count();
                $absents = $empRows->where('status', 'absent')->count();

                $rowData = [
                    $emp->employee_code ?? '-',
                    $emp->full_name ?? '-',
                    $first?->shift?->name ?? '-',
                ];
                foreach ($dates as $d) {
                    $att = $byDate->get($d);
                    if (! $att) {
                        $rowData[] = '-';

                        continue;
                    }
                    $rowTz = $this->validTimezone($att->timezone) ?? $timezone;
                    $in = $this->localExportTime($att->check_in_at, $rowTz);
                    $out = $this->localExportTime($att->check_out_at, $rowTz);
                    $rowData[] = ($in !== '-' || $out !== '-') ? "{$in} - {$out}" : ($statusLabels[$att->status] ?? $att->status ?? '-');
                }
                array_push($rowData, $workDays, $holidays, $leaves, $absents);

                foreach ($rowData as $colIndex => $val) {
                    $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
                    $sheet->setCellValue($colLetter.$rowNum, $val);
                }
                $rowNum++;
            }

            if ($rowNum > $headerSubRow + 1) {
                $lastDataRow = $rowNum - 1;
                $sheet->getStyle("{$dateStartCol}".($headerSubRow + 1).":{$lastCol}{$lastDataRow}")
                    ->getAlignment()
                    ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            }

            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function updateWorkHourQuota(Request $request): RedirectResponse
    {
        $ownerId = $request->user()->accountOwnerId();

        $validated = $request->validate([
            'employee_id' => ['nullable', 'integer', Rule::exists('employees', 'id')->where('user_id', $ownerId)],
            'work_hour_quota_enabled' => ['nullable', 'boolean'],
            'weekly_work_hour_quota' => ['nullable', 'numeric', 'min:1', 'max:168'],
            'work_hour_quota_rounding' => ['nullable', 'string', 'in:none,30_minutes,60_minutes'],
        ]);

        if (! empty($validated['employee_id'])) {
            Employee::query()
                ->where('user_id', $ownerId)
                ->whereKey($validated['employee_id'])
                ->update([
                    'weekly_work_hour_quota' => $validated['weekly_work_hour_quota'] !== null
                        ? round((float) $validated['weekly_work_hour_quota'], 2)
                        : null,
                ]);

            return back()->with('success', 'Kuota jam kerja karyawan berhasil diperbarui.');
        }

        $setting = CompanySetting::query()->firstOrCreate(
            ['user_id' => $ownerId],
            ['name' => 'Perusahaan'],
        );

        $enabled = array_key_exists('work_hour_quota_enabled', $validated)
            ? (bool) $validated['work_hour_quota_enabled']
            : (bool) ($setting->work_hour_quota_enabled ?? true);

        if ($enabled && ($validated['weekly_work_hour_quota'] ?? null) === null) {
            return back()->withErrors([
                'weekly_work_hour_quota' => 'Kuota jam kerja mingguan perusahaan wajib diisi.',
            ]);
        }

        $updatePayload = [
            'work_hour_quota_enabled' => $enabled,
        ];
        if (($validated['weekly_work_hour_quota'] ?? null) !== null) {
            $updatePayload['weekly_work_hour_quota'] = round((float) $validated['weekly_work_hour_quota'], 2);
        }
        if (! empty($validated['work_hour_quota_rounding'])) {
            $updatePayload['work_hour_quota_rounding'] = $validated['work_hour_quota_rounding'];
        }

        $setting->update($updatePayload);

        return back()->with('success', 'Pengaturan kuota jam kerja berhasil diperbarui.');
    }

    private function formatTimezoneAbbr(?string $timezone): string
    {
        $tz = trim((string) $timezone);

        return match ($tz) {
            'Asia/Jakarta', 'Asia/Pontianak', 'WIB' => 'WIB',
            'Asia/Makassar', 'Asia/Ujung_Pandang', 'WITA' => 'WITA',
            'Asia/Jayapura', 'WIT' => 'WIT',
            default => str_contains($tz, 'Makassar') || str_contains($tz, 'WITA')
                ? 'WITA'
                : (str_contains($tz, 'Jayapura') || str_contains($tz, 'WIT') ? 'WIT' : 'WIB'),
        };
    }

    private function localExportTime(mixed $value, string $timezone): ?string
    {
        if (blank($value)) {
            return null;
        }

        return Carbon::parse($value, config('app.timezone'))->setTimezone($timezone)->format('H:i');
    }

    private function lateLevelLabel(?string $level): string
    {
        return match ($level) {
            'level_1' => 'Level 1',
            'level_2' => 'Level 2',
            'level_3' => 'Level 3',
            default => '-',
        };
    }

    public function formatLateDuration(?int $minutes): string
    {
        if ($minutes === null || $minutes <= 0) {
            return '-';
        }

        $hours = intdiv($minutes, 60);
        $mins = $minutes % 60;

        return "{$hours} jam {$mins} menit";
    }

    private function deviceTimezone(Request $request): string
    {
        $timezone = (string) $request->input('timezone', $request->header('X-Timezone', config('app.timezone')));

        return in_array($timezone, timezone_identifiers_list(), true)
            ? $timezone
            : config('app.timezone');
    }

    private function validTimezone(mixed $timezone): ?string
    {
        if (! is_string($timezone)) {
            return null;
        }

        $trimmed = trim($timezone);
        $mapped = match (strtoupper($trimmed)) {
            'WIB' => 'Asia/Jakarta',
            'WITA' => 'Asia/Makassar',
            'WIT' => 'Asia/Jayapura',
            default => $trimmed,
        };

        return in_array($mapped, timezone_identifiers_list(), true)
            ? $mapped
            : null;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function normalizeAttendanceTimestamps(array &$validated, string $timezone): void
    {
        foreach (['check_in_at', 'check_out_at', 'break_start_at', 'break_end_at'] as $key) {
            if (blank($validated[$key] ?? null)) {
                $validated[$key] = null;

                continue;
            }

            $value = (string) $validated[$key];

            $validated[$key] = preg_match('/(?:Z|[+-]\d{2}:?\d{2})$/', $value) === 1
                ? Carbon::parse($value)->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s')
                : Carbon::parse($value, $timezone)->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
        }
    }

    /**
     * Build shift lookup maps keyed by code and ID for an owner.
     *
     * @return array{by_code: Collection<string, string>, by_id: Collection<int, string>}
     */
    private function shiftLookup(int $ownerId): array
    {
        $shifts = WorkShift::query()
            ->where('user_id', $ownerId)
            ->get(['id', 'code', 'name']);

        $byCode = $shifts->mapWithKeys(function (WorkShift $shift): array {
            $name = trim((string) $shift->name);

            return [(string) $shift->code => $name !== '' ? $name : (string) $shift->code];
        });

        $byId = $shifts->mapWithKeys(function (WorkShift $shift): array {
            $name = trim((string) $shift->name);

            return [(int) $shift->id => $name !== '' ? $name : (string) $shift->code];
        });

        return [
            'by_code' => $byCode,
            'by_id' => $byId,
        ];
    }

    /**
     * Resolve display shift name from schedule shift_code with WorkShift fallbacks.
     *
     * @param  array{by_code: Collection<string, string>, by_id: Collection<int, string>}  $shiftLookup
     */
    private function resolveShiftName(
        ?string $shiftCode,
        array $shiftLookup,
        ?int $shiftId = null,
        ?WorkShift $fallbackShift = null,
        string $defaultLabel = 'OFF',
    ): string {
        $byCode = $shiftLookup['by_code'];
        $byId = $shiftLookup['by_id'];

        $normalizedCode = $shiftCode !== null ? trim($shiftCode) : '';
        if ($normalizedCode !== '') {
            $mapped = $byCode->get($normalizedCode);
            if ($mapped !== null && trim((string) $mapped) !== '') {
                return (string) $mapped;
            }

            if ($fallbackShift !== null && (string) $fallbackShift->code === $normalizedCode && trim((string) $fallbackShift->name) !== '') {
                return (string) $fallbackShift->name;
            }

            return $normalizedCode;
        }

        if ($shiftId !== null && $byId->has($shiftId)) {
            $mappedById = $byId->get($shiftId);
            if ($mappedById !== null && trim((string) $mappedById) !== '') {
                return (string) $mappedById;
            }
        }

        if ($fallbackShift !== null) {
            if (trim((string) $fallbackShift->name) !== '') {
                return (string) $fallbackShift->name;
            }
            if (trim((string) $fallbackShift->code) !== '') {
                return (string) $fallbackShift->code;
            }
        }

        $mappedDefault = $byCode->get($defaultLabel);
        if ($mappedDefault !== null && trim((string) $mappedDefault) !== '') {
            return (string) $mappedDefault;
        }

        return $defaultLabel;
    }
}
