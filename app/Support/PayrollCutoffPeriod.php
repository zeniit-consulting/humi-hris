<?php

namespace App\Support;

use App\Models\CompanySetting;
use App\Models\PublicHoliday;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class PayrollCutoffPeriod
{
    public const int MIN_EOM_OFFSET = 1;

    public const int MAX_EOM_OFFSET = 15;

    public const string WORKING_DAYS_MODE = 'working_days';

    public const int DEFAULT_WORKING_DAYS = 22;

    public const string DEFAULT_WORKWEEK = '5_days';

    /**
     * @return list<string>
     */
    public static function validCutoffValues(): array
    {
        return [
            'end_of_month',
            self::WORKING_DAYS_MODE,
            ...array_map(static fn (int $day): string => (string) $day, range(1, 28)),
            ...array_map(
                static fn (int $offset): string => "eom_minus_{$offset}",
                range(self::MIN_EOM_OFFSET, self::MAX_EOM_OFFSET),
            ),
        ];
    }

    public static function isWorkingDaysMode(?string $cutoffDay): bool
    {
        return $cutoffDay === self::WORKING_DAYS_MODE;
    }

    public static function parseEndOfMonthOffset(?string $cutoffDay): ?int
    {
        if (! is_string($cutoffDay) || ! preg_match('/^eom_minus_(\d+)$/', $cutoffDay, $matches)) {
            return null;
        }

        $offset = (int) $matches[1];
        if ($offset < self::MIN_EOM_OFFSET || $offset > self::MAX_EOM_OFFSET) {
            return null;
        }

        return $offset;
    }

    /**
     * Resolve the payroll [start, end] Carbon range for a Y-m period using CompanySetting.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function resolvePeriodDatesForSetting(
        string $period,
        ?CompanySetting $setting,
        ?string $customStart = null,
        ?string $customEnd = null,
    ): array {
        if ($customStart && $customEnd) {
            return [
                Carbon::parse($customStart)->startOfDay(),
                Carbon::parse($customEnd)->endOfDay(),
            ];
        }

        $cutoffDay = $setting?->payroll_cutoff_day;

        if (self::isWorkingDaysMode($cutoffDay)) {
            $anchorDate = self::anchorDateString($setting, $period);
            $workingDays = self::workingDaysTarget($setting);
            $workweek = self::workweekSetting($setting);
            $skipHolidays = (bool) ($setting?->payroll_cutoff_skip_holidays ?? true);

            $holidayDates = $skipHolidays
                ? self::holidayDatesForSettingRange($setting, $anchorDate, $period)
                : [];

            return self::resolvePeriodDates(
                period: $period,
                cutoffDay: $cutoffDay,
                startDaySetting: null,
                customStart: null,
                customEnd: null,
                anchorDate: $anchorDate,
                workingDays: $workingDays,
                workweek: $workweek,
                skipHolidays: $skipHolidays,
                holidayDates: $holidayDates,
            );
        }

        return self::resolvePeriodDates(
            $period,
            $cutoffDay,
            $setting?->payroll_period_start_day,
        );
    }

    /**
     * Resolve the payroll [start, end] Carbon range for a Y-m period.
     *
     * @param  list<string>  $holidayDates
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function resolvePeriodDates(
        string $period,
        ?string $cutoffDay,
        ?string $startDaySetting = null,
        ?string $customStart = null,
        ?string $customEnd = null,
        ?string $anchorDate = null,
        ?int $workingDays = null,
        ?string $workweek = null,
        bool $skipHolidays = true,
        array $holidayDates = [],
    ): array {
        if ($customStart && $customEnd) {
            return [
                Carbon::parse($customStart)->startOfDay(),
                Carbon::parse($customEnd)->endOfDay(),
            ];
        }

        if (self::isWorkingDaysMode($cutoffDay)) {
            return self::resolveWorkingDaysPeriod(
                period: $period,
                anchorDate: $anchorDate,
                workingDays: $workingDays ?? self::DEFAULT_WORKING_DAYS,
                workweek: $workweek ?? self::DEFAULT_WORKWEEK,
                holidayDates: $skipHolidays ? $holidayDates : [],
            );
        }

        $periodDate = Carbon::createFromFormat('Y-m-d', $period.'-01')->startOfDay();
        $offset = self::parseEndOfMonthOffset($cutoffDay);

        if ($offset !== null) {
            $end = $periodDate->copy()->endOfMonth()->subDays($offset)->endOfDay();
            $prevEnd = $periodDate->copy()->subMonthNoOverflow()->endOfMonth()->subDays($offset);
            $start = $prevEnd->copy()->addDay()->startOfDay();

            return [$start, $end];
        }

        if ($cutoffDay === null || $cutoffDay === '' || $cutoffDay === 'end_of_month' || ! is_numeric($cutoffDay)) {
            return [
                $periodDate->copy()->startOfMonth(),
                $periodDate->copy()->endOfMonth(),
            ];
        }

        $day = (int) $cutoffDay;
        $end = $periodDate->copy()->day(min($day, $periodDate->daysInMonth))->endOfDay();
        $prevMonth = $periodDate->copy()->subMonthNoOverflow();

        if ($startDaySetting !== null && is_numeric($startDaySetting)) {
            $startDay = min((int) $startDaySetting, $prevMonth->daysInMonth);
            $start = $prevMonth->copy()->day($startDay)->startOfDay();
        } else {
            $prevCutoff = $prevMonth->copy()->day(min($day, $prevMonth->daysInMonth));
            $start = $prevCutoff->copy()->addDay()->startOfDay();
        }

        return [$start, $end];
    }

    public static function cutoffDateForMonth(
        CarbonInterface $referenceDate,
        ?string $cutoffDay,
        ?CompanySetting $setting = null,
    ): Carbon {
        $date = Carbon::instance($referenceDate);

        if (self::isWorkingDaysMode($cutoffDay)) {
            [, $end] = self::resolvePeriodDatesForSetting($date->format('Y-m'), $setting);

            return $end->copy()->endOfDay();
        }

        $offset = self::parseEndOfMonthOffset($cutoffDay);

        if ($offset !== null) {
            return $date->copy()->endOfMonth()->subDays($offset)->endOfDay();
        }

        if ($cutoffDay === null || $cutoffDay === '' || $cutoffDay === 'end_of_month' || ! is_numeric($cutoffDay)) {
            return $date->copy()->endOfMonth()->endOfDay();
        }

        return $date->copy()->day(min((int) $cutoffDay, $date->daysInMonth))->endOfDay();
    }

    public static function revisionDeadlineForDate(
        CarbonInterface $attendanceDate,
        ?string $cutoffDay,
        ?CompanySetting $setting = null,
    ): Carbon {
        $date = Carbon::instance($attendanceDate)->startOfDay();

        if (self::isWorkingDaysMode($cutoffDay)) {
            $dateString = $date->toDateString();
            $baseMonth = Carbon::createFromFormat('Y-m-d', substr($dateString, 0, 7).'-01')->startOfMonth();
            for ($offsetMonths = -2; $offsetMonths <= 2; $offsetMonths++) {
                $candidatePeriod = $baseMonth->copy()->addMonthsNoOverflow($offsetMonths)->format('Y-m');
                [$start, $end] = self::resolvePeriodDatesForSetting($candidatePeriod, $setting);
                if ($dateString >= $start->toDateString() && $dateString <= $end->toDateString()) {
                    return Carbon::createFromFormat('Y-m-d', $end->toDateString(), $date->getTimezone())->endOfDay();
                }
            }

            [, $fallbackEnd] = self::resolvePeriodDatesForSetting($date->format('Y-m'), $setting);

            return Carbon::createFromFormat('Y-m-d', $fallbackEnd->toDateString(), $date->getTimezone())->endOfDay();
        }

        $offset = self::parseEndOfMonthOffset($cutoffDay);

        if ($offset !== null) {
            $currentCutoff = self::cutoffDateForMonth($date, $cutoffDay, $setting);
            if ($date->greaterThan($currentCutoff)) {
                return self::cutoffDateForMonth($date->copy()->addMonthNoOverflow()->startOfMonth(), $cutoffDay, $setting);
            }

            return $currentCutoff;
        }

        if ($cutoffDay === null || $cutoffDay === '' || $cutoffDay === 'end_of_month' || ! is_numeric($cutoffDay)) {
            return $date->copy()->endOfMonth()->endOfDay();
        }

        return $date->copy()->day(min((int) $cutoffDay, $date->daysInMonth))->endOfDay();
    }

    /**
     * @return array{day: string, short_label: string, label: string}
     */
    public static function describeCutoff(?string $cutoffDay, ?CompanySetting $setting = null): array
    {
        $day = ($cutoffDay === null || $cutoffDay === '') ? 'end_of_month' : $cutoffDay;

        if (self::isWorkingDaysMode($day)) {
            $workingDays = self::workingDaysTarget($setting);
            $workweek = self::workweekSetting($setting);
            $workweekLabel = $workweek === '6_days' ? 'Sen-Sab' : 'Sen-Jum';
            $anchor = $setting?->payroll_cutoff_anchor_date?->toDateString();
            $anchorSuffix = $anchor ? ' · Acuan '.Carbon::parse($anchor)->translatedFormat('d M Y') : '';

            return [
                'day' => $day,
                'short_label' => "{$workingDays} Hari Kerja ({$workweekLabel}{$anchorSuffix})",
                'label' => "{$workingDays} Hari Kerja Tetap ({$workweekLabel}{$anchorSuffix}) — akhir pekan & hari libur kalender kerja dilewati",
            ];
        }

        $offset = self::parseEndOfMonthOffset($day);

        if ($offset !== null) {
            $cycleHint = $offset === 3 ? ' (Siklus 29-27 / 28-28)' : '';

            return [
                'day' => $day,
                'short_label' => "H-{$offset} Akhir Bulan{$cycleHint}",
                'label' => "H-{$offset} Sebelum Akhir Bulan{$cycleHint} — mengikuti jumlah hari kalender bulan berjalan",
            ];
        }

        if ($day === 'end_of_month' || ! is_numeric($day)) {
            return [
                'day' => 'end_of_month',
                'short_label' => 'Akhir Bulan',
                'label' => 'Akhir Bulan (Tanggal 1 s/d Akhir Bulan)',
            ];
        }

        $numericDay = (int) $day;

        return [
            'day' => (string) $numericDay,
            'short_label' => "Tanggal {$numericDay}",
            'label' => "Tanggal {$numericDay} (Tgl ".($numericDay + 1)." bulan lalu s/d Tgl {$numericDay} bulan berjalan)",
        ];
    }

    /**
     * @return list<string>
     */
    public static function publicHolidayDatesForSetting(?CompanySetting $setting): array
    {
        if (! $setting?->user_id) {
            return [];
        }

        return PublicHoliday::withoutGlobalScopes()
            ->where('user_id', $setting->user_id)
            ->where(function ($query): void {
                $query->whereNull('religion')->orWhere('religion', '');
            })
            ->orderBy('date')
            ->pluck('date')
            ->map(static fn ($d): string => Carbon::parse($d)->toDateString())
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  list<string>  $holidayDates
     * @return array{0: Carbon, 1: Carbon}
     */
    private static function resolveWorkingDaysPeriod(
        string $period,
        ?string $anchorDate,
        int $workingDays,
        string $workweek,
        array $holidayDates,
    ): array {
        $targetWorkingDays = max(1, min($workingDays, 31));
        $normalizedWorkweek = $workweek === '6_days' ? '6_days' : '5_days';
        $holidaySet = array_fill_keys($holidayDates, true);

        $targetMonth = Carbon::createFromFormat('Y-m-d', $period.'-01')->startOfDay();
        $resolvedAnchor = $anchorDate
            ? Carbon::parse($anchorDate)->startOfDay()
            : $targetMonth->copy()->subMonthNoOverflow()->day(min(27, $targetMonth->copy()->subMonthNoOverflow()->daysInMonth))->startOfDay();

        $anchorMonth = $resolvedAnchor->copy()->startOfMonth();
        $anchorEnd = $resolvedAnchor->copy()->endOfDay();
        $anchorStart = self::walkBackwardWorkingDays($resolvedAnchor, $targetWorkingDays, $normalizedWorkweek, $holidaySet);

        $monthDiff = ($targetMonth->year - $anchorMonth->year) * 12 + ($targetMonth->month - $anchorMonth->month);
        $monthDiff = max(-120, min(120, $monthDiff));

        if ($monthDiff === 0) {
            return [$anchorStart, $anchorEnd];
        }

        if ($monthDiff > 0) {
            $prevEnd = $anchorEnd->copy()->startOfDay();
            $start = $anchorStart->copy();
            $end = $anchorEnd->copy();

            for ($i = 0; $i < $monthDiff; $i++) {
                $start = $prevEnd->copy()->addDay()->startOfDay();
                $end = self::walkForwardWorkingDays($start, $targetWorkingDays, $normalizedWorkweek, $holidaySet)->endOfDay();
                $prevEnd = $end->copy()->startOfDay();
            }

            return [$start, $end];
        }

        $nextStart = $anchorStart->copy()->startOfDay();
        $start = $anchorStart->copy();
        $end = $anchorEnd->copy();

        for ($i = 0; $i < abs($monthDiff); $i++) {
            $end = $nextStart->copy()->subDay()->endOfDay();
            $start = self::walkBackwardWorkingDays($end->copy()->startOfDay(), $targetWorkingDays, $normalizedWorkweek, $holidaySet)->startOfDay();
            $nextStart = $start->copy()->startOfDay();
        }

        return [$start, $end];
    }

    /**
     * @param  array<string, bool>  $holidaySet
     */
    private static function walkForwardWorkingDays(
        CarbonInterface $startDate,
        int $targetWorkingDays,
        string $workweek,
        array $holidaySet,
    ): Carbon {
        $cursor = Carbon::instance($startDate)->startOfDay();
        $counted = 0;

        for ($step = 0; $step < 366; $step++) {
            if (self::isWorkingDay($cursor, $workweek, $holidaySet)) {
                $counted++;
                if ($counted >= $targetWorkingDays) {
                    return $cursor;
                }
            }

            $cursor = $cursor->copy()->addDay();
        }

        return $cursor;
    }

    /**
     * @param  array<string, bool>  $holidaySet
     */
    private static function walkBackwardWorkingDays(
        CarbonInterface $endDate,
        int $targetWorkingDays,
        string $workweek,
        array $holidaySet,
    ): Carbon {
        $cursor = Carbon::instance($endDate)->startOfDay();
        $counted = 0;

        for ($step = 0; $step < 366; $step++) {
            if (self::isWorkingDay($cursor, $workweek, $holidaySet)) {
                $counted++;
                if ($counted >= $targetWorkingDays) {
                    return $cursor;
                }
            }

            $cursor = $cursor->copy()->subDay();
        }

        return $cursor;
    }

    /**
     * @param  array<string, bool>  $holidaySet
     */
    private static function isWorkingDay(
        CarbonInterface $date,
        string $workweek,
        array $holidaySet,
    ): bool {
        $isoDay = $date->dayOfWeekIso;
        if ($workweek === '6_days') {
            if ($isoDay === 7) {
                return false;
            }
        } elseif ($isoDay >= 6) {
            return false;
        }

        return ! isset($holidaySet[$date->toDateString()]);
    }

    private static function anchorDateString(?CompanySetting $setting, string $period): ?string
    {
        if ($setting?->payroll_cutoff_anchor_date) {
            return Carbon::parse($setting->payroll_cutoff_anchor_date)->toDateString();
        }

        $targetMonth = Carbon::createFromFormat('Y-m-d', $period.'-01')->subMonthNoOverflow();

        return $targetMonth->day(min(27, $targetMonth->daysInMonth))->toDateString();
    }

    private static function workingDaysTarget(?CompanySetting $setting): int
    {
        $configured = $setting?->payroll_cutoff_working_days ?? $setting?->active_working_days ?? self::DEFAULT_WORKING_DAYS;

        return max(1, min((int) $configured, 31));
    }

    private static function workweekSetting(?CompanySetting $setting): string
    {
        $configured = $setting?->payroll_cutoff_workweek;
        if ($configured === '5_days' || $configured === '6_days') {
            return $configured;
        }

        return $setting?->working_days_type === '6_days' ? '6_days' : self::DEFAULT_WORKWEEK;
    }

    /**
     * @return list<string>
     */
    private static function holidayDatesForSettingRange(
        ?CompanySetting $setting,
        ?string $anchorDate,
        string $period,
    ): array {
        if (! $setting?->user_id) {
            return [];
        }

        $periodStart = Carbon::createFromFormat('Y-m-d', $period.'-01')->startOfDay();
        $anchor = $anchorDate ? Carbon::parse($anchorDate)->startOfDay() : $periodStart->copy();

        $minDate = $periodStart->lessThan($anchor) ? $periodStart : $anchor;
        $maxDate = $periodStart->greaterThan($anchor) ? $periodStart : $anchor;

        $rangeStart = $minDate->copy()->subMonthsNoOverflow(2)->startOfMonth()->toDateString();
        $rangeEnd = $maxDate->copy()->addMonthsNoOverflow(2)->endOfMonth()->toDateString();

        return PublicHoliday::withoutGlobalScopes()
            ->where('user_id', $setting->user_id)
            ->where(function ($query): void {
                $query->whereNull('religion')->orWhere('religion', '');
            })
            ->whereDate('date', '>=', $rangeStart)
            ->whereDate('date', '<=', $rangeEnd)
            ->pluck('date')
            ->map(static fn ($d): string => Carbon::parse($d)->toDateString())
            ->unique()
            ->values()
            ->all();
    }
}
