<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompanySetting extends Model
{
    /** @use HasFactory<\Database\Factories\CompanySettingFactory> */
    use BelongsToAccount, HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    public const array DEFAULT_LEAVE_TYPES = ['annual', 'sick', 'unpaid', 'other'];

    public const array DEFAULT_SPECIAL_LEAVE_RULES = [
        'marriage' => ['label' => 'Karyawan Menikah', 'days' => 3, 'require_attachment' => true],
        'spouse_birth' => ['label' => 'Istri Melahirkan / Keguguran', 'days' => 2, 'require_attachment' => true],
        'maternity' => ['label' => 'Melahirkan (Standar UU)', 'days' => 90, 'require_attachment' => true],
        'maternity_extended_kia' => ['label' => 'Perpanjangan Melahirkan (UU KIA)', 'days' => 90, 'require_attachment' => true],
        'circumcision_baptism' => ['label' => 'Khitan / Baptis Anak', 'days' => 2, 'require_attachment' => true],
        'bereavement_core' => ['label' => 'Duka Cita Keluarga Inti', 'days' => 2, 'require_attachment' => true],
        'bereavement_household' => ['label' => 'Duka Cita Anggota Serumah', 'days' => 1, 'require_attachment' => false],
    ];

    public const array DEFAULT_DOCUMENT_EXPIRY_TYPES = ['ktp', 'sim', 'str_sip', 'kitas_rptka'];

    protected $fillable = [
        'business_travel_enabled', 'medical_benefits_enabled',
        'document_signer_name', 'document_signer_position', 'document_signature_path', 'document_stamp_path',
        'leave_form_signer_name', 'leave_form_signer_position',
        'daily_allowance_half_pay_enabled', 'daily_allowance_late_hours', 'daily_allowance_early_hours', 'daily_allowance_half_pay_names',
        'user_id',
        'name',
        'details',
        'telegram_group_chat_id',
        'approval_email_notifications_enabled',
        'portal_kasbon_enabled',
        'kasbon_max_salary_percentage',
        'kasbon_limit_source',
        'kasbon_max_installments',
        'backup_attendance_enabled',
        'allowed_leave_types',
        'payslip_template',
        'company_saving_enabled',
        'company_saving_label',
        'company_saving_employee_amount',
        'company_saving_company_amount',
        'company_saving_min_balance',
        'company_saving_disbursement_period',
        'company_saving_resign_amount',
        'break_tracking_enabled',
        'employee_activation_otp_enabled',
        'show_sub_company_menu',
        'show_manpower_request_menu',
        'show_outsourcing_dashboard',
        'location_name',
        'location_address',
        'location_latitude',
        'location_longitude',
        'attendance_radius_meters',
        'require_face_recognition',
        'require_attendance_photo',
        'late_penalty_enabled',
        'late_tolerance_minutes',
        'late_penalty_type',
        'late_penalty_tiers',
        'late_base_penalty_minutes',
        'late_base_penalty_amount',
        'late_incremental_penalty_amount',
        'late_incremental_unit_minutes',
        'early_leave_penalty_enabled',
        'early_leave_tolerance_minutes',
        'early_leave_penalty_type',
        'early_leave_penalty_tiers',
        'early_leave_base_penalty_minutes',
        'early_leave_base_penalty_amount',
        'early_leave_incremental_penalty_amount',
        'early_leave_incremental_unit_minutes',
        'late_half_day_enabled',
        'late_half_day_cutoff_minutes',
        'late_half_day_penalty_amount',
        'late_half_day_penalty_type',
        'late_half_day_deduct_leave',
        'attendance_locations',
        'logo_path',
        'employee_code_prefix',
        'employee_code_digits',
        'employee_code_next_number',
        'overtime_hour_divisor',
        'overtime_calculation_mode',
        'overtime_rate_type',
        'overtime_fixed_rate_per_hour',
        'overtime_minute_tiers',
        'overtime_threshold_hours',
        'use_scheduled_daily_payroll',
        'active_working_days',
        'weekly_work_hour_quota',
        'work_hour_quota_enabled',
        'work_hour_quota_rounding',
        'working_days_type',
        'auto_deduct_leave_for_missing_checkout',
        'missing_clock_out_request_days',
        'attendance_revision_cutoff_day',
        'unrecorded_cutoff_penalty_enabled',
        'payroll_cutoff_day',
        'payroll_period_start_day',
        'payroll_cutoff_anchor_date',
        'payroll_cutoff_working_days',
        'payroll_cutoff_workweek',
        'payroll_cutoff_skip_holidays',
        'overtime_multiplier_hour1',
        'overtime_multiplier_subsequent',
        'overtime_events',
        'auto_overtime_from_attendance',
        'auto_overtime_min_minutes',
        'overtime_prompt_enabled',
        'overtime_prompt_after_minutes',
        'bpjs_kesehatan_enabled',
        'bpjs_ketenagakerjaan_enabled',
        'bpjs_jkk_enabled',
        'bpjs_jkm_enabled',
        'bpjs_jht_enabled',
        'bpjs_jp_enabled',
        'bpjs_kesehatan_default_class',
        'private_insurance_enabled',
        'private_insurance_name',
        'private_insurance_nominal',
        'bpjs_kesehatan_wage_cap',
        'bpjs_jp_wage_cap',
        'bpjs_jkk_rate',
        'special_leave_enabled',
        'special_leave_rules',
        'policy_acknowledgement_enabled',
        'policy_require_acknowledgement',
        'wlkp_export_enabled',
        'coretax_xml_export_enabled',
        'pjap_enabled',
        'pjap_provider',
        'pjap_api_url',
        'pjap_api_key',
        'tax_opening_history_enabled',
        'bpjs_jkp_enabled',
        'bpjs_jkp_wage_cap',
        'bpjs_min_wage_floor',
        'bpjs_jp_retirement_age',
        'document_expiry_reminder_enabled',
        'document_expiry_reminder_days',
        'document_expiry_types',
    ];

    protected function casts(): array
    {
        return [
            'business_travel_enabled' => 'boolean', 'medical_benefits_enabled' => 'boolean',
            'daily_allowance_half_pay_enabled' => 'boolean',
            'daily_allowance_late_hours' => 'decimal:2',
            'daily_allowance_early_hours' => 'decimal:2',
            'daily_allowance_half_pay_names' => 'array',
            'allowed_leave_types' => 'array',
            'company_saving_enabled' => 'boolean',
            'company_saving_employee_amount' => 'decimal:2',
            'company_saving_company_amount' => 'decimal:2',
            'company_saving_min_balance' => 'decimal:2',
            'company_saving_resign_amount' => 'decimal:2',
            'location_latitude' => 'decimal:7',
            'location_longitude' => 'decimal:7',
            'attendance_radius_meters' => 'integer',
            'require_face_recognition' => 'boolean',
            'require_attendance_photo' => 'boolean',
            'late_penalty_enabled' => 'boolean',
            'late_tolerance_minutes' => 'integer',
            'late_penalty_tiers' => 'array',
            'late_base_penalty_minutes' => 'integer',
            'late_base_penalty_amount' => 'decimal:2',
            'late_incremental_penalty_amount' => 'decimal:2',
            'late_incremental_unit_minutes' => 'integer',
            'early_leave_penalty_enabled' => 'boolean',
            'early_leave_tolerance_minutes' => 'integer',
            'early_leave_penalty_tiers' => 'array',
            'early_leave_base_penalty_minutes' => 'integer',
            'early_leave_base_penalty_amount' => 'decimal:2',
            'early_leave_incremental_penalty_amount' => 'decimal:2',
            'early_leave_incremental_unit_minutes' => 'integer',
            'late_half_day_enabled' => 'boolean',
            'late_half_day_cutoff_minutes' => 'integer',
            'late_half_day_penalty_amount' => 'decimal:2',
            'late_half_day_penalty_type' => 'string',
            'late_half_day_deduct_leave' => 'boolean',
            'attendance_locations' => 'array',
            'portal_kasbon_enabled' => 'boolean',
            'kasbon_max_salary_percentage' => 'float',
            'kasbon_max_installments' => 'integer',
            'approval_email_notifications_enabled' => 'boolean',
            'backup_attendance_enabled' => 'boolean',
            'break_tracking_enabled' => 'boolean',
            'employee_activation_otp_enabled' => 'boolean',
            'show_sub_company_menu' => 'boolean',
            'show_manpower_request_menu' => 'boolean',
            'show_outsourcing_dashboard' => 'boolean',
            'overtime_hour_divisor' => 'float',
            'overtime_threshold_hours' => 'integer',
            'overtime_fixed_rate_per_hour' => 'float',
            'overtime_minute_tiers' => 'array',
            'use_scheduled_daily_payroll' => 'boolean',
            'active_working_days' => 'integer',
            'weekly_work_hour_quota' => 'float',
            'work_hour_quota_enabled' => 'boolean',
            'work_hour_quota_rounding' => 'string',
            'payroll_cutoff_anchor_date' => 'date',
            'payroll_cutoff_working_days' => 'integer',
            'payroll_cutoff_skip_holidays' => 'boolean',
            'auto_deduct_leave_for_missing_checkout' => 'boolean',
            'missing_clock_out_request_days' => 'integer',
            'unrecorded_cutoff_penalty_enabled' => 'boolean',
            'overtime_multiplier_hour1' => 'float',
            'overtime_multiplier_subsequent' => 'float',
            'overtime_events' => 'array',
            'auto_overtime_from_attendance' => 'boolean',
            'auto_overtime_min_minutes' => 'integer',
            'overtime_prompt_enabled' => 'boolean',
            'overtime_prompt_after_minutes' => 'integer',
            'bpjs_kesehatan_enabled' => 'boolean',
            'bpjs_ketenagakerjaan_enabled' => 'boolean',
            'bpjs_jkk_enabled' => 'boolean',
            'bpjs_jkm_enabled' => 'boolean',
            'bpjs_jht_enabled' => 'boolean',
            'bpjs_jp_enabled' => 'boolean',
            'private_insurance_enabled' => 'boolean',
            'private_insurance_nominal' => 'decimal:2',
            'bpjs_kesehatan_wage_cap' => 'decimal:2',
            'bpjs_jp_wage_cap' => 'decimal:2',
            'bpjs_jkk_rate' => 'float',
            'special_leave_enabled' => 'boolean',
            'special_leave_rules' => 'array',
            'policy_acknowledgement_enabled' => 'boolean',
            'policy_require_acknowledgement' => 'boolean',
            'wlkp_export_enabled' => 'boolean',
            'coretax_xml_export_enabled' => 'boolean',
            'pjap_enabled' => 'boolean',
            'pjap_api_key' => 'encrypted',
            'tax_opening_history_enabled' => 'boolean',
            'bpjs_jkp_enabled' => 'boolean',
            'bpjs_jkp_wage_cap' => 'decimal:2',
            'bpjs_min_wage_floor' => 'decimal:2',
            'bpjs_jp_retirement_age' => 'integer',
            'document_expiry_reminder_enabled' => 'boolean',
            'document_expiry_reminder_days' => 'integer',
            'document_expiry_types' => 'array',
        ];
    }

    public static function backupAttendanceEnabledFor(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        $value = static::query()
            ->where('user_id', $user->accountOwnerId())
            ->value('backup_attendance_enabled');

        return $value === null ? true : (bool) $value;
    }

    public static function portalKasbonEnabledFor(User $user): bool
    {
        $value = static::query()
            ->where('user_id', $user->accountOwnerId())
            ->value('portal_kasbon_enabled');

        return $value === null ? true : (bool) $value;
    }

    public static function employeeActivationOtpEnabledFor(User $user): bool
    {
        $value = static::query()
            ->where('user_id', $user->accountOwnerId())
            ->value('employee_activation_otp_enabled');

        return $value === null ? true : (bool) $value;
    }

    public function resolveActiveWorkingDays(
        ?CarbonInterface $start = null,
        ?CarbonInterface $end = null,
        ?Employee $employee = null
    ): int {
        $type = $this->working_days_type ?? 'fixed';

        if ($type === '5_days') {
            $startDate = $start ? Carbon::parse($start)->startOfDay() : now()->startOfMonth();
            $endDate = $end ? Carbon::parse($end)->endOfDay() : now()->endOfMonth();

            $days = 0;
            for ($date = $startDate->copy(); $date->lte($endDate); $date = $date->addDay()) {
                if ($date->isWeekday()) {
                    $days++;
                }
            }

            return max($days, 1);
        }

        if ($type === '6_days') {
            $startDate = $start ? Carbon::parse($start)->startOfDay() : now()->startOfMonth();
            $endDate = $end ? Carbon::parse($end)->endOfDay() : now()->endOfMonth();

            $days = 0;
            for ($date = $startDate->copy(); $date->lte($endDate); $date = $date->addDay()) {
                if ($date->dayOfWeekIso <= 6) {
                    $days++;
                }
            }

            return max($days, 1);
        }

        if ($type === 'shift_count') {
            if ($employee) {
                $startDate = $start ? Carbon::parse($start)->startOfDay() : now()->startOfMonth();
                $endDate = $end ? Carbon::parse($end)->endOfDay() : now()->endOfMonth();
                $startStr = $startDate->toDateString();
                $endStr = $endDate->toDateString();

                if ($employee->relationLoaded('schedules') && $employee->schedules->isNotEmpty()) {
                    $count = $employee->schedules
                        ->filter(function ($s) use ($startStr, $endStr): bool {
                            $wDate = $s->work_date ? Carbon::parse($s->work_date)->toDateString() : null;

                            return $wDate !== null && $wDate >= $startStr && $wDate <= $endStr && ! (bool) $s->is_day_off;
                        })
                        ->count();
                } else {
                    $count = EmployeeSchedule::query()
                        ->where('employee_id', $employee->id)
                        ->whereBetween('work_date', [$startStr, $endStr])
                        ->where('is_day_off', false)
                        ->count();
                }

                if ($count > 0) {
                    return $count;
                }
            }

            return max((int) ($this->active_working_days ?? 22), 1);
        }

        return max((int) ($this->active_working_days ?? 22), 1);
    }
}
