<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class PayrollCutoffPeriod
{
    public const int MIN_EOM_OFFSET = 1;

    public const int MAX_EOM_OFFSET = 15;

    /**
     * @return list<string>
     */
    public static function validCutoffValues(): array
    {
        return [
            'end_of_month',
            ...array_map(static fn (int $day): string => (string) $day, range(1, 28)),
            ...array_map(
                static fn (int $offset): string => "eom_minus_{$offset}",
                range(self::MIN_EOM_OFFSET, self::MAX_EOM_OFFSET),
            ),
        ];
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
     * Resolve the payroll [start, end] Carbon range for a Y-m period.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function resolvePeriodDates(
        string $period,
        ?string $cutoffDay,
        ?string $startDaySetting = null,
        ?string $customStart = null,
        ?string $customEnd = null,
    ): array {
        if ($customStart && $customEnd) {
            return [
                Carbon::parse($customStart)->startOfDay(),
                Carbon::parse($customEnd)->endOfDay(),
            ];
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

    public static function cutoffDateForMonth(CarbonInterface $referenceDate, ?string $cutoffDay): Carbon
    {
        $date = Carbon::instance($referenceDate);
        $offset = self::parseEndOfMonthOffset($cutoffDay);

        if ($offset !== null) {
            return $date->copy()->endOfMonth()->subDays($offset)->endOfDay();
        }

        if ($cutoffDay === null || $cutoffDay === '' || $cutoffDay === 'end_of_month' || ! is_numeric($cutoffDay)) {
            return $date->copy()->endOfMonth()->endOfDay();
        }

        return $date->copy()->day(min((int) $cutoffDay, $date->daysInMonth))->endOfDay();
    }

    public static function revisionDeadlineForDate(CarbonInterface $attendanceDate, ?string $cutoffDay): Carbon
    {
        $date = Carbon::instance($attendanceDate)->startOfDay();
        $offset = self::parseEndOfMonthOffset($cutoffDay);

        if ($offset !== null) {
            $currentCutoff = self::cutoffDateForMonth($date, $cutoffDay);
            if ($date->greaterThan($currentCutoff)) {
                return self::cutoffDateForMonth($date->copy()->addMonthNoOverflow()->startOfMonth(), $cutoffDay);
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
    public static function describeCutoff(?string $cutoffDay): array
    {
        $day = ($cutoffDay === null || $cutoffDay === '') ? 'end_of_month' : $cutoffDay;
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
}
