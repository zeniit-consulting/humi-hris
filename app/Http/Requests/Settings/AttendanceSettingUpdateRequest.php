<?php

namespace App\Http\Requests\Settings;

use App\Support\PayrollCutoffPeriod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AttendanceSettingUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'missing_clock_out_request_days' => ['required', 'integer', 'min:0', 'max:31'],
            'work_hour_quota_enabled' => ['nullable', 'boolean'],
            'weekly_work_hour_quota' => ['nullable', 'numeric', 'min:1', 'max:168'],
            'work_hour_quota_rounding' => ['nullable', 'string', 'in:none,30_minutes,60_minutes'],
            'require_face_recognition' => ['nullable', 'boolean'],
            'require_attendance_photo' => ['sometimes', 'boolean'],
            'allowed_leave_types' => ['sometimes', 'array', 'min:1'],
            'allowed_leave_types.*' => ['string', 'in:annual,sick,unpaid,other'],
            'backup_attendance_enabled' => ['nullable', 'boolean'],
            'break_tracking_enabled' => ['nullable', 'boolean'],
            'attendance_revision_cutoff_day' => [
                'required',
                Rule::in(PayrollCutoffPeriod::validCutoffValues()),
            ],
            'late_penalty_enabled' => ['nullable', 'boolean'],
            'late_tolerance_minutes' => ['nullable', 'integer', 'min:0', 'max:480'],
            'late_penalty_type' => ['nullable', 'string', 'in:tiered,progressive'],
            'late_penalty_tiers' => ['nullable', 'array'],
            'late_penalty_tiers.*.from_minute' => ['nullable', 'integer', 'min:0'],
            'late_penalty_tiers.*.to_minute' => ['nullable', 'integer', 'min:0'],
            'late_penalty_tiers.*.penalty_amount' => ['nullable', 'numeric', 'min:0'],
            'late_penalty_tiers.*.description' => ['nullable', 'string', 'max:100'],
            'late_base_penalty_minutes' => ['nullable', 'integer', 'min:0'],
            'late_base_penalty_amount' => ['nullable', 'numeric', 'min:0'],
            'late_incremental_penalty_amount' => ['nullable', 'numeric', 'min:0'],
            'late_incremental_unit_minutes' => ['nullable', 'integer', 'min:1', 'max:60'],
            'early_leave_penalty_enabled' => ['nullable', 'boolean'],
            'early_leave_tolerance_minutes' => ['nullable', 'integer', 'min:0', 'max:480'],
            'early_leave_penalty_type' => ['nullable', 'string', 'in:tiered,progressive'],
            'early_leave_penalty_tiers' => ['nullable', 'array'],
            'early_leave_penalty_tiers.*.from_minute' => ['nullable', 'integer', 'min:0'],
            'early_leave_penalty_tiers.*.to_minute' => ['nullable', 'integer', 'min:0'],
            'early_leave_penalty_tiers.*.penalty_amount' => ['nullable', 'numeric', 'min:0'],
            'early_leave_penalty_tiers.*.description' => ['nullable', 'string', 'max:100'],
            'early_leave_base_penalty_minutes' => ['nullable', 'integer', 'min:0'],
            'early_leave_base_penalty_amount' => ['nullable', 'numeric', 'min:0'],
            'early_leave_incremental_penalty_amount' => ['nullable', 'numeric', 'min:0'],
            'early_leave_incremental_unit_minutes' => ['nullable', 'integer', 'min:1', 'max:240'],
            'late_half_day_enabled' => ['nullable', 'boolean'],
            'late_half_day_cutoff_minutes' => ['nullable', 'integer', 'min:1', 'max:480'],
            'late_half_day_penalty_amount' => ['nullable', 'numeric', 'min:0'],
            'late_half_day_penalty_type' => ['nullable', 'string', 'in:nominal,prorate_half_day'],
            'late_half_day_deduct_leave' => ['nullable', 'boolean'],
            'unrecorded_cutoff_penalty_enabled' => ['nullable', 'boolean'],
        ];
    }
}
