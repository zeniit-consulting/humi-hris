<?php

namespace App\Http\Requests\Settings;

use App\Support\PayrollCutoffPeriod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PayrollSettingUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->boolean('use_scheduled_daily_payroll')) {
            $this->merge(['active_working_days' => 26, 'working_days_type' => 'fixed']);
        }
        $this->merge([
            'auto_deduct_leave_for_missing_checkout' => $this->boolean('auto_deduct_leave_for_missing_checkout'),
            'auto_overtime_from_attendance' => $this->boolean('auto_overtime_from_attendance'),
            'bpjs_kesehatan_enabled' => $this->boolean('bpjs_kesehatan_enabled'),
            'bpjs_ketenagakerjaan_enabled' => $this->boolean('bpjs_ketenagakerjaan_enabled'),
            'bpjs_jkk_enabled' => $this->boolean('bpjs_jkk_enabled'),
            'bpjs_jkm_enabled' => $this->boolean('bpjs_jkm_enabled'),
            'bpjs_jht_enabled' => $this->boolean('bpjs_jht_enabled'),
            'bpjs_jp_enabled' => $this->boolean('bpjs_jp_enabled'),
            'private_insurance_enabled' => $this->boolean('private_insurance_enabled'),
            'company_saving_enabled' => $this->boolean('company_saving_enabled'),
            'payroll_cutoff_skip_holidays' => $this->has('payroll_cutoff_skip_holidays')
                ? $this->boolean('payroll_cutoff_skip_holidays')
                : true,
        ]);
    }

    public function rules(): array
    {
        return [
            'daily_allowance_half_pay_enabled' => ['sometimes', 'boolean'],
            'daily_allowance_late_hours' => ['sometimes', 'required_if:daily_allowance_half_pay_enabled,1', 'numeric', 'min:0', 'max:24'],
            'daily_allowance_early_hours' => ['sometimes', 'required_if:daily_allowance_half_pay_enabled,1', 'numeric', 'min:0', 'max:24'],
            'daily_allowance_half_pay_names' => ['sometimes', 'array', 'min:1', 'max:20'],
            'daily_allowance_half_pay_names.*' => ['required', 'string', 'max:255', 'distinct'],
            'payslip_template' => ['sometimes', 'string', 'in:default,corporate'],
            'company_saving_enabled' => ['sometimes', 'boolean'],
            'company_saving_label' => ['sometimes', 'nullable', 'string', 'max:100'],
            'company_saving_employee_amount' => ['sometimes', 'numeric', 'min:0'],
            'company_saving_company_amount' => ['sometimes', 'numeric', 'min:0'],
            'company_saving_min_balance' => ['sometimes', 'numeric', 'min:0'],
            'company_saving_disbursement_period' => ['sometimes', 'nullable', 'string', 'max:50'],
            'company_saving_resign_amount' => ['sometimes', 'numeric', 'min:0'],
            'use_scheduled_daily_payroll' => ['sometimes', 'boolean'],
            'active_working_days' => ['required', 'integer', 'min:1', 'max:31'],
            'working_days_type' => ['nullable', 'string', 'in:fixed,5_days,6_days,shift_count'],
            'payroll_cutoff_day' => [
                'nullable',
                Rule::in(PayrollCutoffPeriod::validCutoffValues()),
            ],
            'payroll_period_start_day' => [
                'nullable',
                Rule::in(array_map(static fn (int $day): string => (string) $day, range(1, 31))),
            ],
            'payroll_cutoff_anchor_date' => [
                'nullable',
                'required_if:payroll_cutoff_day,'.PayrollCutoffPeriod::WORKING_DAYS_MODE,
                'date',
            ],
            'payroll_cutoff_working_days' => [
                'nullable',
                'required_if:payroll_cutoff_day,'.PayrollCutoffPeriod::WORKING_DAYS_MODE,
                'integer',
                'min:1',
                'max:31',
            ],
            'payroll_cutoff_workweek' => [
                'nullable',
                Rule::in(['5_days', '6_days']),
            ],
            'payroll_cutoff_skip_holidays' => ['nullable', 'boolean'],
            'auto_deduct_leave_for_missing_checkout' => ['required', 'boolean'],
            'overtime_calculation_mode' => ['sometimes', 'in:hourly,threshold_daily,minute_tiered'],
            'overtime_rate_type' => ['sometimes', 'in:formula,fixed,minute_tiered'],
            'overtime_fixed_rate_per_hour' => ['nullable', 'numeric', 'min:0'],
            'overtime_minute_tiers' => ['nullable', 'array'],
            'overtime_minute_tiers.*.from_minute' => ['nullable', 'integer', 'min:0'],
            'overtime_minute_tiers.*.to_minute' => ['nullable', 'integer', 'min:0'],
            'overtime_minute_tiers.*.nominal' => ['nullable', 'numeric', 'min:0'],
            'overtime_minute_tiers.*.description' => ['nullable', 'string', 'max:100'],
            'overtime_threshold_hours' => ['sometimes', 'integer', 'min:1', 'max:24'],
            'overtime_hour_divisor' => ['sometimes', 'integer', 'min:1', 'max:300'],
            'overtime_multiplier_hour1' => ['sometimes', 'numeric', 'min:1', 'max:10'],
            'overtime_multiplier_subsequent' => ['sometimes', 'numeric', 'min:1', 'max:10'],
            'overtime_events' => ['sometimes', 'array'],
            'overtime_events.*.name' => ['required', 'string', 'max:255'],
            'overtime_events.*.code' => ['nullable', 'string', 'max:50'],
            'overtime_events.*.nominal' => ['required', 'numeric', 'min:0'],
            'overtime_events.*.unit' => ['nullable', 'in:kegiatan,hari,jam,kehadiran'],
            'overtime_events.*.position_ids' => ['nullable', 'array'],
            'overtime_events.*.position_ids.*' => ['integer'],
            'auto_overtime_from_attendance' => ['sometimes', 'boolean'],
            'auto_overtime_min_minutes' => ['sometimes', 'integer', 'min:1', 'max:480'],
            'overtime_prompt_enabled' => ['sometimes', 'boolean'],
            'overtime_prompt_after_minutes' => ['sometimes', 'integer', 'min:0', 'max:1440'],
            'kasbon_max_salary_percentage' => ['sometimes', 'numeric', 'min:1'],
            'kasbon_limit_source' => ['sometimes', 'string', 'in:salary_percentage,company_saving'],
            'kasbon_max_installments' => ['sometimes', 'integer', 'min:1', 'max:60'],
            'bpjs_kesehatan_enabled' => ['sometimes', 'boolean'],
            'bpjs_ketenagakerjaan_enabled' => ['sometimes', 'boolean'],
            'bpjs_jkk_enabled' => ['sometimes', 'boolean'],
            'bpjs_jkm_enabled' => ['sometimes', 'boolean'],
            'bpjs_jht_enabled' => ['sometimes', 'boolean'],
            'bpjs_jp_enabled' => ['sometimes', 'boolean'],
            'bpjs_kesehatan_default_class' => ['sometimes', 'in:I,II,III'],
            'private_insurance_enabled' => ['sometimes', 'boolean'],
            'private_insurance_name' => ['nullable', 'string', 'max:100'],
            'private_insurance_nominal' => ['nullable', 'numeric', 'min:0'],
            'bpjs_kesehatan_wage_cap' => ['sometimes', 'numeric', 'min:0'],
            'bpjs_jp_wage_cap' => ['sometimes', 'numeric', 'min:0'],
            'bpjs_jkk_rate' => ['sometimes', 'numeric', 'min:0', 'max:100'],
        ];
    }
}
