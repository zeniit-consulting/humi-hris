<?php

namespace App\Http\Controllers\Api\Mobile\V1;

use App\Http\Controllers\Api\Concerns\InteractsWithMobileApiResponse;
use App\Http\Controllers\Api\Mobile\V1\Concerns\InteractsWithSelfService;
use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeSchedule;
use App\Models\WorkShift;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    use InteractsWithMobileApiResponse, InteractsWithSelfService;

    public function index(Request $request): JsonResponse
    {
        $employee = $this->resolveRequiredSelfServiceEmployee($request->user());
        $employee->loadMissing('position:id,level');

        $level = (string) ($employee->position?->level ?? '');
        $hasDirectReports = Employee::forAccount((int) $employee->user_id)
            ->withoutGlobalScope('sub_user_sub_company_records')
            ->where('manager_id', $employee->id)
            ->where('is_active', true)
            ->exists();
        $isManagerOrHigher = $hasDirectReports || in_array($level, ['0', '1'], true);

        $timezone = $employee->timezone ?: config('app.timezone');
        $month = (string) $request->query('month', now($timezone)->format('Y-m'));
        if (! preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = now($timezone)->format('Y-m');
        }

        $date = (string) $request->query('date', now($timezone)->toDateString());
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date = now($timezone)->toDateString();
        }

        $monthStart = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        $shiftsByCode = WorkShift::forAccount((int) $employee->user_id)
            ->get(['id', 'code', 'name', 'start_time', 'end_time'])
            ->keyBy('code');

        $empSchedules = EmployeeSchedule::forAccount((int) $employee->user_id)
            ->where('employee_id', $employee->id)
            ->whereBetween('work_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->get(['work_date', 'shift_code', 'is_day_off'])
            ->keyBy(fn (EmployeeSchedule $s): string => $s->work_date?->toDateString() ?? '');

        $monthlySchedules = [];
        $cursor = $monthStart->copy();
        while ($cursor->lte($monthEnd)) {
            $d = $cursor->toDateString();
            $sched = $empSchedules->get($d);
            $shift = $sched && ! $sched->is_day_off && $sched->shift_code
                ? $shiftsByCode->get($sched->shift_code)
                : null;
            $monthlySchedules[] = [
                'date' => $d,
                'day_label' => $cursor->locale('id')->translatedFormat('D, d M Y'),
                'is_off' => (bool) ($sched?->is_day_off ?? false),
                'shift_code' => $sched?->shift_code,
                'shift_name' => $sched?->is_day_off ? 'Libur' : ($shift?->name ?? 'Belum ada jadwal'),
                'shift_time' => $shift ? substr((string) $shift->start_time, 0, 5).' - '.substr((string) $shift->end_time, 0, 5) : null,
            ];
            $cursor->addDay();
        }

        $dailyTeamSchedules = [];
        if ($isManagerOrHigher) {
            $teamQuery = Employee::forAccount((int) $employee->user_id)
                ->withoutGlobalScope('sub_user_sub_company_records')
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
            $teamScheds = EmployeeSchedule::forAccount((int) $employee->user_id)
                ->whereIn('employee_id', $teamMembers->pluck('id'))
                ->whereDate('work_date', $date)
                ->get(['employee_id', 'shift_code', 'is_day_off'])
                ->keyBy('employee_id');

            $dailyTeamSchedules = $teamMembers->map(function (Employee $member) use ($teamScheds, $shiftsByCode): array {
                $sched = $teamScheds->get($member->id);
                $shift = $sched && ! $sched->is_day_off && $sched->shift_code
                    ? $shiftsByCode->get($sched->shift_code)
                    : null;

                return [
                    'id' => $member->id,
                    'full_name' => $member->full_name,
                    'employee_code' => $member->employee_code,
                    'position' => $member->position?->name ?? '-',
                    'is_off' => (bool) ($sched?->is_day_off ?? false),
                    'shift_code' => $sched?->shift_code,
                    'shift_name' => $sched?->is_day_off ? 'Libur' : ($shift?->name ?? 'Belum ada jadwal'),
                    'shift_time' => $shift ? substr((string) $shift->start_time, 0, 5).' - '.substr((string) $shift->end_time, 0, 5) : null,
                ];
            })->values()->all();
        }

        return $this->success([
            'is_manager_or_higher' => $isManagerOrHigher,
            'month' => $month,
            'date' => $date,
            'monthly_schedules' => $monthlySchedules,
            'daily_team_schedules' => $dailyTeamSchedules,
        ], 'Jadwal berhasil dimuat.');
    }
}
