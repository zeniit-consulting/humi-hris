<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class HolidayApiService
{
    public const BASE_URL = 'https://api.kemendesa.link/libur-nasional/api';

    public const LATEST_URL = 'https://api.kemendesa.link/libur-nasional/api/holidays/latest';

    public const YEAR_URL_TEMPLATE = 'https://api.kemendesa.link/libur-nasional/api/holidays/%d.json';

    public const IS_HOLIDAY_URL = 'https://api.kemendesa.link/libur-nasional/api/is-holiday';

    public const CALENDAR_FALLBACK_URL = 'https://raw.githubusercontent.com/guangrei/APIHariLibur_V2/main/holidays.json';

    public const LEGACY_FALLBACK_URL = 'https://libur.deno.dev/api';

    /**
     * Get latest holidays (current year).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getLatestHolidays(): array
    {
        $year = (int) now()->year;
        $latest = $this->fetchHolidays((string) config('services.holiday_api.latest_url', self::LATEST_URL), $year);

        return $latest ?: $this->getFallbackHolidays($year);
    }

    /** @return array<int, array<string, mixed>> */
    public function getHolidaysByYear(int $year): array
    {
        $url = sprintf((string) config('services.holiday_api.year_url_template', self::YEAR_URL_TEMPLATE), $year);
        $holidays = $this->fetchHolidays($url, $year);
        if ($holidays) {
            return $holidays;
        }

        $latest = $this->fetchHolidays((string) config('services.holiday_api.latest_url', self::LATEST_URL), $year);

        return $latest ?: $this->getFallbackHolidays($year);
    }

    /**
     * Get holidays for a year or fallback to latest.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getHolidays(?int $year = null): array
    {
        return $year !== null && $year > 0
            ? $this->getHolidaysByYear($year)
            : $this->getLatestHolidays();
    }

    /**
     * Check whether a given date is a public holiday using Kemendesa API.
     *
     * @return array{
     *     success: bool,
     *     is_holiday: bool,
     *     date: string,
     *     name: ?string,
     *     is_cuti_bersama: bool,
     *     holiday_type: ?string,
     *     raw: ?array<string, mixed>
     * }
     */
    public function checkIsHoliday(string $date): array
    {
        $dateStr = Carbon::parse($date)->toDateString();
        $url = (string) config('services.holiday_api.is_holiday_url', self::IS_HOLIDAY_URL);
        $timeout = (int) config('services.holiday_api.timeout', 15);

        try {
            $response = Http::acceptJson()->connectTimeout(5)->timeout($timeout)->get($url, [
                'date' => $dateStr,
            ]);

            if ($response->successful()) {
                $json = $response->json();
                if (! is_array($json) || ! is_bool($json['is_holiday'] ?? null) || ($json['success'] ?? true) !== true) {
                    throw new \UnexpectedValueException('Respons pengecekan hari libur tidak valid.');
                }
                $isHoliday = $json['is_holiday'];
                $data = $json['data'] ?? null;
                $isCutiBersama = is_array($data) ? (bool) ($data['is_cuti_bersama'] ?? false) : false;

                return [
                    'success' => true,
                    'is_holiday' => $isHoliday,
                    'date' => $dateStr,
                    'name' => is_array($data) ? ($data['name'] ?? null) : null,
                    'is_cuti_bersama' => $isCutiBersama,
                    'holiday_type' => $isHoliday ? ($isCutiBersama ? 'joint_leave' : 'national') : null,
                    'raw' => is_array($json) ? $json : null,
                ];
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal mengecek hari libur dari API Kemendesa', [
                'date' => $dateStr,
                'error' => $e->getMessage(),
            ]);
        }

        $holidays = $this->getHolidaysByYear((int) Carbon::parse($dateStr)->year);
        if ($holidays) {
            $holiday = collect($holidays)->firstWhere('date', $dateStr);
            $rows = $this->parseHolidayRows($holiday ? [$holiday] : [], 0);
            $row = $rows->first();

            return [
                'success' => true,
                'is_holiday' => $holiday !== null,
                'date' => $dateStr,
                'name' => $row['name'] ?? null,
                'is_cuti_bersama' => ($row['holiday_type'] ?? null) === 'joint_leave',
                'holiday_type' => $row['holiday_type'] ?? null,
                'raw' => $holiday,
            ];
        }

        return [
            'success' => false,
            'is_holiday' => false,
            'date' => $dateStr,
            'name' => null,
            'is_cuti_bersama' => false,
            'holiday_type' => null,
            'raw' => null,
        ];
    }

    /**
     * Parse raw holiday items into database rows formatted for public_holidays upsert.
     *
     * @param  array<int, mixed>  $rawHolidays
     * @return Collection<int, array<string, mixed>>
     */
    public function parseHolidayRows(array $rawHolidays, int $ownerId): Collection
    {
        $now = now();

        return collect($rawHolidays)
            ->filter(fn (mixed $item): bool => is_array($item)
                && ! empty($item['date'])
                && ! empty($item['name'])
                && Carbon::hasFormat((string) $item['date'], 'Y-m-d'))
            ->map(function (array $holiday) use ($ownerId, $now): array {
                if (isset($holiday['is_cuti_bersama'])) {
                    $isCutiBersama = (bool) $holiday['is_cuti_bersama'];
                    $isNationalHoliday = ! $isCutiBersama;
                    $holidayType = $isCutiBersama ? 'joint_leave' : 'national';
                } elseif (isset($holiday['is_national_holiday'])) {
                    $isNationalHoliday = (bool) $holiday['is_national_holiday'];
                    $holidayType = $isNationalHoliday ? 'national' : 'joint_leave';
                } else {
                    $isNationalHoliday = true;
                    $holidayType = 'national';
                }

                return [
                    'user_id' => $ownerId,
                    'date' => (string) $holiday['date'],
                    'name' => (string) $holiday['name'],
                    'holiday_type' => $holidayType,
                    'is_national_holiday' => $isNationalHoliday,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            })
            ->values();
    }

    /** @return array<int, array<string, mixed>> */
    private function extractHolidaysFromResponse(mixed $json): array
    {
        if (! is_array($json)) {
            return [];
        }

        $items = $json['data'] ?? $json;
        if (! is_array($items)) {
            return [];
        }
        $holidays = [];
        foreach ($items as $key => $item) {
            if (! is_array($item)) {
                continue;
            }
            // The calendar fallback uses dates as keys and summaries as names.
            if (is_string($key) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $key)) {
                if (($item['holiday'] ?? true) === false) {
                    continue;
                }
                $summary = $item['summary'] ?? '';
                $name = is_array($summary) ? implode(' / ', $summary) : $summary;
                $item = [
                    'date' => $key,
                    'name' => $name,
                    'is_cuti_bersama' => is_string($name) && stripos($name, 'cuti bersama') !== false,
                ];
            }
            if (! is_string($item['date'] ?? null) || ! Carbon::hasFormat($item['date'], 'Y-m-d')
                || ! is_string($item['name'] ?? null) || trim($item['name']) === '') {
                continue;
            }
            $holidays[] = $item;
        }

        return $holidays;
    }

    /** @return array<int, array<string, mixed>> */
    private function fetchHolidays(string $url, int $year): array
    {
        try {
            $response = Http::acceptJson()->connectTimeout(5)
                ->timeout((int) config('services.holiday_api.timeout', 15))->get($url);
            if ($response->successful()) {
                return array_values(array_filter(
                    $this->extractHolidaysFromResponse($response->json()),
                    fn (array $item): bool => str_starts_with($item['date'], $year.'-'),
                ));
            }
            Log::warning('API hari libur mengembalikan HTTP error', ['url' => $url, 'status' => $response->status()]);
        } catch (\Throwable $exception) {
            Log::warning('Gagal mengambil data API hari libur', ['url' => $url, 'error' => $exception->getMessage()]);
        }

        return [];
    }

    /** @return array<int, array<string, mixed>> */
    private function getFallbackHolidays(int $year): array
    {
        foreach ([
            (string) config('services.holiday_api.calendar_fallback_url', self::CALENDAR_FALLBACK_URL),
            (string) config('services.holiday_api.legacy_url', self::LEGACY_FALLBACK_URL),
        ] as $url) {
            $holidays = $this->fetchHolidays($url, $year);
            if ($holidays) {
                return $holidays;
            }
        }

        return [];
    }
}
