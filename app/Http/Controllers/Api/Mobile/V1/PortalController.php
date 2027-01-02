<?php

namespace App\Http\Controllers\Api\Mobile\V1;

use App\Http\Controllers\Api\Concerns\InteractsWithMobileApiResponse;
use App\Http\Controllers\Api\Mobile\V1\Concerns\InteractsWithSelfService;
use App\Http\Controllers\Controller;
use App\Models\CompanyAssetAssignment;
use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\EmployeeLeaveBalance;
use App\Models\EmployeeSchedule;
use App\Models\EmployeeSurvey;
use App\Models\LeaveRequest;
use App\Models\NotificationAnnouncement;
use App\Models\OvertimeRequest;
use App\Models\PayrollRun;
use App\Models\SubCompanyAttendanceLocation;
use App\Models\User;
use App\Models\WorkShift;
use App\Services\AttendanceStatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PortalController extends Controller
{
    use InteractsWithMobileApiResponse, InteractsWithSelfService;

    public function summary(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $view = $request->validate(['view' => ['nullable', Rule::in(['full', 'home', 'attendance', 'context'])]])['view'] ?? 'full';
        $includeHome = in_array($view, ['full', 'home'], true);
        $includeAttendance = $view !== 'context';
        $includePolicy = in_array($view, ['full', 'attendance'], true);
        $employee = $this->resolveSelfServiceEmployee($user);
        $timezone = $this->deviceTimezone($request, $employee?->timezone);

        $today = Carbon::today($timezone);
        $period = $today->format('Y-m');

        $todayAttendance = null;
        $openAttendance = null;
        $annualLeaveDays = 0.0;
        $sickLeaveDays = 0.0;
        $attendancePenalty = 0.0;
        $availableShifts = collect();
        $todayShift = null;
        $upcomingLeaves = collect();
        $todayOvertimes = collect();
        $payrollRun = null;
        $payrollItem = null;
        $announcements = collect();
        $pendingSurveys = collect();
        $assignedAssets = collect();
        $companySetting = CompanySetting::query()
            ->where('user_id', $user->accountOwnerId())
            ->first();

        if ($employee) {
            $availableShifts = WorkShift::query()
                ->where('user_id', $user->accountOwnerId())
                ->orderBy('name')
                ->get(['id', 'code', 'name', 'start_time', 'end_time', 'is_day_off']);

            if ($includeAttendance) {
                $todayAttendance = EmployeeAttendance::query()
                    ->with(['shift:id,code,name,start_time,end_time,is_day_off'])
                    ->where('employee_id', $employee->id)
                    ->where('attendance_date', '>=', $today->toDateString())
                    ->where('attendance_date', '<', $today->copy()->addDay()->toDateString())
                    ->first();

                $openAttendance = EmployeeAttendance::query()
                    ->with(['shift:id,code,name,start_time,end_time,is_day_off'])
                    ->where('employee_id', $employee->id)
                    ->whereNull('check_out_at')
                    ->where('attendance_date', '>=', $today->copy()->subDay()->toDateString())
                    ->orderByDesc('attendance_date')
                    ->orderByDesc('id')
                    ->get()
                    ->first(fn (EmployeeAttendance $attendance): bool => $this->isCurrentOpenAttendance($attendance, Carbon::now($timezone), $timezone));

                $todayShift = EmployeeSchedule::query()
                    ->where('employee_id', $employee->id)
                    ->where('work_date', '>=', $today->toDateString())
                    ->where('work_date', '<', $today->copy()->addDay()->toDateString())
                    ->first();

                $todayShiftOption = $todayShift?->shift_code
                    ? $availableShifts->first(fn (WorkShift $shift): bool => mb_strtolower(trim((string) $shift->code)) === mb_strtolower(trim((string) $todayShift->shift_code))
                        || mb_strtolower(trim((string) $shift->name)) === mb_strtolower(trim((string) $todayShift->shift_code)))
                    : null;

                $upcomingMidnight = $openAttendance === null
                    ? app(AttendanceStatusService::class)->resolveUpcomingMidnightShift(
                        $employee,
                        Carbon::now($timezone),
                        $user->accountOwnerId(),
                        $timezone,
                    )
                    : null;

                $activeQuickShift = $upcomingMidnight ? $upcomingMidnight['schedule'] : $todayShift;
                $activeQuickShiftOption = $upcomingMidnight ? $upcomingMidnight['shift'] : $todayShiftOption;
                $targetAttendanceDate = $upcomingMidnight ? $upcomingMidnight['attendance_date'] : $today->toDateString();

            }
            if ($includeHome) {
                $leaveBalances = EmployeeLeaveBalance::query()
                    ->where('employee_id', $employee->id)
                    ->whereIn('leave_type', ['annual', 'sick'])
                    ->where('year', $today->year)
                    ->get()->keyBy('leave_type');
                $annualLeaveDays = $leaveBalances->get('annual')?->remainingBalance() ?? 0.0;
                $sickLeaveDays = $leaveBalances->get('sick')?->remainingBalance() ?? 0.0;

                [$periodStart, $periodEnd] = app(\App\Services\PayrollGenerationService::class)->calculatePeriodDates(
                    $period,
                    $companySetting,
                );
                // Recalculation belongs to attendance/sync/payroll writes, not every HOME read.
                $attendancePenalty = (bool) ($employee->is_whitelisted ?? false) ? 0.0 : (float) EmployeeAttendance::query()
                    ->where('employee_id', $employee->id)
                    ->where('attendance_date', '>=', $periodStart->toDateString())
                    ->where('attendance_date', '<', $periodEnd->copy()->addDay()->toDateString())
                    ->sum('late_penalty');

                $upcomingLeaves = LeaveRequest::query()
                    ->where('employee_id', $employee->id)
                    ->whereIn('status', ['pending', 'approved'])
                    ->where('end_date', '>=', $today->toDateString())
                    ->where('start_date', '<', $today->copy()->addDays(8)->toDateString())
                    ->orderBy('start_date')
                    ->limit(3)
                    ->get();

                $todayOvertimes = OvertimeRequest::query()
                    ->where('employee_id', $employee->id)
                    ->where('work_date', '>=', $today->toDateString())
                    ->where('work_date', '<', $today->copy()->addDay()->toDateString())
                    ->orderBy('start_time')
                    ->limit(2)
                    ->get();

                $payrollRun = PayrollRun::query()
                    ->with([
                        'items' => fn ($query) => $query
                            ->where('employee_id', $employee->id)
                            ->select(['id', 'payroll_run_id', 'employee_id', 'net_salary']),
                    ])
                    ->where('user_id', $employee->user_id)
                    ->where('period', $period)->released()
                    ->whereHas('items', fn ($q) => $q->where('employee_id', $employee->id))
                    ->latest('id')->first();

                $payrollItem = $payrollRun?->items?->first();

                $announcements = NotificationAnnouncement::query()
                    ->where('status', 'published')
                    ->where('channel', 'portal')
                    ->where(function ($query) use ($employee): void {
                        $query->where('audience', 'all');

                        if ($employee->is_active) {
                            $query->orWhere('audience', 'active_employees');
                        } else {
                            $query->orWhere('audience', 'inactive_employees');
                        }
                    })
                    ->where(function ($query) use ($today): void {
                        $query->whereNull('publish_at')
                            ->orWhere('publish_at', '<=', $today->copy()->endOfDay());
                    })
                    ->where(function ($query) use ($today): void {
                        $query->whereNull('expires_at')
                            ->orWhere('expires_at', '>=', $today->copy()->startOfDay());
                    })
                    ->latest('publish_at')
                    ->latest('id')
                    ->limit(3)
                    ->get();

                $pendingSurveys = EmployeeSurvey::query()
                    ->where('status', 'active')
                    ->where(function ($query) use ($today): void {
                        $query->whereNull('starts_at')
                            ->orWhere('starts_at', '<=', $today->copy()->endOfDay());
                    })
                    ->where(function ($query) use ($today): void {
                        $query->whereNull('ends_at')
                            ->orWhere('ends_at', '>=', $today->copy()->startOfDay());
                    })
                    ->latest('starts_at')
                    ->latest('id')
                    ->where(function ($query) use ($employee): void {
                        $query->where('is_anonymous', true)
                            ->orWhereDoesntHave('responses', fn ($responses) => $responses->where('employee_id', $employee->id));
                    })
                    ->limit(2)
                    ->get();

                $assignedAssets = CompanyAssetAssignment::query()
                    ->with('asset:id,name,asset_code,category')
                    ->where('employee_id', $employee->id)
                    ->whereNull('returned_at')
                    ->latest('issued_at')
                    ->latest('id')
                    ->limit(2)
                    ->get();
            }
        }

        $timeline = collect();

        if ($employee) {
            if ($todayAttendance) {
                $timeline->push([
                    'id' => 'attendance-'.$todayAttendance->id,
                    'type' => 'attendance',
                    'date' => $today->toDateString(),
                    'month_label' => strtoupper($today->translatedFormat('M')),
                    'day_label' => $today->format('d'),
                    'title' => match ($todayAttendance->status) {
                        'late' => 'Absensi tercatat terlambat',
                        'on_leave' => 'Sedang cuti hari ini',
                        'absent' => 'Absensi tercatat alpa',
                        default => 'Absensi tercatat',
                    },
                    'subtitle' => trim(implode(' • ', array_filter([
                        $todayAttendance->check_in_at ? 'Masuk '.$this->localTime($todayAttendance->check_in_at, $timezone, true) : null,
                        $todayAttendance->check_out_at ? 'Pulang '.$this->localTime($todayAttendance->check_out_at, $timezone, true) : 'Masih aktif',
                    ]))),
                    'chip' => $todayAttendance->status,
                ]);
            } else {
                $timeline->push([
                    'id' => 'attendance-pending-'.$today->toDateString(),
                    'type' => 'attendance_pending',
                    'date' => $today->toDateString(),
                    'month_label' => strtoupper($today->translatedFormat('M')),
                    'day_label' => $today->format('d'),
                    'title' => 'Absensi shift belum dibuat',
                    'subtitle' => 'Clock in masih tersedia hari ini.',
                    'chip' => 'pending',
                ]);
            }
        }

        foreach ($upcomingLeaves as $leave) {
            $startDate = Carbon::parse($leave->start_date);

            $timeline->push([
                'id' => 'leave-'.$leave->id,
                'type' => 'leave',
                'date' => $startDate->toDateString(),
                'month_label' => strtoupper($startDate->translatedFormat('M')),
                'day_label' => $startDate->format('d'),
                'title' => ucfirst($leave->leave_type).' cuti',
                'subtitle' => sprintf(
                    '%s sampai %s',
                    $startDate->translatedFormat('d M'),
                    Carbon::parse($leave->end_date)->translatedFormat('d M')
                ),
                'chip' => $leave->status,
            ]);
        }

        foreach ($todayOvertimes as $overtime) {
            $timeline->push([
                'id' => 'overtime-'.$overtime->id,
                'type' => 'overtime',
                'date' => $today->toDateString(),
                'month_label' => strtoupper($today->translatedFormat('M')),
                'day_label' => $today->format('d'),
                'title' => 'Pengajuan lembur',
                'subtitle' => sprintf(
                    '%s - %s • %s jam',
                    Carbon::parse($overtime->start_time)->format('H:i'),
                    Carbon::parse($overtime->end_time)->format('H:i'),
                    rtrim(rtrim(number_format((float) $overtime->total_hours, 2, '.', ''), '0'), '.')
                ),
                'chip' => $overtime->status,
            ]);
        }

        if ($payrollRun && $payrollItem) {
            $timeline->push([
                'id' => 'payroll-'.$payrollRun->id,
                'type' => 'payroll',
                'date' => $payrollRun->period_end?->toDateString() ?? $today->toDateString(),
                'month_label' => strtoupper(Carbon::parse($payrollRun->period_start ?? $today)->translatedFormat('M')),
                'day_label' => Carbon::parse($payrollRun->period_end ?? $today)->format('d'),
                'title' => 'Pratinjau payroll siap',
                'subtitle' => sprintf(
                    '%s • %s',
                    $period,
                    $payrollRun->is_saved ? 'Tersimpan' : 'Draf'
                ),
                'chip' => $payrollRun->is_saved ? 'saved' : 'draft',
            ]);
        }

        $hasApprovalLine = $employee ? app(\App\Services\ApprovalWorkflowService::class)->hasApprovalLine($employee) : false;

        $kasbonEnabled = (bool) ($companySetting?->portal_kasbon_enabled ?? true);
        $backupEnabled = (bool) ($companySetting?->backup_attendance_enabled ?? true);

        $inbox = $employee && $includeHome ? app(\App\Services\EmployeeInAppNotificationService::class)->inbox($user->accountOwnerId(), $employee->id) : ['items' => collect(), 'unread_count' => 0];
        $payload = [
            'work_hour_quota' => $includeHome && $employee ? app(\App\Services\QuotaEarlyLeaveService::class)->summary($employee) : null,
            'notifications' => $inbox['items'],
            'notification_unread_count' => $inbox['unread_count'],
            'user' => $this->userPayload($user),
            'company' => [
                'name' => $companySetting?->name,
                'logo_url' => $companySetting?->logo_path ? Storage::disk('public')->url($companySetting->logo_path) : null,
            ],
            'today' => [
                'date' => $today->toDateString(),
                'formatted' => $today->locale('id')->translatedFormat('l, d F'),
            ],
            'employee' => $this->employeePayload($employee, $includePolicy),
            'quick_action' => [
                'target_attendance_date' => $targetAttendanceDate ?? $today->toDateString(),
                'shift' => ($activeQuickShift ?? $todayShift) ? [
                    'id' => ($activeQuickShiftOption ?? $todayShiftOption)?->id ?? ($activeQuickShift ?? $todayShift)->id,
                    'code' => ($activeQuickShiftOption ?? $todayShiftOption)?->code ?? ($activeQuickShift ?? $todayShift)->shift_code,
                    'name' => ($activeQuickShiftOption ?? $todayShiftOption)?->name ?? ($activeQuickShift ?? $todayShift)->shift_code,
                    'start_time' => ($activeQuickShiftOption ?? $todayShiftOption)?->start_time ?? ($activeQuickShift ?? $todayShift)->start_time,
                    'end_time' => ($activeQuickShiftOption ?? $todayShiftOption)?->end_time ?? ($activeQuickShift ?? $todayShift)->end_time,
                    'is_day_off' => ($activeQuickShiftOption ?? $todayShiftOption)?->is_day_off ?? ($activeQuickShift ?? $todayShift)->is_day_off,
                ] : null,
                'attendance' => $todayAttendance ? [
                    'id' => $todayAttendance->id,
                    'attendance_date' => $todayAttendance->attendance_date?->format('Y-m-d'),
                    'status' => $todayAttendance->status,
                    'shift' => $todayAttendance->shift ? [
                        'id' => $todayAttendance->shift->id,
                        'code' => $todayAttendance->shift->code,
                        'name' => $todayAttendance->shift->name,
                        'start_time' => $todayAttendance->shift->start_time,
                        'end_time' => $todayAttendance->shift->end_time,
                        'is_day_off' => $todayAttendance->shift->is_day_off,
                    ] : null,
                    'check_in_at' => $this->localTimestamp($todayAttendance->check_in_at, $timezone),
                    'break_start_at' => $this->localTimestamp($todayAttendance->break_start_at, $timezone),
                    'break_end_at' => $this->localTimestamp($todayAttendance->break_end_at, $timezone),
                    'break_duration_minutes' => $todayAttendance->break_duration_minutes,
                    'check_out_at' => $this->localTimestamp($todayAttendance->check_out_at, $timezone),
                    'notes' => $todayAttendance->notes,
                ] : null,
                'open_attendance' => $openAttendance ? [
                    'id' => $openAttendance->id,
                    'attendance_date' => $openAttendance->attendance_date?->format('Y-m-d'),
                    'status' => $openAttendance->status,
                    'shift' => $openAttendance->shift ? [
                        'id' => $openAttendance->shift->id,
                        'code' => $openAttendance->shift->code,
                        'name' => $openAttendance->shift->name,
                        'start_time' => $openAttendance->shift->start_time,
                        'end_time' => $openAttendance->shift->end_time,
                        'is_day_off' => $openAttendance->shift->is_day_off,
                    ] : null,
                    'check_in_at' => $this->localTimestamp($openAttendance->check_in_at, $timezone),
                    'break_start_at' => $this->localTimestamp($openAttendance->break_start_at, $timezone),
                    'break_end_at' => $this->localTimestamp($openAttendance->break_end_at, $timezone),
                    'break_duration_minutes' => $openAttendance->break_duration_minutes,
                    'check_out_at' => $this->localTimestamp($openAttendance->check_out_at, $timezone),
                    'check_in_latitude' => $openAttendance->check_in_latitude,
                    'check_in_longitude' => $openAttendance->check_in_longitude,
                    'check_out_latitude' => $openAttendance->check_out_latitude,
                    'check_out_longitude' => $openAttendance->check_out_longitude,
                    'notes' => $openAttendance->notes,
                ] : null,
                'break_tracking_enabled' => (bool) ($companySetting?->break_tracking_enabled ?? false),
                'can_clock_in' => $employee !== null && $openAttendance === null && ($todayAttendance === null || ($upcomingMidnight ?? null) !== null),
                'can_clock_out' => $openAttendance !== null,
                'can_start_break' => (bool) ($companySetting?->break_tracking_enabled ?? false)
                    && $openAttendance !== null
                    && $openAttendance->check_in_at !== null
                    && $openAttendance->check_out_at === null
                    && $openAttendance->break_start_at === null,
                'can_end_break' => (bool) ($companySetting?->break_tracking_enabled ?? false)
                    && $openAttendance !== null
                    && $openAttendance->check_in_at !== null
                    && $openAttendance->check_out_at === null
                    && $openAttendance->break_start_at !== null
                    && $openAttendance->break_end_at === null,
                'hint' => $employee
                    ? ($openAttendance
                        ? 'Masih ada absensi yang belum pulang.'
                        : ($todayAttendance
                            ? ($todayAttendance->check_out_at
                                ? 'Absensi hari ini sudah selesai.'
                                : 'Pulang tersedia setelah shift selesai.')
                            : 'Belum ada absensi yang tercatat untuk hari ini.'))
                    : 'Tidak ada profil karyawan yang cocok dengan email akun ini.',
            ],
            'cards' => [
                'annual_leave_days' => $annualLeaveDays,
                'sick_leave_days' => $sickLeaveDays,
                'pending_surveys' => $pendingSurveys->count(),
                'assigned_assets' => $assignedAssets->count(),
                'attendance_penalty' => round($attendancePenalty, 2),
                'payroll_preview' => [
                    'period' => $period,
                    'is_saved' => $payrollRun?->is_saved ?? false,
                    'generated_at' => $payrollRun?->generated_at?->setTimezone($timezone)->toIso8601String(),
                    'net_salary' => $payrollItem?->net_salary,
                ],
            ],
            'announcements' => $announcements->map(fn (NotificationAnnouncement $announcement) => [
                'id' => $announcement->id,
                'title' => $announcement->title,
                'message' => $announcement->message,
                'publish_at' => $announcement->publish_at?->setTimezone($timezone)->toIso8601String(),
            ])->values(),
            'surveys' => $pendingSurveys->map(fn (EmployeeSurvey $survey) => [
                'id' => $survey->id,
                'title' => $survey->title,
                'description' => $survey->description,
                'is_anonymous' => (bool) $survey->is_anonymous,
                'questions_count' => count($survey->questions ?? []),
                'ends_at' => $survey->ends_at?->setTimezone($timezone)->toIso8601String(),
            ])->values(),
            'assets' => $assignedAssets->map(fn (CompanyAssetAssignment $assignment) => [
                'id' => $assignment->id,
                'asset_code' => $assignment->asset?->asset_code,
                'name' => $assignment->asset?->name ?? 'Aset perusahaan',
                'category' => $assignment->asset?->category,
                'issued_at' => $assignment->issued_at?->format('Y-m-d'),
                'condition_out' => $assignment->condition_out,
            ])->values(),
            'attendance_policy' => [
                'mode' => ($employee?->is_wfa || (bool) ($todayShift?->is_wfa)) ? 'wfa' : 'onsite',
                'is_whitelisted' => (bool) ($employee?->is_whitelisted ?? false),
                'attendance_required' => ! (bool) ($employee?->is_whitelisted ?? false),
                'employee_timezone' => $employee?->timezone,
                'active_timezone' => $timezone,
                'radius_meters' => (int) ($companySetting?->attendance_radius_meters ?? 100),
                'require_face_recognition' => (bool) ($companySetting?->require_face_recognition ?? false),
                'require_attendance_photo' => (bool) ($companySetting?->require_attendance_photo ?? false),
                'primary_location' => $companySetting?->location_latitude !== null && $companySetting?->location_longitude !== null ? [
                    'name' => $companySetting->location_name ?: 'Lokasi utama',
                    'address' => $companySetting->location_address,
                    'latitude' => (float) $companySetting->location_latitude,
                    'longitude' => (float) $companySetting->location_longitude,
                    'radius_meters' => (int) ($companySetting->attendance_radius_meters ?? 100),
                ] : null,
                'locations' => $includePolicy ? $this->attendanceLocationsForEmployee($employee, $companySetting) : collect(),
            ],
            'shift_options' => $availableShifts->map(fn (WorkShift $shift) => [
                'id' => $shift->id,
                'code' => $shift->code,
                'name' => $shift->name,
                'start_time' => $shift->start_time,
                'end_time' => $shift->end_time,
                'is_day_off' => $shift->is_day_off,
            ])->values(),
            'timeline' => $timeline
                ->sortBy('date')
                ->take(6)
                ->values(),
            'features' => [
                'exit_checklist' => $employee && \App\Models\EmployeeChecklist::forAccount((int) $employee->user_id)->where('employee_id', $employee->id)->where('type', 'offboarding')->exists(),
                'business_travel' => (bool) $companySetting?->business_travel_enabled,
                'medical_benefits' => (bool) $companySetting?->medical_benefits_enabled,
                'company_savings' => (bool) $companySetting?->company_saving_enabled,
                'kasbon' => $kasbonEnabled,
                'approvals' => $hasApprovalLine,
                'backup_attendance' => $backupEnabled,
            ],
            'overtime_events' => collect($companySetting?->overtime_events ?? [])
                ->filter(function (array $event) use ($employee) {
                    $positionIds = $event['position_ids'] ?? [];
                    if (empty($positionIds)) {
                        return true;
                    }

                    return $employee && in_array((int) $employee->position_id, array_map('intval', (array) $positionIds), true);
                })
                ->values()
                ->all(),
            'links' => array_filter([
                'attendance' => route('portal.attendance'),
                'backup_attendance' => $backupEnabled
                    ? route('portal.backup-attendance')
                    : null,
                'schedules' => route('portal.schedules'),
                'company_savings' => route('portal.company-savings'),
                'leaves' => route('portal.leaves'),
                'overtimes' => route('portal.overtimes'),
                'kasbons' => $kasbonEnabled
                    ? route('portal.kasbons')
                    : null,
                'reimbursements' => route('portal.reimbursements'),
                'business_trips' => $companySetting?->business_travel_enabled ? '/portal/business-trips' : null,
                'exit_checklist' => '/portal/exit-checklist',
                'payroll' => route('portal.payroll'),
                'activity' => route('portal.activity'),
                'activity_logs' => route('portal.activity.logs'),
                'client_visits' => route('portal.activity.client-visits'),
                'performance_activity' => route('portal.activity.performance'),
                'reprimands' => route('portal.reprimands'),
                'approvals' => $hasApprovalLine ? route('portal.approvals') : null,
                'profile' => route('portal.profile'),
                'dashboard' => route('portal.index'),
            ]),
        ];
        if (! $includeHome) {
            foreach (['cards', 'announcements', 'surveys', 'assets', 'timeline', 'notifications', 'notification_unread_count'] as $key) {
                unset($payload[$key]);
            }
        }
        if (! $includePolicy) {
            unset($payload['attendance_policy']);
        }
        if (! $includeAttendance) {
            unset($payload['quick_action']);
        }

        return $this->success($payload);
    }

    /**
     * @return array<string, mixed>
     */
    private function employeePayload(?Employee $employee, bool $includeEmbedding): ?array
    {
        if (! $employee) {
            return null;
        }
        $payload = [
            'id' => $employee->id,
            'employee_code' => $employee->employee_code,
            'full_name' => $employee->full_name,
            'email' => $employee->email,
            'employment_status' => $employee->employment_status,
            'employment_type' => $employee->employment_type,
            'is_wfa' => $employee->is_wfa,
            'is_whitelisted' => (bool) ($employee->is_whitelisted ?? false),
            'face_enrolled' => ! empty($employee->face_embedding),
            'face_embedding' => $employee->face_embedding,
            'face_photo_url' => $employee->face_photo_url,
            'division' => $employee->division ? [
                'id' => $employee->division->id,
                'name' => $employee->division->name,
            ] : null,
            'position' => $employee->position ? [
                'id' => $employee->position->id,
                'name' => $employee->position->name,
            ] : null,
        ];
        if (! $includeEmbedding) {
            unset($payload['face_embedding']);
        }

        return $payload;
    }

    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'parent_user_id' => $user->parent_user_id,
            'account_owner_id' => $user->accountOwnerId(),
            'email_verified_at' => $user->email_verified_at?->toDateTimeString(),
            'created_at' => $user->created_at?->toDateTimeString(),
        ];
    }

    private function deviceTimezone(Request $request, ?string $fallback = null): string
    {
        $timezone = (string) $request->header('X-Timezone', '');

        if (in_array($timezone, timezone_identifiers_list(), true)) {
            return $timezone;
        }

        return $fallback !== null && in_array($fallback, timezone_identifiers_list(), true)
            ? $fallback
            : config('app.timezone');
    }

    private function isCurrentOpenAttendance(EmployeeAttendance $attendance, Carbon $referenceTime, string $timezone): bool
    {
        return app(\App\Services\AttendanceStatusService::class)->isOpenAttendanceActive($attendance, $referenceTime, $timezone);
    }

    private function localTimestamp(mixed $value, string $timezone): ?string
    {
        if ($value === null) {
            return null;
        }

        return Carbon::parse($value, config('app.timezone'))->setTimezone($timezone)->toIso8601String();
    }

    private function localTime(mixed $value, string $timezone, bool $withZone = false): string
    {
        $time = Carbon::parse($value, config('app.timezone'))->setTimezone($timezone)->format('H:i');
        if ($withZone) {
            $tzLabel = match ($timezone) {
                'Asia/Jakarta', 'Asia/Pontianak' => 'WIB',
                'Asia/Makassar', 'Asia/Ujung_Pandang' => 'WITA',
                'Asia/Jayapura' => 'WIT',
                default => 'WIB',
            };

            return "{$time} {$tzLabel}";
        }

        return $time;
    }

    private function attendanceLocationsForEmployee(?Employee $employee, ?CompanySetting $companySetting): \Illuminate\Support\Collection
    {
        if ($employee?->sub_company_id !== null) {
            return SubCompanyAttendanceLocation::query()
                ->where('user_id', $employee->user_id)
                ->where('sub_company_id', $employee->sub_company_id)
                ->where('is_active', true)
                ->orderBy('name')
                ->get()
                ->map(fn (SubCompanyAttendanceLocation $location) => [
                    'name' => $location->name,
                    'address' => $location->address,
                    'latitude' => (float) $location->latitude,
                    'longitude' => (float) $location->longitude,
                    'radius_meters' => $location->radius_meters,
                ])
                ->values();
        }

        if (! $companySetting || empty($employee?->attendance_location_ids)) {
            return collect();
        }

        return collect($companySetting->attendance_locations ?? [])
            ->whereIn('id', $employee->attendance_location_ids)
            ->map(fn (array $location) => [
                'name' => $location['name'] ?? 'Lokasi absensi',
                'address' => $location['address'] ?? null,
                'latitude' => isset($location['latitude']) ? (float) $location['latitude'] : null,
                'longitude' => isset($location['longitude']) ? (float) $location['longitude'] : null,
                'radius_meters' => (int) ($location['radius_meters'] ?? ($companySetting?->attendance_radius_meters ?? 100)),
            ])
            ->filter(fn (array $location) => $location['latitude'] !== null && $location['longitude'] !== null)
            ->values();
    }
}
