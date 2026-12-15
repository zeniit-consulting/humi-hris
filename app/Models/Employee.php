<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class Employee extends Model
{
    /** @use HasFactory<\Database\Factories\EmployeeFactory> */
    use BelongsToAccount, HasFactory;

    public const EMPLOYMENT_TYPES = ['DW', 'FL', 'PKWT', 'PKWTT', 'OS'];

    public const TIMEZONES = [
        'Asia/Jakarta' => 'WIB',
        'Asia/Makassar' => 'WITA',
        'Asia/Jayapura' => 'WIT',
    ];

    private static ?bool $hasCreatedByUserIdColumn = null;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'created_by_user_id',
        'sub_company_id',
        'attendance_location_ids',
        'is_wfa',
        'is_whitelisted',
        'timezone',
        'employee_code',
        'first_name',
        'last_name',
        'email',
        'phone',
        'telegram_chat_id',
        'telegram_username',
        'gender',
        'birth_place',
        'birth_date',
        'last_education',
        'marital_status',
        'children_count',
        'hire_date',
        'offboarded_at',
        'offboarding_reason',
        'offboarding_notes',
        'employment_status',
        'employment_type',
        'contract_duration_months',
        'contract_end_date',
        'probation_duration_months',
        'probation_end_date',
        'pkwtt_activated_at',
        'pph21_method',
        'pph21_rate',
        'pph21_enabled',
        'ptkp_category',
        'division_id',
        'position_id',
        'manager_id',
        'base_salary',
        'salary_type',
        'daily_wage',
        'service_fee_points',
        'weekly_work_hour_quota',
        'address',
        'domicile_address',
        'family_card_number',
        'ktp_number',
        'npwp_number',
        'company_saving_initial_balance',
        'blood_type',
        'religion',
        'bpjs_kesehatan_number',
        'bpjs_ketenagakerjaan_number',
        'bpjs_kesehatan_enabled',
        'bpjs_ketenagakerjaan_enabled',
        'bpjs_jkk_enabled',
        'bpjs_jkm_enabled',
        'bpjs_jht_enabled',
        'bpjs_jp_enabled',
        'bpjs_kesehatan_class',
        'bpjs_kesehatan_reported_wage',
        'private_insurance_enabled',
        'private_insurance_name',
        'private_insurance_nominal',
        'override_overtime',
        'overtime_settings',
        'override_late_penalty',
        'late_penalty_enabled',
        'late_tolerance_minutes',
        'late_penalty_type',
        'late_penalty_tiers',
        'late_base_penalty_minutes',
        'late_base_penalty_amount',
        'late_incremental_penalty_amount',
        'late_incremental_unit_minutes',
        'override_early_leave_penalty',
        'early_leave_penalty_enabled',
        'early_leave_tolerance_minutes',
        'early_leave_penalty_type',
        'early_leave_penalty_tiers',
        'early_leave_base_penalty_minutes',
        'early_leave_base_penalty_amount',
        'early_leave_incremental_penalty_amount',
        'early_leave_incremental_unit_minutes',
        'sim_a_number',
        'sim_b_number',
        'sim_c_number',
        'biological_mother_name',
        'emergency_contact_name',
        'emergency_contact_phone',
        'emergency_contact_relationship',
        'notes',
        'face_embedding',
        'face_photo_url',
        'face_enrolled_at',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'weekly_work_hour_quota' => 'float',
            'children_count' => 'integer',
            'hire_date' => 'date',
            'contract_duration_months' => 'integer',
            'contract_end_date' => 'date',
            'probation_duration_months' => 'integer',
            'probation_end_date' => 'date',
            'pkwtt_activated_at' => 'date',
            'offboarded_at' => 'date',
            'base_salary' => 'decimal:2',
            'daily_wage' => 'decimal:2',
            'service_fee_points' => 'decimal:2',
            'pph21_rate' => 'decimal:2',
            'pph21_enabled' => 'boolean',
            'is_active' => 'boolean',
            'attendance_location_ids' => 'array',
            'is_wfa' => 'boolean',
            'is_whitelisted' => 'boolean',
            'face_embedding' => 'array',
            'face_enrolled_at' => 'datetime',
            'bpjs_kesehatan_enabled' => 'boolean',
            'bpjs_ketenagakerjaan_enabled' => 'boolean',
            'bpjs_jkk_enabled' => 'boolean',
            'bpjs_jkm_enabled' => 'boolean',
            'bpjs_jht_enabled' => 'boolean',
            'bpjs_jp_enabled' => 'boolean',
            'bpjs_kesehatan_reported_wage' => 'decimal:2',
            'private_insurance_enabled' => 'boolean',
            'private_insurance_nominal' => 'decimal:2',
            'override_overtime' => 'boolean',
            'overtime_settings' => 'array',
            'override_late_penalty' => 'boolean',
            'late_penalty_enabled' => 'boolean',
            'late_tolerance_minutes' => 'integer',
            'late_penalty_tiers' => 'array',
            'late_base_penalty_minutes' => 'integer',
            'late_base_penalty_amount' => 'decimal:2',
            'late_incremental_penalty_amount' => 'decimal:2',
            'late_incremental_unit_minutes' => 'integer',
            'override_early_leave_penalty' => 'boolean',
            'early_leave_penalty_enabled' => 'boolean',
            'early_leave_tolerance_minutes' => 'integer',
            'early_leave_penalty_tiers' => 'array',
            'early_leave_base_penalty_minutes' => 'integer',
            'early_leave_base_penalty_amount' => 'decimal:2',
            'early_leave_incremental_penalty_amount' => 'decimal:2',
            'early_leave_incremental_unit_minutes' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::addGlobalScope('sub_user_sub_company_records', function (Builder $builder): void {
            $user = Auth::user();

            if (! $user || ! $user->parent_user_id || $user->role === 'user') {
                return;
            }

            $subCompanyIds = $user->subCompanyScopeIds();

            if ($subCompanyIds === []) {
                $builder->whereRaw('1 = 0');

                return;
            }

            $builder->whereIn($builder->qualifyColumn('sub_company_id'), $subCompanyIds);
        });

        static::creating(function (Employee $employee): void {
            $user = Auth::user();

            if (! $user || ! self::hasCreatedByUserIdColumn() || $employee->created_by_user_id) {
                return;
            }

            $employee->created_by_user_id = $user->id;
        });

        static::saving(function (Employee $employee): void {
            if ($employee->first_name !== null) {
                $employee->first_name = self::formatCapitalizedWords($employee->first_name);
            }
            if ($employee->last_name !== null) {
                $employee->last_name = self::formatCapitalizedWords($employee->last_name);
            }
            if ($employee->birth_place !== null) {
                $employee->birth_place = self::formatCapitalizedWords($employee->birth_place);
            }
            if ($employee->biological_mother_name !== null) {
                $employee->biological_mother_name = self::formatCapitalizedWords($employee->biological_mother_name);
            }
            if ($employee->emergency_contact_name !== null) {
                $employee->emergency_contact_name = self::formatCapitalizedWords($employee->emergency_contact_name);
            }
        });
    }

    private static function hasCreatedByUserIdColumn(): bool
    {
        return self::$hasCreatedByUserIdColumn ??= Schema::hasColumn((new static)->getTable(), 'created_by_user_id');
    }

    /**
     * Get the division of this employee.
     */
    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subCompany(): BelongsTo
    {
        return $this->belongsTo(SubCompany::class);
    }

    /**
     * Get the position of this employee.
     */
    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    /**
     * Get the manager of this employee.
     */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(self::class, 'manager_id');
    }

    /**
     * Get direct reports under this employee.
     */
    public function directReports(): HasMany
    {
        return $this->hasMany(self::class, 'manager_id');
    }

    /**
     * Get all bank accounts of this employee.
     */
    public function bankAccounts(): HasMany
    {
        return $this->hasMany(EmployeeBankAccount::class);
    }

    /**
     * Get attendance records of this employee.
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(EmployeeAttendance::class);
    }

    /**
     * Get schedules assigned to this employee.
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(EmployeeSchedule::class);
    }

    /**
     * Get leave requests of this employee.
     */
    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    /**
     * Get overtime requests of this employee.
     */
    public function overtimeRequests(): HasMany
    {
        return $this->hasMany(OvertimeRequest::class);
    }

    /**
     * Get allowance records of this employee.
     */
    public function allowances(): HasMany
    {
        return $this->hasMany(EmployeeAllowance::class);
    }

    /**
     * Get deduction records of this employee.
     */
    public function deductions(): HasMany
    {
        return $this->hasMany(EmployeeDeduction::class);
    }

    public function reprimands(): HasMany
    {
        return $this->hasMany(EmployeeReprimand::class);
    }

    /**
     * Get payroll items of this employee.
     */
    public function payrollItems(): HasMany
    {
        return $this->hasMany(PayrollItem::class);
    }

    /**
     * Get asset assignment history for this employee.
     */
    public function assetAssignments(): HasMany
    {
        return $this->hasMany(CompanyAssetAssignment::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(EmployeeDocument::class);
    }

    public function employmentHistories(): HasMany
    {
        return $this->hasMany(EmployeeEmploymentHistory::class)->latest('effective_date')->latest('id');
    }

    public function performanceReviews(): HasMany
    {
        return $this->hasMany(PerformanceReview::class);
    }

    public function managedPerformanceReviews(): HasMany
    {
        return $this->hasMany(PerformanceReview::class, 'manager_id');
    }

    /**
     * Capitalize words cleanly (Title Case), handling hyphens and extra whitespace.
     */
    public static function formatCapitalizedWords(?string $name): ?string
    {
        if ($name === null) {
            return null;
        }

        $trimmed = trim((string) preg_replace('/\s+/', ' ', $name));
        if ($trimmed === '') {
            return '';
        }

        $words = explode(' ', $trimmed);
        $capitalized = array_map(function (string $word): string {
            if (str_contains($word, '-')) {
                $subWords = explode('-', $word);

                return implode('-', array_map(
                    fn (string $sw) => mb_convert_case($sw, MB_CASE_TITLE, 'UTF-8'),
                    $subWords
                ));
            }

            return mb_convert_case($word, MB_CASE_TITLE, 'UTF-8');
        }, $words);

        return implode(' ', $capitalized);
    }

    /**
     * Interact with the employee's first name.
     */
    protected function firstName(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => self::formatCapitalizedWords($value),
            set: fn (?string $value) => self::formatCapitalizedWords($value),
        );
    }

    /**
     * Interact with the employee's last name.
     */
    protected function lastName(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => self::formatCapitalizedWords($value),
            set: fn (?string $value) => self::formatCapitalizedWords($value),
        );
    }

    /**
     * Build a full name from first and last name.
     */
    public function getFullNameAttribute(): string
    {
        $fullName = trim(implode(' ', array_filter([$this->first_name, $this->last_name])));

        return self::formatCapitalizedWords($fullName) ?? '';
    }

    /**
     * Get the employee's current age in years.
     */
    public function getAgeAttribute(): ?int
    {
        return $this->birth_date ? (int) $this->birth_date->age : null;
    }

    /**
     * Scope query to active employees (including probation, on_leave, and future offboarding).
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->whereIn('employment_status', ['active', 'probation', 'on_leave'])
            ->where(function ($sub): void {
                $sub->whereNull('offboarded_at')
                    ->orWhereDate('offboarded_at', '>', today());
            });
    }

    /**
     * Scope query to employees who have not resigned or completed offboarding (including inactive ones).
     */
    public function scopeNotOffboarded(Builder $query): Builder
    {
        return $query->whereIn('employment_status', ['active', 'probation', 'on_leave'])
            ->where(function ($sub): void {
                $sub->whereNull('offboarded_at')
                    ->orWhereDate('offboarded_at', '>', today());
            });
    }

    /**
     * Scope query to resigned / offboarded employees whose offboard date has arrived or who are marked resigned.
     */
    public function scopeResigned(Builder $query): Builder
    {
        return $query->where(function ($sub): void {
            $sub->where('employment_status', 'resigned')
                ->orWhere(function ($dateSub): void {
                    $dateSub->whereNotNull('offboarded_at')
                        ->whereDate('offboarded_at', '<=', today());
                });
        });
    }

    /**
     * Check if this employee has an offboarding scheduled for a future date.
     */
    public function isOffboardScheduled(): bool
    {
        return $this->offboarded_at !== null && $this->offboarded_at->isFuture();
    }

    /**
     * Check if this employee is whitelisted (exempt from mandatory attendance, requests, and penalties).
     */
    public function isWhitelisted(): bool
    {
        return (bool) $this->is_whitelisted;
    }

    /**
     * Get the employee's age formatted as "xx tahun".
     */
    public function getAgeFormattedAttribute(): string
    {
        return $this->age !== null ? "{$this->age} tahun" : '-';
    }
}
