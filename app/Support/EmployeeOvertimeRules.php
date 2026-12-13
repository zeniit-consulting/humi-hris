<?php

namespace App\Support;

use App\Models\CompanySetting;
use App\Models\Employee;

class EmployeeOvertimeRules
{
    public const DEFAULTS = [
        'overtime_calculation_mode' => 'hourly',
        'overtime_rate_type' => 'formula',
        'overtime_fixed_rate_per_hour' => 0,
        'overtime_hour_divisor' => 173,
        'overtime_multiplier_hour1' => 1.5,
        'overtime_multiplier_subsequent' => 2,
        'overtime_threshold_hours' => 8,
        'overtime_minute_tiers' => [],
    ];

    public static function companyDefaults(?CompanySetting $setting): array
    {
        $values = [];
        foreach (self::DEFAULTS as $key => $default) {
            $values[$key] = $setting?->{$key} ?? $default;
        }

        return $values;
    }

    public static function effectiveSetting(?CompanySetting $setting, Employee $employee): ?CompanySetting
    {
        if (! $employee->override_overtime) {
            return $setting;
        }
        $overrides = array_intersect_key($employee->overtime_settings ?? [], self::DEFAULTS);
        $values = array_replace(self::companyDefaults($setting), array_filter($overrides, fn ($value) => $value !== null));

        return (clone ($setting ?? new CompanySetting))->forceFill($values);
    }
}
