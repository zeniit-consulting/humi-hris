<?php

namespace App\Support;

use App\Models\CompanySetting;
use App\Models\Employee;
use Illuminate\Support\Carbon;

class ScheduledPayrollRules
{
    public static function enabled(?CompanySetting $setting, Employee $employee): bool
    {
        return (bool) ($setting?->use_scheduled_daily_payroll ?? false) && $employee->employment_type !== 'DW';
    }

    public static function hourlyRate(float $baseSalary): float
    {
        return ceil(($baseSalary / 26 / 7) / 500) * 500;
    }

    public static function overtimeEntries(array $entries): array
    {
        $byDay = [];
        foreach ($entries as $index => $entry) {
            $key = $entry['date'] ?? 'entry_'.$index;
            $byDay[$key] = ($byDay[$key] ?? 0) + $entry['minutes'];
        }

        return array_map(function ($minutes): array {
            $minutes = min(180, (int) floor($minutes / 30) * 30);

            return ['minutes' => $minutes, 'hours' => $minutes / 60];
        }, array_values($byDay));
    }

    public static function days(Employee $employee, Carbon $start, Carbon $end, array $summary, array $holidayDates): array
    {
        $schedules = $employee->schedules->keyBy(fn ($row) => $row->work_date->toDateString());
        $valid = array_fill_keys($summary['valid_dates'], true);
        $alpha = array_fill_keys($summary['alpha_dates'], true);
        $paidLeave = [];
        $unpaid = [];
        foreach ($employee->leaveRequests->where('status', 'approved') as $leave) {
            $from = Carbon::parse($leave->start_date)->startOfDay()->max($start);
            $to = Carbon::parse($leave->end_date)->startOfDay()->min($end);
            for ($day = $from->copy(); $day->lte($to); $day = $day->addDay()) {
                if ($leave->leave_type === 'unpaid') {
                    $unpaid[$day->toDateString()] = true;
                } else {
                    $paidLeave[$day->toDateString()] = true;
                }
            }
        }
        $paid = [];
        $worked = [];
        $holidaysWorked = [];
        for ($day = $start->copy(); $day->lte($end); $day = $day->addDay()) {
            $date = $day->toDateString();
            $schedule = $schedules->get($date);
            $holidayWorked = isset($holidayDates[$date], $valid[$date]);
            if (($schedule?->is_day_off && ! $holidayWorked) || isset($unpaid[$date]) || isset($alpha[$date])) {
                continue;
            }
            if ((! $schedule || $schedule->is_day_off) && ! isset($valid[$date]) && ! isset($paidLeave[$date])) {
                continue;
            }
            $paid[] = $date;
            if (isset($valid[$date]) && ! isset($paidLeave[$date])) {
                $worked[$date] = true;
                if ($holidayWorked) {
                    $holidaysWorked[] = $date;
                }
            }
        }

        return ['payable_days' => min(26, count($paid)), 'worked_dates' => $worked, 'holiday_dates' => $holidaysWorked];
    }
}
