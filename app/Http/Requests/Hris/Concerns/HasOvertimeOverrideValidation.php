<?php

namespace App\Http\Requests\Hris\Concerns;

use App\Support\EmployeeOvertimeRules;
use Illuminate\Validation\Rule;

trait HasOvertimeOverrideValidation
{
    protected function overtimeOverrideRules(): array
    {
        if ($this->has('override_overtime') && ! $this->boolean('override_overtime')) {
            return ['override_overtime' => ['sometimes', 'boolean'], 'overtime_settings' => ['exclude']];
        }

        return [
            'override_overtime' => ['sometimes', 'boolean'],
            'overtime_settings' => ['nullable', 'array:'.implode(',', array_keys(EmployeeOvertimeRules::DEFAULTS))],
            'overtime_settings.overtime_calculation_mode' => ['nullable', 'in:hourly,threshold_daily,minute_tiered'],
            'overtime_settings.overtime_rate_type' => ['nullable', 'in:formula,fixed,minute_tiered'],
            'overtime_settings.overtime_fixed_rate_per_hour' => [Rule::requiredIf(fn () => $this->boolean('override_overtime') && $this->input('overtime_settings.overtime_rate_type') === 'fixed'), 'nullable', 'numeric', 'min:0', 'max:999999999'],
            'overtime_settings.overtime_hour_divisor' => ['nullable', 'integer', 'min:1', 'max:300'],
            'overtime_settings.overtime_multiplier_hour1' => ['nullable', 'numeric', 'min:1', 'max:10'],
            'overtime_settings.overtime_multiplier_subsequent' => ['nullable', 'numeric', 'min:1', 'max:10'],
            'overtime_settings.overtime_threshold_hours' => ['nullable', 'integer', 'min:1', 'max:24'],
            'overtime_settings.overtime_minute_tiers' => [Rule::requiredIf(fn () => $this->boolean('override_overtime') && ($this->input('overtime_settings.overtime_calculation_mode') === 'minute_tiered' || $this->input('overtime_settings.overtime_rate_type') === 'minute_tiered')), 'nullable', 'array', 'max:50'],
            'overtime_settings.overtime_minute_tiers.*.from_minute' => ['required', 'integer', 'min:0'],
            'overtime_settings.overtime_minute_tiers.*.to_minute' => ['nullable', 'integer', 'gte:overtime_settings.overtime_minute_tiers.*.from_minute'],
            'overtime_settings.overtime_minute_tiers.*.nominal' => ['required', 'numeric', 'min:0'],
            'overtime_settings.overtime_minute_tiers.*.description' => ['nullable', 'string', 'max:100'],
        ];
    }
}
