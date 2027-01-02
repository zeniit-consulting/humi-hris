<?php

namespace App\Http\Controllers;

use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\User;
use App\Services\PayslipPdfService;
use App\Support\RoleRedirect;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class UserPortalSectionController extends Controller
{
    public function attendance(Request $request): Response|RedirectResponse
    {
        return $this->renderForUser($request, 'portal/attendance', 'Jadwal');
    }

    public function schedules(Request $request): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if ($user->role !== 'user') {
            return redirect()->to(RoleRedirect::for($user));
        }

        $employee = $this->resolveSelfServiceEmployee($user);
        if (! $employee) {
            return $this->renderForUser($request, 'portal/schedules', 'Jadwal', [
                'isManagerOrHigher' => false,
                'month' => now()->format('Y-m'),
                'date' => now()->toDateString(),
                'monthlySchedules' => [],
                'dailyTeamSchedules' => [],
            ]);
        }

        $employee->loadMissing('position:id,level');
        $level = (string) ($employee->position?->level ?? '');
        $hasDirectReports = Employee::query()
            ->where('user_id', $employee->user_id)
            ->where('manager_id', $employee->id)
            ->where('is_active', true)
            ->exists();
        $isManagerOrHigher = $hasDirectReports || in_array($level, ['0', '1'], true);

        $month = (string) $request->query('month', now()->format('Y-m'));
        if (! preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = now()->format('Y-m');
        }
        $date = (string) $request->query('date', now()->toDateString());
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date = now()->toDateString();
        }

        $monthStart = \Carbon\Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        $allShifts = \App\Models\WorkShift::query()
            ->where('user_id', $employee->user_id)
            ->get(['id', 'code', 'name', 'start_time', 'end_time']);
        $shiftsById = $allShifts->keyBy('id');
        $shiftsByCode = $allShifts->keyBy(fn ($s) => mb_strtolower(trim((string) $s->code)));
        $shiftsByName = $allShifts->keyBy(fn ($s) => mb_strtolower(trim((string) $s->name)));

        $resolveShiftInfo = function ($sched, $att = null) use ($shiftsById, $shiftsByCode, $shiftsByName): array {
            if ($sched?->is_day_off) {
                return [
                    'is_off' => true,
                    'shift_name' => 'Libur',
                    'shift_code' => 'OFF',
                    'shift_time' => null,
                ];
            }

            $rawCode = trim((string) ($sched?->shift_code ?? ''));
            $normCode = mb_strtolower($rawCode);
            $shift = $normCode !== ''
                ? ($shiftsByCode->get($normCode) ?? $shiftsByName->get($normCode))
                : null;

            if (! $shift && $att?->shift_id) {
                $shift = $shiftsById->get($att->shift_id);
            }

            $startTime = $shift?->start_time ?? $sched?->start_time ?? null;
            $endTime = $shift?->end_time ?? $sched?->end_time ?? null;
            $shiftTime = ($startTime && $endTime)
                ? substr((string) $startTime, 0, 5).' - '.substr((string) $endTime, 0, 5)
                : null;

            $shiftName = $shift?->name ?: ($rawCode !== '' ? $rawCode : 'Belum ada jadwal');
            $shiftCode = $sched?->is_day_off
                ? 'OFF'
                : ($shift?->code ?: ($rawCode !== '' ? $rawCode : null));

            return [
                'is_off' => false,
                'shift_name' => $shiftName,
                'shift_code' => $shiftCode,
                'shift_time' => $shiftTime,
            ];
        };

        $empSchedules = \App\Models\EmployeeSchedule::query()
            ->where('user_id', $employee->user_id)
            ->where('employee_id', $employee->id)
            ->whereBetween('work_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->get(['work_date', 'shift_code', 'start_time', 'end_time', 'is_day_off'])
            ->keyBy(fn ($s) => $s->work_date?->toDateString() ?? '');

        $empAttendances = \App\Models\EmployeeAttendance::query()
            ->where('user_id', $employee->user_id)
            ->where('employee_id', $employee->id)
            ->where('is_backup', false)
            ->whereBetween('attendance_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->get(['attendance_date', 'shift_id', 'status', 'is_half_day', 'late_minutes', 'late_penalty', 'early_leave_minutes', 'early_leave_penalty'])
            ->keyBy(fn ($a) => $a->attendance_date?->toDateString() ?? '');

        $companySetting = \App\Models\CompanySetting::query()
            ->where('user_id', $employee->user_id)
            ->first();
        $halfPayEnabled = (bool) ($companySetting?->daily_allowance_half_pay_enabled ?? false)
            && ! (bool) ($employee->is_whitelisted ?? false);
        $halfPayLateMinutes = (float) ($companySetting?->daily_allowance_late_hours ?? 2) * 60;
        $halfPayEarlyMinutes = (float) ($companySetting?->daily_allowance_early_hours ?? 2) * 60;
        $normalizeAllowanceName = fn (string $name): string => (string) preg_replace('/^(tunjangan|uang)\s+/iu', '', mb_strtolower(trim($name)));
        $halfPayNames = array_map(
            fn ($name) => $normalizeAllowanceName((string) $name),
            $companySetting?->daily_allowance_half_pay_names ?? ['Tunjangan Makan', 'Tunjangan Transport'],
        );
        $dailyHalfPayAllowances = $halfPayEnabled
            ? $employee->allowances()
                ->where('is_active', true)
                ->get(['name', 'calculation_type', 'amount', 'effective_start_date', 'effective_end_date'])
                ->filter(function ($allowance) use ($halfPayNames, $normalizeAllowanceName): bool {
                    return \App\Models\EmployeeAllowance::normalizeCalculationType($allowance->calculation_type) === 'daily'
                        && (float) $allowance->amount > 0
                        && in_array($normalizeAllowanceName((string) $allowance->name), $halfPayNames, true);
                })
                ->values()
            : collect();

        $monthlySchedules = [];
        $cursor = $monthStart->copy();
        while ($cursor->lte($monthEnd)) {
            $d = $cursor->toDateString();
            $sched = $empSchedules->get($d);
            $att = $empAttendances->get($d);
            $shiftInfo = $resolveShiftInfo($sched, $att);

            $attendanceNote = null;
            if ($att) {
                $isHalfDay = (bool) ($att->is_half_day ?? false);
                $lateMinutes = (int) ($att->late_minutes ?? 0);
                $latePenalty = round((float) ($att->late_penalty ?? 0), 2);
                $earlyMinutes = (int) ($att->early_leave_minutes ?? 0);
                $earlyPenalty = round((float) ($att->early_leave_penalty ?? 0), 2);

                $penaltyBreakdown = [];
                if ($latePenalty > 0) {
                    $penaltyBreakdown[] = [
                        'label' => $isHalfDay ? '1/2 hari dari gapok' : 'Denda terlambat datang',
                        'amount' => $latePenalty,
                    ];
                }
                if ($earlyPenalty > 0) {
                    $penaltyBreakdown[] = [
                        'label' => 'Denda pulang awal',
                        'amount' => $earlyPenalty,
                    ];
                }

                $triggersHalfPayAllowance = $halfPayEnabled
                    && ($lateMinutes > $halfPayLateMinutes || $earlyMinutes > $halfPayEarlyMinutes);
                if ($triggersHalfPayAllowance && $dailyHalfPayAllowances->isNotEmpty()) {
                    foreach ($dailyHalfPayAllowances as $allowance) {
                        $effStart = $allowance->effective_start_date?->toDateString();
                        $effEnd = $allowance->effective_end_date?->toDateString();
                        if (($effStart && $d < $effStart) || ($effEnd && $d > $effEnd)) {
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

                if ($isHalfDay || $lateMinutes > 0 || $earlyMinutes > 0 || $totalPenalty > 0) {
                    $attendanceNote = [
                        'is_half_day' => $isHalfDay,
                        'late_minutes' => $lateMinutes,
                        'late_penalty' => $latePenalty,
                        'early_leave_minutes' => $earlyMinutes,
                        'early_leave_penalty' => $earlyPenalty,
                        'total_penalty' => $totalPenalty,
                        'penalty_breakdown' => $penaltyBreakdown,
                    ];
                }
            }

            $monthlySchedules[] = [
                'date' => $d,
                'day_label' => $cursor->locale('id')->translatedFormat('D, d M Y'),
                'is_off' => $shiftInfo['is_off'],
                'shift_name' => $shiftInfo['shift_name'],
                'shift_code' => $shiftInfo['shift_code'],
                'shift_time' => $shiftInfo['shift_time'],
                'attendance' => $attendanceNote,
            ];
            $cursor->addDay();
        }

        $dailyTeamSchedules = [];
        if ($isManagerOrHigher) {
            $teamQuery = Employee::query()
                ->where('user_id', $employee->user_id)
                ->where('is_active', true)
                ->with(['position:id,name', 'division:id,name'])
                ->orderBy('first_name')
                ->orderBy('last_name');

            if ($level === '0') {
                // Director sees all active employees
            } elseif ($level === '1' && $employee->division_id) {
                $teamQuery->where(function ($q) use ($employee): void {
                    $q->where('division_id', $employee->division_id)
                        ->orWhere('manager_id', $employee->id);
                });
            } else {
                $teamQuery->where('manager_id', $employee->id);
            }

            $teamMembers = $teamQuery->get(['id', 'employee_code', 'first_name', 'last_name', 'position_id', 'division_id']);
            $teamScheds = \App\Models\EmployeeSchedule::query()
                ->where('user_id', $employee->user_id)
                ->whereIn('employee_id', $teamMembers->pluck('id'))
                ->whereDate('work_date', $date)
                ->get(['employee_id', 'shift_code', 'start_time', 'end_time', 'is_day_off'])
                ->keyBy('employee_id');

            $dailyTeamSchedules = $teamMembers->map(function (Employee $member) use ($teamScheds, $resolveShiftInfo): array {
                $sched = $teamScheds->get($member->id);
                $shiftInfo = $resolveShiftInfo($sched);

                return [
                    'id' => $member->id,
                    'full_name' => $member->full_name,
                    'employee_code' => $member->employee_code,
                    'position' => $member->position?->name ?? '-',
                    'is_off' => $shiftInfo['is_off'],
                    'shift_name' => $shiftInfo['shift_name'],
                    'shift_time' => $shiftInfo['shift_time'],
                ];
            })->values()->all();
        }

        return $this->renderForUser($request, 'portal/schedules', 'Jadwal', [
            'isManagerOrHigher' => $isManagerOrHigher,
            'month' => $month,
            'date' => $date,
            'monthlySchedules' => $monthlySchedules,
            'dailyTeamSchedules' => $dailyTeamSchedules,
        ]);
    }

    public function checkIn(Request $request): Response|RedirectResponse
    {
        return $this->renderForUser($request, 'portal/check-in', 'Absensi');
    }

    public function checkOut(Request $request): Response|RedirectResponse
    {
        return $this->renderForUser($request, 'portal/check-out', 'Pulang');
    }

    public function shiftChange(Request $request): Response|RedirectResponse
    {
        return $this->renderForUser($request, 'portal/shift-change', 'Ubah Jadwal');
    }

    public function attendanceRequest(Request $request): Response|RedirectResponse
    {
        return $this->renderForUser($request, 'portal/attendance-request', 'Request Absensi');
    }

    public function backupAttendance(Request $request): Response|RedirectResponse
    {
        abort_unless(CompanySetting::backupAttendanceEnabledFor($request->user()), 404);

        return $this->renderForUser($request, 'portal/backup-attendance', 'Backup');
    }

    public function leaves(Request $request): Response|RedirectResponse
    {
        $ownerId = $request->user()?->accountOwnerId();
        $allowedLeaveTypes = $ownerId
            ? (\App\Models\CompanySetting::forAccount($ownerId)->first()?->allowed_leave_types ?? \App\Models\CompanySetting::DEFAULT_LEAVE_TYPES)
            : \App\Models\CompanySetting::DEFAULT_LEAVE_TYPES;

        return $this->renderForUser($request, 'portal/leaves', 'Leave', [
            'allowedLeaveTypes' => $allowedLeaveTypes,
        ]);
    }

    public function overtimes(Request $request): Response|RedirectResponse
    {
        return $this->renderForUser($request, 'portal/overtimes', 'Overtime');
    }

    public function kasbons(Request $request): Response|RedirectResponse
    {
        abort_unless(CompanySetting::portalKasbonEnabledFor($request->user()), 404);

        return $this->renderForUser($request, 'portal/kasbons', 'Kasbon');
    }

    public function reimbursements(Request $request): Response|RedirectResponse
    {
        return $this->renderForUser($request, 'portal/reimbursements', 'Reimbursement');
    }

    public function payroll(Request $request): Response|RedirectResponse
    {
        return $this->renderForUser($request, 'portal/payroll', 'Payroll');
    }

    public function companySavings(Request $request): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if ($user->role !== 'user') {
            return redirect()->to(RoleRedirect::for($user));
        }

        $employee = $this->resolveSelfServiceEmployee($user);
        if (! $employee) {
            return $this->renderForUser($request, 'portal/company-savings', 'Tabungan Perusahaan', [
                'label' => 'Tabungan Perusahaan',
                'enabled' => false,
                'minBalance' => 0.0,
                'disbursementPeriod' => 'end_of_year',
                'resignAmount' => 0.0,
                'balance' => [
                    'initial' => 0.0,
                    'employee_deduction' => 0.0,
                    'company_benefit' => 0.0,
                    'adjustments' => 0.0,
                    'current_balance' => 0.0,
                ],
                'payrollHistory' => [],
                'adjustments' => [],
            ]);
        }

        $ownerId = (int) $employee->user_id;
        $setting = CompanySetting::forAccount($ownerId)->first();
        $label = trim((string) ($setting?->company_saving_label ?? '')) !== ''
            ? (string) $setting->company_saving_label
            : 'Tabungan Perusahaan';

        $balance = app(\App\Services\CompanySavingService::class)->calculateBalance($ownerId, $employee);

        $payrollHistory = PayrollItem::forAccount($ownerId)
            ->where('employee_id', $employee->id)
            ->whereHas('payrollRun', fn ($query) => $query->forAccount($ownerId)->where('status', '!=', 'void'))
            ->where(function ($query): void {
                $query->where('company_saving_deduction', '>', 0)
                    ->orWhere('company_saving_benefit', '>', 0);
            })
            ->with('payrollRun:id,code,period,status')
            ->orderByDesc('id')
            ->get([
                'id',
                'payroll_run_id',
                'company_saving_deduction',
                'company_saving_benefit',
            ])
            ->map(function (PayrollItem $item): array {
                $deduction = (float) $item->company_saving_deduction;
                $benefit = (float) $item->company_saving_benefit;

                return [
                    'id' => $item->id,
                    'period' => $item->payrollRun?->period ?? '-',
                    'code' => $item->payrollRun?->code ?? '-',
                    'status' => $item->payrollRun?->status ?? '-',
                    'employee_deduction' => $deduction,
                    'company_benefit' => $benefit,
                    'total' => round($deduction + $benefit, 2),
                ];
            })
            ->values()
            ->all();

        $adjustments = \App\Models\CompanySavingAdjustment::forAccount($ownerId)
            ->where('employee_id', $employee->id)
            ->orderByDesc('id')
            ->get(['id', 'amount', 'balance_before', 'balance_after', 'reason', 'created_at'])
            ->map(fn (\App\Models\CompanySavingAdjustment $row): array => [
                'id' => $row->id,
                'amount' => (float) $row->amount,
                'balance_before' => (float) $row->balance_before,
                'balance_after' => (float) $row->balance_after,
                'reason' => (string) $row->reason,
                'created_at' => $row->created_at?->toIso8601String(),
                'date_label' => $row->created_at?->locale('id')->translatedFormat('d M Y') ?? '-',
            ])
            ->values()
            ->all();

        return $this->renderForUser($request, 'portal/company-savings', $label, [
            'label' => $label,
            'enabled' => (bool) ($setting?->company_saving_enabled ?? false),
            'minBalance' => (float) ($setting?->company_saving_min_balance ?? 0),
            'disbursementPeriod' => (string) ($setting?->company_saving_disbursement_period ?? 'end_of_year'),
            'resignAmount' => (float) ($setting?->company_saving_resign_amount ?? 0),
            'balance' => $balance,
            'payrollHistory' => $payrollHistory,
            'adjustments' => $adjustments,
        ]);
    }

    public function activity(Request $request): Response|RedirectResponse
    {
        return $this->renderForUser($request, 'portal/activity', 'Aktivitas');
    }

    public function activityLogs(Request $request): Response|RedirectResponse
    {
        return $this->renderForUser($request, 'portal/activity-logs', 'Catatan Aktivitas');
    }

    public function clientVisits(Request $request): Response|RedirectResponse
    {
        return $this->renderForUser($request, 'portal/client-visits', 'Client Visit');
    }

    public function performanceActivity(Request $request): Response|RedirectResponse
    {
        return $this->renderForUser($request, 'portal/performance-activity', 'Performance');
    }

    public function profile(Request $request): Response|RedirectResponse
    {
        return $this->renderForUser($request, 'portal/profile', 'Profile');
    }

    public function announcements(Request $request): Response|RedirectResponse
    {
        return $this->renderForUser($request, 'portal/announcements', 'Announcements');
    }

    public function surveys(Request $request): Response|RedirectResponse
    {
        return $this->renderForUser($request, 'portal/surveys', 'Surveys');
    }

    public function assets(Request $request): Response|RedirectResponse
    {
        return $this->renderForUser($request, 'portal/assets', 'Assets');
    }

    public function reprimands(Request $request): Response|RedirectResponse
    {
        return $this->renderForUser($request, 'portal/reprimands', 'Teguran');
    }

    public function approvals(Request $request): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $employee = $this->resolveSelfServiceEmployee($user);
        abort_unless($employee && app(\App\Services\ApprovalWorkflowService::class)->hasApprovalLine($employee), 404);

        return $this->renderForUser($request, 'portal/approvals', 'Approval');
    }

    public function previewPayslip(Request $request): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->role !== 'user') {
            return redirect()->to(RoleRedirect::for($user));
        }

        $validated = $request->validate([
            'period' => ['required', 'date_format:Y-m'],
            'current_password' => ['required', 'string', 'current_password'],
            'run_id' => ['nullable', 'integer'],
        ]);

        $employee = $this->resolveSelfServiceEmployee($user);
        abort_unless($employee !== null, 404);

        $run = $this->findPayrollRunForEmployee($employee, $validated['period'], $validated['run_id'] ?? null);

        abort_if(isset($validated['run_id']) && ! $run, 404);

        if ($run && ! $run->isReleased() && ! $run->is_saved) {
            return response()->json([
                'success' => false,
                'message' => 'Slip gaji periode ini masih berstatus draft dan belum dirilis oleh admin.',
                'data' => $this->payrollPreviewPayload($validated['period'], null, $employee),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Slip gaji berhasil diverifikasi.',
            'data' => $this->payrollPreviewPayload($validated['period'], $run, $employee),
        ]);
    }

    public function confirmPayslip(HttpRequest $request): JsonResponse
    {
        $employee = $this->resolveSelfServiceEmployee($request->user());
        if (! $employee) {
            return response()->json(['message' => 'Data karyawan tidak ditemukan.'], 404);
        }

        $validated = $request->validate([
            'period' => ['required', 'date_format:Y-m'],
            'run_id' => ['nullable', 'integer'],
        ]);

        $run = PayrollRun::query()
            ->where('user_id', $employee->user_id)
            ->where('period', $validated['period'])
            ->released()
            ->when(! empty($validated['run_id']), fn ($q) => $q->whereKey((int) $validated['run_id']))
            ->whereHas('items', fn ($q) => $q->where('employee_id', $employee->id))
            ->latest('id')
            ->first();

        if (! $run) {
            return response()->json(['message' => 'Payslip untuk periode ini belum tersedia.'], 404);
        }

        $item = $run->items()->where('employee_id', $employee->id)->first();
        if (! $item) {
            return response()->json(['message' => 'Data payslip tidak ditemukan.'], 404);
        }

        if ($item->employee_confirmed_at === null) {
            $item->forceFill(['employee_confirmed_at' => now()])->save();
        }

        return response()->json([
            'message' => 'Payslip berhasil dikonfirmasi.',
            'confirmed_at' => $item->employee_confirmed_at->toIso8601String(),
        ]);
    }

    public function exportPayslip(HttpRequest $request, PayslipPdfService $payslipPdfService): HttpResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->role !== 'user') {
            return redirect()->to(RoleRedirect::for($user));
        }

        $validated = $request->validate([
            'period' => ['required', 'date_format:Y-m'],
            'current_password' => ['required', 'string', 'current_password'],
            'run_id' => ['nullable', 'integer'],
        ]);

        $period = $validated['period'];
        $employee = $this->resolveSelfServiceEmployee($user);

        abort_unless($employee !== null, 404);

        $run = $this->findPayrollRunForEmployee($employee, $period, $validated['run_id'] ?? null);

        abort_unless($run !== null && ($run->isReleased() || $run->is_saved) && $run->items->isNotEmpty(), 404);

        $slip = $run->items->first();

        return $payslipPdfService->download($run, $slip, $user->accountOwnerId());
    }

    private function findPayrollRunForEmployee(Employee $employee, string $period, ?int $runId = null): ?PayrollRun
    {
        return PayrollRun::query()
            ->with([
                'items' => fn ($query) => $query
                    ->where('employee_id', $employee->id)
                    ->with('employee:id,employee_code,first_name,last_name,division_id,position_id'),
                'items.employee.division:id,name',
                'items.employee.position:id,name',
            ])
            ->where('user_id', $employee->user_id)
            ->where('period', $period)
            ->whereHas('items', fn ($q) => $q->where('employee_id', $employee->id))
            ->when($runId, fn ($q) => $q->whereKey($runId))
            ->orderByRaw("CASE WHEN status = 'released' OR is_saved = 1 THEN 1 ELSE 0 END DESC")->latest('id')->first();
    }

    /**
     * @return array<string, mixed>
     */
    private function payrollPreviewPayload(string $period, ?PayrollRun $run, Employee $employee): array
    {
        $items = $run?->items
            ? $run->items->where('employee_id', $employee->id)->values()
            : collect();

        $eventOvertimes = collect();
        if ($run && $run->batch_purpose !== 'additional' && $run->period_start && $run->period_end) {
            $eventOvertimes = \App\Models\OvertimeRequest::query()
                ->where('employee_id', $employee->id)
                ->where('is_event', true)
                ->where('status', 'approved')
                ->whereBetween('work_date', [$run->period_start->toDateString(), $run->period_end->toDateString()])
                ->orderBy('work_date')
                ->get()
                ->map(fn ($ot) => [
                    'id' => $ot->id,
                    'event_name' => $ot->event_name,
                    'event_nominal' => (float) ($ot->event_nominal ?? 0),
                    'total_hours' => (float) $ot->total_hours,
                    'work_date' => $ot->work_date?->format('Y-m-d'),
                ]);
        }

        return [
            'period' => $period,
            'confirmed_at' => $items->first()?->employee_confirmed_at?->toIso8601String(),
            'batches' => PayrollRun::query()->where('user_id', $employee->user_id)->where('period', $period)->released()->whereHas('items', fn ($q) => $q->where('employee_id', $employee->id))->latest('id')->get(['id', 'code', 'batch_purpose', 'period', 'type']),
            'run' => $run ? [
                'id' => $run->id,
                'code' => $run->code,
                'type' => $run->type,
                'batch_purpose' => $run->batch_purpose,
                'period' => $run->period,
                'period_start' => $run->period_start?->format('Y-m-d'),
                'period_end' => $run->period_end?->format('Y-m-d'),
                'generated_at' => $run->generated_at?->toDateTimeString(),
                'is_saved' => $run->is_saved,
            ] : null,
            'items' => $items->map(fn (PayrollItem $item) => [
                'id' => $item->id,
                'employee_id' => $item->employee_id,
                'employee_label' => $item->employee
                    ? $item->employee->employee_code.' - '.$item->employee->full_name
                    : '-',
                'base_salary' => $item->base_salary,
                'allowances_total' => $item->allowances_total,
                'overtime_hours' => $item->overtime_hours,
                'overtime_pay' => $item->overtime_pay,
                'event_overtimes' => $eventOvertimes,
                'pph21_method' => $item->pph21_method,
                'pph21_rate' => $item->pph21_rate,
                'pph21_allowance' => $item->pph21_allowance,
                'pph21_deduction' => $item->pph21_deduction,
                'pph21_company_borne' => $item->pph21_company_borne,
                'bpjs_kesehatan_company' => $item->bpjs_kesehatan_company,
                'bpjs_kesehatan_employee' => $item->bpjs_kesehatan_employee,
                'bpjs_kesehatan_class' => $item->bpjs_kesehatan_class,
                'bpjs_jkk_company' => $item->bpjs_jkk_company,
                'bpjs_jkm_company' => $item->bpjs_jkm_company,
                'bpjs_jht_company' => $item->bpjs_jht_company,
                'bpjs_jht_employee' => $item->bpjs_jht_employee,
                'bpjs_jp_company' => $item->bpjs_jp_company,
                'bpjs_jp_employee' => $item->bpjs_jp_employee,
                'bpjs_total_company' => $item->bpjs_total_company,
                'bpjs_total_employee' => $item->bpjs_total_employee,
                'private_insurance_name' => $item->private_insurance_name,
                'private_insurance_nominal' => $item->private_insurance_nominal,
                'kasbon_deduction' => $item->kasbon_deduction,
                'denda_deduction' => $item->denda_deduction,
                'unpaid_leave_deduction' => $item->unpaid_leave_deduction,
                'manual_deduction_total' => (float) ($item->manual_deduction_total ?? 0),
                'manual_deduction_breakdown' => $item->manual_deduction_breakdown ?? [],
                'deductions_total' => $item->deductions_total,
                'net_salary' => $item->net_salary,
                'allowance_breakdown' => $item->allowance_breakdown ?? [],
                'variable_allowance_breakdown' => $item->variable_allowance_breakdown ?? [],
                'bonus_breakdown' => $item->bonus_breakdown ?? [],
            ])->values(),
        ];
    }

    private function renderForUser(Request $request, string $page, string $title, array $extraProps = []): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->role !== 'user') {
            return redirect()->to(RoleRedirect::for($user));
        }

        return Inertia::render($page, array_merge([
            'pageTitle' => $title,
        ], $extraProps));
    }

    private function resolveSelfServiceEmployee(User $user): ?Employee
    {
        if ($user->employee_id) {
            $employee = Employee::query()->find($user->employee_id);
            if ($employee) {
                return $employee;
            }
        }

        if (! $user->email && ! $user->phone) {
            return null;
        }

        return Employee::query()
            ->where(function ($query) use ($user): void {
                if ($user->email && ! str_ends_with($user->email, '@local.portal')) {
                    $query->where('email', $user->email);
                }

                if ($user->phone) {
                    $user->email && ! str_ends_with($user->email, '@local.portal')
                        ? $query->orWhere('phone', $user->phone)
                        : $query->where('phone', $user->phone);
                }
            })
            ->first();
    }
}
