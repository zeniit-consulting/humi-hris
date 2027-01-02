<?php

namespace App\Http\Controllers\Hris;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hris\StoreEmployeeRequest;
use App\Http\Requests\Hris\UpdateEmployeeRequest;
use App\Jobs\SendEmployeeInvitationWebhook;
use App\Models\CompanySetting;
use App\Models\Division;
use App\Models\Employee;
use App\Models\EmployeeBankAccount;
use App\Models\EmployeeDocument;
use App\Models\Position;
use App\Models\SubCompany;
use App\Models\User;
use App\Services\EmployeeEmploymentHistoryService;
use App\Services\EmployeeOffboardingService;
use App\Services\UserPortalAccountService;
use App\Support\WhatsAppPhone;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class EmployeeController extends Controller
{
    public function __construct(
        private readonly EmployeeOffboardingService $offboardingService,
    ) {}

    /**
     * Display the HRIS employee dashboard page.
     */
    public function index(Request $request): InertiaResponse
    {
        $user = $request->user();
        $ownerId = $user->accountOwnerId();
        $isResignedList = $request->routeIs('hris.employees.resigned');

        $this->offboardingService->processMaturedOffboardings($ownerId);

        $subCompanyScopeIds = $user->parent_user_id && $user->role !== 'user'
            ? $user->subCompanyScopeIds()
            : null;

        $rawFilters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'division_id' => ['nullable', 'integer', Rule::exists('divisions', 'id')->where('user_id', $ownerId)],
            'sub_company_id' => ['nullable', 'string'],
            'status' => ['nullable', 'string'],
            'sort' => ['nullable', Rule::in([
                'default',
                'name',
                'code',
                'contact',
                'age',
                'division',
                'sub_company',
                'position',
                'hire_date',
                'employment_type',
                'base_salary',
                'status',
            ])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'division_search' => ['nullable', 'string', 'max:100'],
            'position_search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', Rule::in([10, 25, 50, '10', '25', '50'])],
        ]);

        $perPage = in_array((int) ($rawFilters['per_page'] ?? $request->input('per_page')), [10, 25, 50], true)
            ? (int) ($rawFilters['per_page'] ?? $request->input('per_page'))
            : 10;

        $filters = [
            'search' => $rawFilters['search'] ?? '',
            'division_id' => isset($rawFilters['division_id']) ? (string) $rawFilters['division_id'] : '',
            'sub_company_id' => $rawFilters['sub_company_id'] ?? '',
            'status' => $isResignedList ? '' : ($rawFilters['status'] ?? ''),
            'sort' => $rawFilters['sort'] ?? 'sub_company',
            'direction' => $rawFilters['direction'] ?? 'asc',
            'division_search' => $rawFilters['division_search'] ?? '',
            'position_search' => $rawFilters['position_search'] ?? '',
            'per_page' => $perPage,
        ];

        $employees = Employee::query()
            ->with([
                'division:id,name',
                'subCompany:id,code,name',
                'position:id,name',
                'manager:id,employee_code,first_name,last_name',
                'bankAccounts:id,employee_id,bank_name,account_number,account_holder_name,branch,currency,is_primary',
                'allowances:id,employee_id,name,amount,calculation_type,is_active,effective_start_date,effective_end_date,notes',
                'documents:id,employee_id,document_type,document_number,issued_at,expires_at,issuing_authority,file_path,file_disk,file_original_name,file_mime_type,file_size,notes,verified_at,verified_by',
                'employmentHistories.createdBy:id,name',
            ])
            ->when(
                $isResignedList,
                fn ($query) => $query->resigned(),
                fn ($query) => $query->notOffboarded(),
            )
            ->when($filters['search'] !== '', function ($query) use ($filters): void {
                $query->where(function ($builder) use ($filters): void {
                    $builder
                        ->where('employee_code', 'like', '%'.$filters['search'].'%')
                        ->orWhere('first_name', 'like', '%'.$filters['search'].'%')
                        ->orWhere('last_name', 'like', '%'.$filters['search'].'%')
                        ->orWhere('email', 'like', '%'.$filters['search'].'%');
                });
            })
            ->when($filters['division_id'] !== '', fn ($query) => $query->where('division_id', $filters['division_id']))
            ->when($filters['sub_company_id'] === '__internal', fn ($query) => $query->whereNull('sub_company_id'))
            ->when(
                $filters['sub_company_id'] !== '' && $filters['sub_company_id'] !== '__internal',
                fn ($query) => $query->where('sub_company_id', $filters['sub_company_id']),
            )
            ->when($filters['status'] !== '', fn ($query) => $query->where('employment_status', $filters['status']))
            ->when($filters['sort'] === 'name', fn ($query) => $query
                ->orderBy('first_name', $filters['direction'])
                ->orderBy('last_name', $filters['direction']))
            ->when($filters['sort'] === 'code', fn ($query) => $query->orderBy('employee_code', $filters['direction']))
            ->when($filters['sort'] === 'contact', fn ($query) => $query->orderBy('email', $filters['direction']))
            ->when($filters['sort'] === 'age', function ($query) use ($filters): void {
                $direction = $filters['direction'] === 'desc' ? 'asc' : 'desc';
                $query->orderByRaw('CASE WHEN birth_date IS NULL THEN 1 ELSE 0 END, birth_date '.$direction);
            })
            ->when($filters['sort'] === 'division', fn ($query) => $query->orderBy(
                Division::query()->select('name')->whereColumn('divisions.id', 'employees.division_id'),
                $filters['direction'],
            ))
            ->when(in_array($filters['sort'], ['sub_company', 'default'], true), function ($query) use ($filters): void {
                $dir = $filters['direction'] === 'desc' ? 'desc' : 'asc';
                $query
                    ->orderByRaw('CASE WHEN employees.sub_company_id IS NULL THEN 0 ELSE 1 END '.$dir)
                    ->orderBy(
                        SubCompany::query()->select('name')->whereColumn('sub_companies.id', 'employees.sub_company_id'),
                        $dir
                    )
                    ->orderBy('employees.id', $dir)
                    ->orderBy('employees.employment_type', $dir)
                    ->orderBy('employees.employment_status', $dir)
                    ->orderBy('employees.first_name', $dir)
                    ->orderBy('employees.last_name', $dir);
            })
            ->when($filters['sort'] === 'position', fn ($query) => $query->orderBy(
                Position::query()->select('name')->whereColumn('positions.id', 'employees.position_id'),
                $filters['direction'],
            ))
            ->when($filters['sort'] === 'hire_date', fn ($query) => $query->orderBy('hire_date', $filters['direction']))
            ->when($filters['sort'] === 'employment_type', fn ($query) => $query->orderBy('employment_type', $filters['direction']))
            ->when($filters['sort'] === 'base_salary', fn ($query) => $query->orderBy('base_salary', $filters['direction']))
            ->when($filters['sort'] === 'status', fn ($query) => $query->orderBy('employment_status', $filters['direction']))
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (Employee $employee) => [
                'id' => $employee->id,
                'employee_code' => $employee->employee_code,
                'first_name' => $employee->first_name,
                'last_name' => $employee->last_name,
                'full_name' => $employee->full_name,
                'email' => $employee->email,
                'phone' => $employee->phone,
                'gender' => $employee->gender,
                'birth_place' => $employee->birth_place,
                'birth_date' => $employee->birth_date?->format('Y-m-d'),
                'age' => $employee->age,
                'age_formatted' => $employee->age_formatted,
                'last_education' => $employee->last_education,
                'marital_status' => $employee->marital_status,
                'children_count' => $employee->children_count,
                'hire_date' => $employee->hire_date?->format('Y-m-d'),
                'offboarded_at' => $employee->offboarded_at?->format('Y-m-d'),
                'offboarding_reason' => $employee->offboarding_reason,
                'offboarding_notes' => $employee->offboarding_notes,
                'is_offboard_scheduled' => $employee->isOffboardScheduled(),
                'employment_status' => $employee->employment_status,
                'employment_type' => $employee->employment_type,
                'daily_wage' => $employee->daily_wage,
                'service_fee_points' => $employee->service_fee_points,
                'contract_duration_months' => $employee->contract_duration_months,
                'contract_end_date' => $employee->contract_end_date?->format('Y-m-d'),
                'probation_duration_months' => $employee->probation_duration_months,
                'probation_end_date' => $employee->probation_end_date?->format('Y-m-d'),
                'pkwtt_activated_at' => $employee->pkwtt_activated_at?->format('Y-m-d'),
                'pph21_method' => $employee->pph21_method,
                'pph21_rate' => (int) $employee->pph21_rate,
                'pph21_enabled' => (bool) ($employee->pph21_enabled ?? ($employee->pph21_method !== 'none')),
                'ptkp_category' => $employee->ptkp_category,
                'division_id' => $employee->division_id,
                'sub_company_id' => $employee->sub_company_id,
                'attendance_location_ids' => $employee->attendance_location_ids ?? [],
                'is_wfa' => $employee->is_wfa,
                'is_whitelisted' => (bool) ($employee->is_whitelisted ?? false),
                'timezone' => $employee->timezone,
                'position_id' => $employee->position_id,
                'manager_id' => $employee->manager_id,
                'base_salary' => $employee->base_salary ? (int) $employee->base_salary : null,
                'salary_type' => (string) ($employee->salary_type ?? 'gross'),
                'address' => $employee->address,
                'domicile_address' => $employee->domicile_address,
                'family_card_number' => $employee->family_card_number,
                'ktp_number' => $employee->ktp_number,
                'npwp_number' => $employee->npwp_number,
                'blood_type' => $employee->blood_type,
                'religion' => $employee->religion,
                'bpjs_kesehatan_number' => $employee->bpjs_kesehatan_number,
                'bpjs_ketenagakerjaan_number' => $employee->bpjs_ketenagakerjaan_number,
                'bpjs_kesehatan_enabled' => (bool) ($employee->bpjs_kesehatan_enabled ?? true),
                'bpjs_ketenagakerjaan_enabled' => (bool) ($employee->bpjs_ketenagakerjaan_enabled ?? true),
                'bpjs_jkk_enabled' => (bool) ($employee->bpjs_jkk_enabled ?? true),
                'bpjs_jkm_enabled' => (bool) ($employee->bpjs_jkm_enabled ?? true),
                'bpjs_jht_enabled' => (bool) ($employee->bpjs_jht_enabled ?? true),
                'bpjs_jp_enabled' => (bool) ($employee->bpjs_jp_enabled ?? true),
                'bpjs_kesehatan_class' => (string) ($employee->bpjs_kesehatan_class ?? 'I'),
                'bpjs_kesehatan_reported_wage' => $employee->bpjs_kesehatan_reported_wage
                    ? (int) $employee->bpjs_kesehatan_reported_wage
                    : null,
                'private_insurance_enabled' => (bool) ($employee->private_insurance_enabled ?? false),
                'private_insurance_name' => (string) ($employee->private_insurance_name ?? ''),
                'private_insurance_nominal' => (float) ($employee->private_insurance_nominal ?? 0),
                'company_saving_initial_balance' => (float) ($employee->company_saving_initial_balance ?? 0),
                ...$this->serializeEmployeePenaltyOverrides($employee),
                'override_overtime' => (bool) ($employee->override_overtime ?? false),
                'overtime_settings' => $employee->overtime_settings,
                'sim_a_number' => $employee->sim_a_number,
                'sim_b_number' => $employee->sim_b_number,
                'sim_c_number' => $employee->sim_c_number,
                'biological_mother_name' => $employee->biological_mother_name,
                'emergency_contact_name' => $employee->emergency_contact_name,
                'emergency_contact_phone' => $employee->emergency_contact_phone,
                'emergency_contact_relationship' => $employee->emergency_contact_relationship,
                'notes' => $employee->notes,
                'face_enrolled' => ! empty($employee->face_embedding),
                'face_photo_url' => $employee->face_photo_url,
                'face_enrolled_at' => $employee->face_enrolled_at?->format('Y-m-d H:i'),
                'is_active' => $employee->is_active,
                'division' => $employee->division ? [
                    'id' => $employee->division->id,
                    'name' => $employee->division->name,
                ] : null,
                'sub_company' => $employee->subCompany ? [
                    'id' => $employee->subCompany->id,
                    'code' => $employee->subCompany->code,
                    'name' => $employee->subCompany->name,
                ] : null,
                'position' => $employee->position ? [
                    'id' => $employee->position->id,
                    'name' => $employee->position->name,
                ] : null,
                'manager' => $employee->manager ? [
                    'id' => $employee->manager->id,
                    'full_name' => $employee->manager->full_name,
                    'employee_code' => $employee->manager->employee_code,
                ] : null,
                'bank_accounts' => $employee->bankAccounts
                    ->sortByDesc('is_primary')
                    ->map(fn ($bankAccount) => [
                        'id' => $bankAccount->id,
                        'bank_name' => $bankAccount->bank_name,
                        'account_number' => $bankAccount->account_number,
                        'account_holder_name' => $bankAccount->account_holder_name,
                        'branch' => $bankAccount->branch,
                        'currency' => $bankAccount->currency,
                        'fixed_allowance_amount' => $bankAccount->fixed_allowance_amount,
                        'is_primary' => $bankAccount->is_primary,
                    ])
                    ->values(),
                'allowances' => $employee->allowances
                    ->sortBy('name')
                    ->map(fn ($allowance) => [
                        'id' => $allowance->id,
                        'name' => $allowance->name,
                        'amount' => $allowance->amount,
                        'calculation_type' => $allowance->calculation_type ?: 'monthly',
                        'is_active' => $allowance->is_active,
                        'effective_start_date' => $allowance->effective_start_date?->format('Y-m-d'),
                        'effective_end_date' => $allowance->effective_end_date?->format('Y-m-d'),
                        'notes' => $allowance->notes,
                    ])
                    ->values(),
                'documents' => $employee->documents
                    ->sortBy('document_type')
                    ->map(fn (EmployeeDocument $document) => [
                        'id' => $document->id,
                        'document_type' => $document->document_type,
                        'document_number' => $document->document_number,
                        'issued_at' => $document->issued_at?->format('Y-m-d'),
                        'expires_at' => $document->expires_at?->format('Y-m-d'),
                        'issuing_authority' => $document->issuing_authority,
                        'file_original_name' => $document->file_original_name,
                        'file_mime_type' => $document->file_mime_type,
                        'file_size' => $document->file_size,
                        'notes' => $document->notes,
                        'verified_at' => $document->verified_at?->format(DATE_ATOM),
                        'compliance_status' => $document->complianceStatus(),
                        'download_url' => $document->file_path
                            ? route('hris.employees.documents.download', [
                                'employee' => $employee->id,
                                'employeeDocument' => $document->id,
                            ])
                            : null,
                    ])
                    ->values(),
                'compliance_summary' => [
                    'valid' => $employee->documents->filter(fn (EmployeeDocument $document) => $document->complianceStatus() === 'valid')->count(),
                    'expiring' => $employee->documents->filter(fn (EmployeeDocument $document) => $document->complianceStatus() === 'expiring')->count(),
                    'expired' => $employee->documents->filter(fn (EmployeeDocument $document) => $document->complianceStatus() === 'expired')->count(),
                    'missing_files' => $employee->documents->filter(fn (EmployeeDocument $document) => $document->complianceStatus() === 'missing')->count(),
                ],
                'employment_histories' => $employee->employmentHistories
                    ->map(fn ($history) => [
                        'id' => $history->id,
                        'event_type' => $history->event_type,
                        'effective_date' => $history->effective_date?->format('Y-m-d'),
                        'old_status' => $history->old_status,
                        'new_status' => $history->new_status,
                        'old_division_name' => $history->old_division_name,
                        'new_division_name' => $history->new_division_name,
                        'old_position_name' => $history->old_position_name,
                        'new_position_name' => $history->new_position_name,
                        'notes' => $history->notes,
                        'old_contract_duration_months' => $history->old_contract_duration_months,
                        'new_contract_duration_months' => $history->new_contract_duration_months,
                        'old_contract_end_date' => $history->old_contract_end_date?->format('Y-m-d'),
                        'new_contract_end_date' => $history->new_contract_end_date?->format('Y-m-d'),
                        'old_base_salary' => $history->old_base_salary,
                        'new_base_salary' => $history->new_base_salary,
                        'old_daily_wage' => $history->old_daily_wage,
                        'new_daily_wage' => $history->new_daily_wage,
                        'created_by_name' => $history->createdBy?->name,
                    ])
                    ->values(),
                'portal_user' => (function () use ($employee) {
                    if (! $employee->email && ! $employee->phone) {
                        return null;
                    }

                    return $this->portalUserQuery($employee)
                        ->first(['id', 'email', 'phone', 'requires_password_change', 'suspended_at'])
                        ?->toArray();
                })(),
            ]);
        $divisions = Division::query()
            ->withCount(['employees', 'positions'])
            ->when($filters['division_search'] !== '', function ($query) use ($filters): void {
                $query->where(function ($builder) use ($filters): void {
                    $builder
                        ->where('code', 'like', '%'.$filters['division_search'].'%')
                        ->orWhere('name', 'like', '%'.$filters['division_search'].'%');
                });
            })
            ->orderBy('name')
            ->paginate(5, ['*'], 'division_page')
            ->withQueryString()
            ->through(fn (Division $division) => [
                'id' => $division->id,
                'code' => $division->code,
                'name' => $division->name,
                'description' => $division->description,
                'is_active' => $division->is_active,
                'employees_count' => $division->employees_count,
                'positions_count' => $division->positions_count,
            ]);

        $positions = Position::query()
            ->with(['division:id,name', 'parentPosition:id,name'])
            ->withCount('employees')
            ->when($filters['position_search'] !== '', function ($query) use ($filters): void {
                $query->where(function ($builder) use ($filters): void {
                    $builder
                        ->where('code', 'like', '%'.$filters['position_search'].'%')
                        ->orWhere('name', 'like', '%'.$filters['position_search'].'%')
                        ->orWhere('level', 'like', '%'.$filters['position_search'].'%');
                });
            })
            ->orderByRaw('CASE WHEN parent_position_id IS NULL THEN 0 ELSE 1 END')
            ->orderBy('parent_position_id')
            ->orderBy('name')
            ->paginate(5, ['*'], 'position_page')
            ->withQueryString()
            ->through(fn (Position $position) => [
                'id' => $position->id,
                'division_id' => $position->division_id,
                'parent_position_id' => $position->parent_position_id,
                'code' => $position->code,
                'name' => $position->name,
                'level' => $position->level,
                'level_label' => match ((string) $position->level) {
                    '0' => 'Direktur Utama',
                    '1' => 'Direktur Divisi',
                    '2' => 'Manager',
                    '3' => 'Senior Staff / Supervisor',
                    '4' => 'Staff',
                    '5' => 'Operator / Pelaksana',
                    default => $position->level,
                },
                'description' => $position->description,
                'is_active' => $position->is_active,
                'employees_count' => $position->employees_count,
                'division' => $position->division ? [
                    'id' => $position->division->id,
                    'name' => $position->division->name,
                ] : null,
                'parent_position' => $position->parentPosition ? [
                    'id' => $position->parentPosition->id,
                    'name' => $position->parentPosition->name,
                ] : null,
            ]);

        $managerOptions = Employee::query()
            ->select(['id', 'employee_code', 'first_name', 'last_name'])
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get()
            ->map(fn (Employee $employee) => [
                'id' => $employee->id,
                'label' => $employee->employee_code.' - '.$employee->full_name,
            ]);

        $positionOptions = Position::query()
            ->with('division:id,name')
            ->withCount('employees')
            ->orderBy('name')
            ->get()
            ->map(fn (Position $position) => [
                'id' => $position->id,
                'division_id' => $position->division_id,
                'code' => $position->code,
                'name' => $position->name,
                'level' => $position->level,
                'division_name' => $position->division?->name,
                'employees_count' => $position->employees_count,
            ])
            ->values();

        $divisionOptions = Division::query()
            ->withCount('employees')
            ->orderBy('name')
            ->get()
            ->map(fn (Division $division) => [
                'id' => $division->id,
                'code' => $division->code,
                'name' => $division->name,
                'employees_count' => $division->employees_count,
            ])
            ->values();

        $subCompanyOptions = SubCompany::query()
            ->withCount('employees')
            ->where('is_active', true)
            ->when(
                $subCompanyScopeIds !== null,
                fn ($query) => $query->whereIn('id', $subCompanyScopeIds),
            )
            ->orderBy('name')
            ->get()
            ->map(fn (SubCompany $subCompany) => [
                'id' => $subCompany->id,
                'code' => $subCompany->code,
                'name' => $subCompany->name,
                'employees_count' => $subCompany->employees_count,
            ])
            ->values();

        $companySetting = CompanySetting::query()->where('user_id', $ownerId)->first();
        $attendanceLocations = collect($companySetting?->attendance_locations ?? [])
            ->map(fn (array $location): array => [
                'id' => (string) ($location['id'] ?? (string) Str::uuid()),
                ...$location,
            ])
            ->values()
            ->all();

        if ($companySetting && $attendanceLocations !== ($companySetting->attendance_locations ?? [])) {
            $companySetting->update(['attendance_locations' => $attendanceLocations]);
        }

        return Inertia::render('hris/employees/index', [
            'employeeList' => $isResignedList ? 'resigned' : 'active',
            'employees' => $employees,
            'divisions' => $divisions,
            'positions' => $positions,
            'divisionOptions' => $divisionOptions,
            'subCompanyOptions' => $subCompanyOptions,
            'parentCompanyName' => trim((string) ($companySetting?->name ?? ''))
                ?: trim((string) ($request->user()->company_name ?? ''))
                ?: null,
            'positionOptions' => $positionOptions,
            'managerOptions' => $managerOptions,
            'attendanceLocationOptions' => collect($attendanceLocations)
                ->map(fn (array $location): array => [
                    'id' => (string) ($location['id'] ?? ''),
                    'name' => (string) ($location['name'] ?? 'Lokasi absensi'),
                    'address' => $location['address'] ?? null,
                ])
                ->filter(fn (array $location): bool => $location['id'] !== '')
                ->values(),
            'employeeAccess' => [
                'requires_sub_company' => $subCompanyScopeIds !== null,
                'sub_company_scope_ids' => $subCompanyScopeIds ?? [],
            ],
            'filters' => $filters,
            'stats' => [
                'employees_total' => Employee::query()
                    ->when($subCompanyScopeIds !== null, fn ($query) => $query->whereIn('sub_company_id', $subCompanyScopeIds))
                    ->notOffboarded()
                    ->count(),
                'employees_active' => Employee::query()
                    ->when($subCompanyScopeIds !== null, fn ($query) => $query->whereIn('sub_company_id', $subCompanyScopeIds))
                    ->active()
                    ->count(),
                'employees_by_type' => collect(Employee::EMPLOYMENT_TYPES)
                    ->mapWithKeys(fn (string $type) => [
                        $type => Employee::query()
                            ->when($subCompanyScopeIds !== null, fn ($query) => $query->whereIn('sub_company_id', $subCompanyScopeIds))
                            ->active()
                            ->where('employment_type', $type)
                            ->count(),
                    ])
                    ->all(),
                'divisions_total' => Division::query()->count(),
                'positions_total' => Position::query()->count(),
            ],
            'options' => [
                'employment_statuses' => $isResignedList ? [] : ['active', 'probation', 'on_leave'],
                'employment_types' => Employee::EMPLOYMENT_TYPES,
                'timezones' => collect(Employee::TIMEZONES)
                    ->map(fn (string $label, string $value): array => [
                        'value' => $value,
                        'label' => $label.' - '.$value,
                    ])
                    ->values(),
                'pph21_methods' => [
                    [
                        'value' => 'ter_bulanan',
                        'label' => 'TER Bulanan (Gross - PP 58/2023)',
                        'description' => 'Otomatis dihitung berdasarkan PP 58/2023 sesuai PTKP dan gaji bruto bulanan. PPh21 dipotong dari gaji.',
                    ],
                    [
                        'value' => 'ter_bulanan_net',
                        'label' => 'TER Bulanan (Net / Ditanggung Perusahaan)',
                        'description' => 'Otomatis dihitung berdasarkan PP 58/2023. PPh21 ditanggung penuh oleh perusahaan.',
                    ],
                    [
                        'value' => 'ter_bulanan_gross_up',
                        'label' => 'TER Bulanan (Gross Up / Tunjangan Pajak)',
                        'description' => 'Otomatis dihitung dengan formula gross-up PP 58/2023. Karyawan mendapat tunjangan pajak sebanding potongan.',
                    ],
                    [
                        'value' => 'ter_harian',
                        'label' => 'Mekanisme TER Harian (Pegawai Tidak Tetap)',
                        'description' => 'Untuk pegawai tidak tetap atau tenaga lepas dengan upah harian/mingguan/satuan.',
                    ],
                    [
                        'value' => 'gross',
                        'label' => 'Metode Gross (Gaji Kotor)',
                        'description' => 'Nominal PPh21 menjadi potongan gaji karyawan.',
                    ],
                    [
                        'value' => 'net',
                        'label' => 'Metode Net (Gaji Bersih)',
                        'description' => 'PPh21 ditanggung perusahaan sebagai beban perusahaan.',
                    ],
                    [
                        'value' => 'gross_up',
                        'label' => 'Metode Gross Up (Tunjangan Pajak)',
                        'description' => 'Nominal PPh21 otomatis ditambahkan sebagai tunjangan, lalu dipotong kembali sebagai PPh21.',
                    ],
                ],
                'genders' => ['male', 'female', 'other'],
                'marital_statuses' => ['single', 'married', 'divorced', 'widowed'],
                'last_education_levels' => [
                    'SD',
                    'SMP',
                    'SMA/SMK',
                    'D1',
                    'D2',
                    'D3',
                    'D4',
                    'S1',
                    'S2',
                    'S3',
                ],
                'document_types' => [
                    ['value' => 'ktp', 'label' => 'KTP'],
                    ['value' => 'kk', 'label' => 'Kartu Keluarga'],
                    ['value' => 'npwp', 'label' => 'NPWP'],
                    ['value' => 'bpjs_kesehatan', 'label' => 'BPJS Kesehatan'],
                    ['value' => 'bpjs_ketenagakerjaan', 'label' => 'BPJS Ketenagakerjaan'],
                    ['value' => 'ijazah', 'label' => 'Ijazah'],
                    ['value' => 'sertifikat', 'label' => 'Sertifikat'],
                    ['value' => 'passport', 'label' => 'Paspor'],
                    ['value' => 'sim', 'label' => 'SIM'],
                    ['value' => 'kontrak_kerja', 'label' => 'Kontrak Kerja'],
                    ['value' => 'lainnya', 'label' => 'Lainnya'],
                ],
                'position_levels' => [
                    ['value' => '0', 'label' => 'Level 0 - Direktur Utama'],
                    ['value' => '1', 'label' => 'Level 1 - Direktur Divisi'],
                    ['value' => '2', 'label' => 'Level 2 - Manager'],
                    ['value' => '3', 'label' => 'Level 3 - Senior Staff / Supervisor'],
                    ['value' => '4', 'label' => 'Level 4 - Staff'],
                    ['value' => '5', 'label' => 'Level 5 - Operator / Pelaksana'],
                ],
            ],
            'defaultPenaltySettings' => $this->defaultPenaltySettings($companySetting),
            'defaultOvertimeSettings' => \App\Support\EmployeeOvertimeRules::companyDefaults($companySetting),
        ]);
    }

    /**
     * Display employees who have completed offboarding.
     */
    public function resigned(Request $request): InertiaResponse
    {
        return $this->index($request);
    }

    /**
     * Export employees data to XLS-compatible file.
     */
    public function export(Request $request): StreamedResponse|HttpResponse
    {
        $ownerId = $request->user()->accountOwnerId();

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'division_id' => ['nullable', 'integer', Rule::exists('divisions', 'id')->where('user_id', $ownerId)],
            'sub_company_id' => ['nullable', 'string'],
            'status' => ['nullable', 'string'],
            'category' => ['required', Rule::in(['personal', 'administration', 'payroll', 'employment', 'all'])],
            'format' => ['nullable', Rule::in(['xls', 'pdf'])],
        ]);

        $rows = Employee::query()
            ->with([
                'division:id,name',
                'subCompany:id,name',
                'position:id,name',
                'manager:id,employee_code,first_name,last_name',
                'bankAccounts:id,employee_id,bank_name,account_number,account_holder_name,fixed_allowance_amount,is_primary',
                'allowances:id,employee_id,name,amount,calculation_type,is_active',
            ])
            ->when(($filters['search'] ?? '') !== '', function ($query) use ($filters): void {
                $query->where(function ($builder) use ($filters): void {
                    $builder
                        ->where('employee_code', 'like', '%'.$filters['search'].'%')
                        ->orWhere('first_name', 'like', '%'.$filters['search'].'%')
                        ->orWhere('last_name', 'like', '%'.$filters['search'].'%')
                        ->orWhere('email', 'like', '%'.$filters['search'].'%');
                });
            })
            ->when(isset($filters['division_id']), fn ($query) => $query->where('division_id', $filters['division_id']))
            ->when(($filters['sub_company_id'] ?? '') === '__internal', fn ($query) => $query->whereNull('sub_company_id'))
            ->when(
                ($filters['sub_company_id'] ?? '') !== '' && ($filters['sub_company_id'] ?? '') !== '__internal',
                fn ($query) => $query->where('sub_company_id', $filters['sub_company_id']),
            )
            ->when(($filters['status'] ?? '') !== '', fn ($query) => $query->where('employment_status', $filters['status']))
            ->orderByRaw('CASE WHEN employees.sub_company_id IS NULL THEN 0 ELSE 1 END asc')
            ->orderBy(
                SubCompany::query()->select('name')->whereColumn('sub_companies.id', 'employees.sub_company_id'),
                'asc'
            )
            ->orderBy('employees.id', 'asc')
            ->orderBy('employees.employment_type', 'asc')
            ->orderBy('employees.employment_status', 'asc')
            ->orderBy('employees.first_name', 'asc')
            ->orderBy('employees.last_name', 'asc')
            ->get();

        $category = $filters['category'];
        $format = $filters['format'] ?? 'xls';
        $columns = $this->employeeExportColumns($category);
        $fileName = 'employees_'.$category.'_'.now()->format('Ymd_His').'.'.$format;

        if ($format === 'pdf') {
            return Pdf::loadView('hris.employees.export', [
                'documentTitle' => $fileName,
                'categoryLabel' => match ($category) {
                    'personal' => 'Data Pribadi',
                    'administration' => 'Data Administrasi',
                    'payroll' => 'Data Payroll',
                    'employment' => 'Data Pekerjaan',
                    default => 'Seluruh Data',
                },
                'headers' => array_column($columns, 'header'),
                'rows' => $rows->map(fn (Employee $employee): array => array_map(
                    fn (array $column): mixed => $column['value']($employee),
                    $columns,
                )),
                'generatedAt' => now()->locale('id')->translatedFormat('d F Y H:i'),
            ])
                ->setPaper('a3', 'landscape')
                ->download($fileName);
        }

        return response()->streamDownload(function () use ($columns, $rows): void {
            $out = fopen('php://output', 'wb');

            fputcsv($out, array_column($columns, 'header'), "\t");

            foreach ($rows as $employee) {
                fputcsv($out, array_map(
                    fn (array $column): mixed => $this->spreadsheetExportValue(
                        $column['value']($employee),
                        $column['long_number'] ?? false,
                    ),
                    $columns,
                ), "\t");
            }

            fclose($out);
        }, $fileName, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
        ]);
    }

    /**
     * @return array<int, array{header: string, value: callable(Employee): mixed, long_number?: bool}>
     */
    private function employeeExportColumns(string $category): array
    {
        $identity = [
            ['header' => 'Kode Pegawai', 'value' => fn (Employee $employee) => $employee->employee_code],
            ['header' => 'Nama', 'value' => fn (Employee $employee) => $employee->full_name],
        ];

        $groups = [
            'personal' => [
                ['header' => 'Email', 'value' => fn (Employee $employee) => $employee->email],
                ['header' => 'Telepon', 'value' => fn (Employee $employee) => $employee->phone, 'long_number' => true],
                ['header' => 'Jenis Kelamin', 'value' => fn (Employee $employee) => $employee->gender],
                ['header' => 'Tempat Lahir', 'value' => fn (Employee $employee) => $employee->birth_place],
                ['header' => 'Tanggal Lahir', 'value' => fn (Employee $employee) => $employee->birth_date?->format('Y-m-d')],
                ['header' => 'Usia', 'value' => fn (Employee $employee) => $employee->age_formatted],
                ['header' => 'Pendidikan Terakhir', 'value' => fn (Employee $employee) => $employee->last_education],
                ['header' => 'Status Pernikahan', 'value' => fn (Employee $employee) => $employee->marital_status],
                ['header' => 'Jumlah Anak', 'value' => fn (Employee $employee) => $employee->children_count],
                ['header' => 'Golongan Darah', 'value' => fn (Employee $employee) => $employee->blood_type],
                ['header' => 'Agama', 'value' => fn (Employee $employee) => $employee->religion],
                ['header' => 'Alamat KTP', 'value' => fn (Employee $employee) => $employee->address],
                ['header' => 'Alamat Domisili', 'value' => fn (Employee $employee) => $employee->domicile_address],
                ['header' => 'Kontak Darurat', 'value' => fn (Employee $employee) => $employee->emergency_contact_name],
                ['header' => 'Telepon Darurat', 'value' => fn (Employee $employee) => $employee->emergency_contact_phone, 'long_number' => true],
                ['header' => 'Hubungan Kontak Darurat', 'value' => fn (Employee $employee) => $employee->emergency_contact_relationship],
            ],
            'administration' => [
                ['header' => 'No. KK', 'value' => fn (Employee $employee) => $employee->family_card_number, 'long_number' => true],
                ['header' => 'No. KTP', 'value' => fn (Employee $employee) => $employee->ktp_number, 'long_number' => true],
                ['header' => 'NPWP', 'value' => fn (Employee $employee) => $employee->npwp_number, 'long_number' => true],
                ['header' => 'BPJS Kesehatan', 'value' => fn (Employee $employee) => $employee->bpjs_kesehatan_number, 'long_number' => true],
                ['header' => 'BPJS Ketenagakerjaan', 'value' => fn (Employee $employee) => $employee->bpjs_ketenagakerjaan_number, 'long_number' => true],
                ['header' => 'SIM A', 'value' => fn (Employee $employee) => $employee->sim_a_number, 'long_number' => true],
                ['header' => 'SIM B', 'value' => fn (Employee $employee) => $employee->sim_b_number, 'long_number' => true],
                ['header' => 'SIM C', 'value' => fn (Employee $employee) => $employee->sim_c_number, 'long_number' => true],
                ['header' => 'Nama Ibu Kandung', 'value' => fn (Employee $employee) => $employee->biological_mother_name],
            ],
            'payroll' => [
                ['header' => 'Gaji Pokok', 'value' => fn (Employee $employee) => $employee->base_salary],
                ['header' => 'Metode PPh21', 'value' => fn (Employee $employee) => $employee->pph21_method],
                ['header' => 'Nominal PPh21', 'value' => fn (Employee $employee) => $employee->pph21_rate],
                ['header' => 'Kategori PTKP', 'value' => fn (Employee $employee) => $employee->ptkp_category],
                ['header' => 'Bank Utama', 'value' => fn (Employee $employee) => $this->primaryBankAccount($employee)?->bank_name],
                ['header' => 'No. Rekening', 'value' => fn (Employee $employee) => $this->primaryBankAccount($employee)?->account_number, 'long_number' => true],
                ['header' => 'Nama Pemilik Rekening', 'value' => fn (Employee $employee) => $this->primaryBankAccount($employee)?->account_holder_name],
                ['header' => 'Tunjangan Tetap', 'value' => fn (Employee $employee) => $employee->allowances
                    ->where('is_active', true)
                    ->map(fn ($allowance) => $allowance->name.': '.$allowance->amount)
                    ->implode('; ')],
            ],
            'employment' => [
                ['header' => 'Sub Company', 'value' => fn (Employee $employee) => $employee->subCompany?->name ?? '-'],
                ['header' => 'Divisi', 'value' => fn (Employee $employee) => $employee->division?->name],
                ['header' => 'Jabatan', 'value' => fn (Employee $employee) => $employee->position?->name],
                ['header' => 'Atasan', 'value' => fn (Employee $employee) => $employee->manager?->full_name],
                ['header' => 'Status Karyawan', 'value' => fn (Employee $employee) => $employee->employment_status],
                ['header' => 'Tipe Karyawan', 'value' => fn (Employee $employee) => $employee->employment_type],
                ['header' => 'Tanggal Masuk', 'value' => fn (Employee $employee) => $employee->hire_date?->format('Y-m-d')],
                ['header' => 'Durasi Kontrak (Bulan)', 'value' => fn (Employee $employee) => $employee->contract_duration_months],
                ['header' => 'Tanggal Akhir Kontrak', 'value' => fn (Employee $employee) => $employee->contract_end_date?->format('Y-m-d')],
                ['header' => 'Durasi Probation (Bulan)', 'value' => fn (Employee $employee) => $employee->probation_duration_months],
                ['header' => 'Tanggal Akhir Probation', 'value' => fn (Employee $employee) => $employee->probation_end_date?->format('Y-m-d')],
                ['header' => 'Tanggal Aktivasi PKWTT', 'value' => fn (Employee $employee) => $employee->pkwtt_activated_at?->format('Y-m-d')],
                ['header' => 'WFA', 'value' => fn (Employee $employee) => $employee->is_wfa ? 'Ya' : 'Tidak'],
                ['header' => 'Whitelist', 'value' => fn (Employee $employee) => $employee->is_whitelisted ? 'Ya' : 'Tidak'],
                ['header' => 'Zona Waktu', 'value' => fn (Employee $employee) => $employee->timezone],
                ['header' => 'Aktif', 'value' => fn (Employee $employee) => $employee->is_active ? 'Ya' : 'Tidak'],
                ['header' => 'Tanggal Offboarding', 'value' => fn (Employee $employee) => $employee->offboarded_at?->format('Y-m-d')],
                ['header' => 'Alasan Offboarding', 'value' => fn (Employee $employee) => $employee->offboarding_reason],
                ['header' => 'Catatan Pekerjaan', 'value' => fn (Employee $employee) => $employee->notes],
            ],
        ];

        $selectedColumns = $category === 'all'
            ? array_merge(...array_values($groups))
            : $groups[$category];

        return array_merge($identity, $selectedColumns);
    }

    private function spreadsheetExportValue(mixed $value, bool $longNumber): mixed
    {
        if (! $longNumber || $value === null || $value === '') {
            return $value;
        }

        return "'".$value;
    }

    private function primaryBankAccount(Employee $employee): ?EmployeeBankAccount
    {
        return $employee->bankAccounts->firstWhere('is_primary', true)
            ?? $employee->bankAccounts->first();
    }

    /**
     * Download employee import template file.
     */
    public function downloadImportTemplate(): StreamedResponse
    {
        $fileName = 'Template_Impor_Karyawan.xlsx';
        $ownerId = request()->user()->accountOwnerId();

        $divisions = Division::query()->where('user_id', $ownerId)->orderBy('name')->get();
        $positions = Position::query()->where('user_id', $ownerId)->orderBy('name')->get();
        $subCompanies = SubCompany::query()->where('user_id', $ownerId)->orderBy('name')->get();

        $firstDivision = $divisions->first();
        $sampleDivisionName = $firstDivision ? $firstDivision->name : 'Operasional';

        $firstPosition = $firstDivision
            ? ($positions->firstWhere('division_id', $firstDivision->id) ?? $positions->first())
            : $positions->first();
        $samplePositionName = $firstPosition ? $firstPosition->name : 'Staff Operasional';

        $firstSubCompany = $subCompanies->first();
        $sampleSubCompanyName = $firstSubCompany ? $firstSubCompany->name : '';

        $columns = [
            [
                'header' => 'Kode Pegawai',
                'sample' => 'CONTOH-001',
                'status' => 'Opsional',
                'format' => 'CONTOH-001 (atau kosongkan)',
                'guide' => 'Kode unik pegawai. Kosongkan jika ingin dibuatkan otomatis oleh sistem.',
            ],
            [
                'header' => 'Nama Lengkap',
                'sample' => 'Budi Pratama (CONTOH - HAPUS/UBAH)',
                'status' => 'WAJIB',
                'format' => 'Teks nama lengkap',
                'guide' => 'Nama lengkap karyawan tanpa gelar.',
            ],
            [
                'header' => 'Email',
                'sample' => 'budi.pratama@example.com',
                'status' => 'Opsional',
                'format' => 'email@domain.com',
                'guide' => 'Email aktif dan unik untuk akses login aplikasi web & HSS (Humi Self-service).',
            ],
            [
                'header' => 'No. Telepon / WhatsApp',
                'sample' => '081234567890',
                'status' => 'Opsional',
                'format' => '08xxxxxxxxxx atau +628xxxxxxxxxx',
                'guide' => 'Nomor WhatsApp terdaftar untuk pengiriman notifikasi & OTP login HSS.',
            ],
            [
                'header' => 'Jenis Kelamin',
                'sample' => 'Laki-laki',
                'status' => 'Opsional',
                'format' => 'Pilihan teks',
                'guide' => 'Pilihan nilai yang diterima: Laki-laki, Perempuan, male, female.',
            ],
            [
                'header' => 'Tempat Lahir',
                'sample' => 'Semarang',
                'status' => 'Opsional',
                'format' => 'Nama kota kelahiran',
                'guide' => 'Kota tempat lahir sesuai KTP.',
            ],
            [
                'header' => 'Tanggal Lahir',
                'sample' => '1995-08-17',
                'status' => 'Opsional',
                'format' => 'YYYY-MM-DD (contoh: 1995-08-17)',
                'guide' => 'Tanggal lahir format YYYY-MM-DD.',
            ],
            [
                'header' => 'Divisi',
                'sample' => $sampleDivisionName,
                'status' => 'WAJIB',
                'format' => 'Nama atau Kode Divisi',
                'guide' => 'Wajib sesuai dengan nama atau kode divisi yang terdaftar pada tabel referensi di bawah.',
            ],
            [
                'header' => 'Jabatan',
                'sample' => $samplePositionName,
                'status' => 'WAJIB',
                'format' => 'Nama atau Kode Jabatan',
                'guide' => 'Wajib sesuai dengan nama atau kode jabatan yang terdaftar pada tabel referensi di bawah.',
            ],
            [
                'header' => 'Sub Company',
                'sample' => $sampleSubCompanyName,
                'status' => 'Opsional',
                'format' => 'Nama atau Kode Sub Company',
                'guide' => 'Isi jika karyawan ditempatkan di sub-company / outsourcing (lihat tabel referensi). Kosongkan jika internal.',
            ],
            [
                'header' => 'Kode Atasan',
                'sample' => '-',
                'status' => 'Opsional',
                'format' => 'Kode pegawai atasan atau -',
                'guide' => 'Kode pegawai atasan langsung untuk alur persetujuan (approval workflow).',
            ],
            [
                'header' => 'Tanggal Masuk',
                'sample' => '2024-01-01',
                'status' => 'Opsional',
                'format' => 'YYYY-MM-DD (contoh: 2024-01-01)',
                'guide' => 'Tanggal awal mulai bekerja. Default: tanggal hari ini.',
            ],
            [
                'header' => 'Status Karyawan',
                'sample' => 'Aktif',
                'status' => 'Opsional',
                'format' => 'Pilihan teks',
                'guide' => 'Pilihan yang diterima: Aktif, Percobaan, Cuti, Keluar (atau active, probation, on_leave, resigned). Default: Aktif.',
            ],
            [
                'header' => 'Tipe Karyawan',
                'sample' => 'PKWTT',
                'status' => 'Opsional',
                'format' => 'Pilihan teks',
                'guide' => 'Pilihan yang diterima: PKWTT, PKWT, Freelance, Daily Worker (atau Tetap, Kontrak, FL, DW). Default: PKWTT.',
            ],
            [
                'header' => 'Gaji Pokok',
                'sample' => '5000000',
                'status' => 'Opsional',
                'format' => 'Angka nominal tanpa titik/koma/Rp',
                'guide' => 'Nominal gaji pokok per bulan. Default: 0.',
            ],
            [
                'header' => 'Tunjangan Tetap',
                'sample' => '500000',
                'status' => 'Opsional',
                'format' => 'Angka nominal tanpa titik/koma/Rp',
                'guide' => 'Nominal tunjangan tetap operasional bulanan. Default: 0.',
            ],
            [
                'header' => 'Nama Bank',
                'sample' => 'BCA',
                'status' => 'Opsional',
                'format' => 'Nama bank penggajian',
                'guide' => 'Contoh: BCA, MANDIRI, BRI, BNI, BSI, CIMB, PERMATA, DANAMON, JAGO, SEABANK, dll.',
            ],
            [
                'header' => 'Nomor Rekening',
                'sample' => '1234567890',
                'status' => 'Opsional',
                'format' => 'Hanya digit angka rekening',
                'guide' => 'Nomor rekening bank penggajian karyawan.',
            ],
            [
                'header' => 'Nama Pemilik Rekening',
                'sample' => 'Budi Pratama',
                'status' => 'Opsional',
                'format' => 'Nama pemilik di buku tabungan',
                'guide' => 'Nama pemilik rekening bank. Default: Nama lengkap karyawan.',
            ],
            [
                'header' => 'NIK / No. KTP',
                'sample' => '3374011708950001',
                'status' => 'Opsional',
                'format' => '16 digit angka',
                'guide' => 'Nomor Induk Kependudukan (NIK KTP).',
            ],
            [
                'header' => 'Alamat KTP',
                'sample' => 'Jl. Pemuda No. 10, Semarang',
                'status' => 'Opsional',
                'format' => 'Teks alamat',
                'guide' => 'Alamat domisili atau identitas resmi karyawan sesuai KTP.',
            ],
            [
                'header' => 'Alamat Domisili',
                'sample' => 'Jl. Pemuda No. 10, Semarang',
                'status' => 'Opsional',
                'format' => 'Teks alamat',
                'guide' => 'Alamat tempat tinggal saat ini (kos/rumah domisili).',
            ],
            [
                'header' => 'Metode PPh 21',
                'sample' => 'gross',
                'status' => 'Opsional',
                'format' => 'Pilihan metode pajak',
                'guide' => 'Pilihan yang diterima: ter_bulanan, ter_bulanan_net, ter_bulanan_gross_up, ter_harian, gross, net, gross_up, none. Default: ter_bulanan.',
            ],
            [
                'header' => 'Kategori PTKP',
                'sample' => 'TK/0',
                'status' => 'Opsional',
                'format' => 'Kode PTKP',
                'guide' => 'Pilihan yang diterima: TK/0, TK/1, TK/2, TK/3, K/0, K/1, K/2, K/3. Default: TK/0.',
            ],
        ];

        return response()->streamDownload(function () use ($columns, $divisions, $positions, $subCompanies): void {
            $spreadsheet = new Spreadsheet;
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Template Karyawan');

            $colCount = count($columns);
            $lastColLetter = Coordinate::stringFromColumnIndex($colCount);

            // Row 1: Headers
            foreach ($columns as $index => $colDef) {
                $colLetter = Coordinate::stringFromColumnIndex($index + 1);
                $sheet->setCellValue($colLetter.'1', $colDef['header']);
            }

            // Header Styling (matching Schedule template: FFE2EFDA soft green, bold, center, bordered)
            $sheet->getStyle('A1:'.$lastColLetter.'1')->getFont()->setBold(true);
            $sheet->getStyle('A1:'.$lastColLetter.'1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('A1:'.$lastColLetter.'1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFE2EFDA');
            $sheet->getStyle('A1:'.$lastColLetter.'1')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFD9D9D9');
            $sheet->getStyle('A1:'.$lastColLetter.'1')->getBorders()->getOutline()->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setARGB('FF808080');

            // Row 2: Sample dummy row (matching Schedule template: Italic, FF7F7F7F gray, FFF2F2F2 soft gray fill)
            foreach ($columns as $index => $colDef) {
                $colLetter = Coordinate::stringFromColumnIndex($index + 1);
                $sheet->setCellValueExplicit($colLetter.'2', (string) $colDef['sample'], DataType::TYPE_STRING);
            }
            $sheet->getStyle('A2:'.$lastColLetter.'2')->getFont()->setItalic(true)->getColor()->setARGB('FF7F7F7F');
            $sheet->getStyle('A2:'.$lastColLetter.'2')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF2F2F2');
            $sheet->getStyle('A2:'.$lastColLetter.'2')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFD9D9D9');

            // Auto-size columns for Sheet 1
            for ($i = 1; $i <= $colCount; $i++) {
                $colLetter = Coordinate::stringFromColumnIndex($i);
                $sheet->getColumnDimension($colLetter)->setAutoSize(true);
            }

            // Sheet 2: Panduan & Pilihan Data
            $helpSheet = $spreadsheet->createSheet();
            $helpSheet->setTitle('Panduan & Pilihan Data');

            $helpSheet->setCellValue('A1', 'Nama Kolom');
            $helpSheet->setCellValue('B1', 'Status');
            $helpSheet->setCellValue('C1', 'Format / Contoh');
            $helpSheet->setCellValue('D1', 'Pilihan Nilai yang Diterima Sistem & Keterangan');

            $helpHeaderRange = 'A1:D1';
            $helpSheet->getStyle($helpHeaderRange)->getFont()->setBold(true);
            $helpSheet->getStyle($helpHeaderRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFDDEBF7');
            $helpSheet->getStyle($helpHeaderRange)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $r = 2;
            foreach ($columns as $colDef) {
                $helpSheet->setCellValue('A'.$r, $colDef['header']);
                $helpSheet->setCellValue('B'.$r, $colDef['status']);
                $helpSheet->setCellValue('C'.$r, $colDef['format']);
                $helpSheet->setCellValue('D'.$r, $colDef['guide']);

                $helpSheet->getStyle('B'.$r)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $r++;
            }
            $helpLastGuideRow = $r - 1;
            $helpSheet->getStyle('A1:D'.$helpLastGuideRow)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFD9D9D9');

            // Reference Tables in Sheet 2
            $refStartRow = $helpLastGuideRow + 3;

            // Division reference table
            $helpSheet->setCellValue('A'.$refStartRow, '=== DAFTAR DIVISI TERDAFTAR (REFERENSI) ===');
            $helpSheet->getStyle('A'.$refStartRow)->getFont()->setBold(true)->getColor()->setARGB('FF1F4E78');
            $refDivHeader = $refStartRow + 1;
            $helpSheet->setCellValue('A'.$refDivHeader, 'Kode Divisi');
            $helpSheet->setCellValue('B'.$refDivHeader, 'Nama Divisi');
            $helpSheet->getStyle('A'.$refDivHeader.':B'.$refDivHeader)->getFont()->setBold(true);
            $helpSheet->getStyle('A'.$refDivHeader.':B'.$refDivHeader)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFE2EFDA');

            $dRow = $refDivHeader + 1;
            foreach ($divisions as $division) {
                $helpSheet->setCellValue('A'.$dRow, $division->code ?: '-');
                $helpSheet->setCellValue('B'.$dRow, $division->name);
                $dRow++;
            }
            if ($divisions->isEmpty()) {
                $helpSheet->setCellValue('A'.$dRow, '-');
                $helpSheet->setCellValue('B'.$dRow, '(Belum ada divisi terdaftar)');
                $dRow++;
            }
            $helpSheet->getStyle('A'.$refDivHeader.':B'.($dRow - 1))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFD9D9D9');

            // Position reference table
            $refPosStart = $dRow + 2;
            $helpSheet->setCellValue('A'.$refPosStart, '=== DAFTAR JABATAN TERDAFTAR (REFERENSI) ===');
            $helpSheet->getStyle('A'.$refPosStart)->getFont()->setBold(true)->getColor()->setARGB('FF1F4E78');
            $refPosHeader = $refPosStart + 1;
            $helpSheet->setCellValue('A'.$refPosHeader, 'Kode Jabatan');
            $helpSheet->setCellValue('B'.$refPosHeader, 'Nama Jabatan');
            $helpSheet->setCellValue('C'.$refPosHeader, 'Divisi Terkait');
            $helpSheet->getStyle('A'.$refPosHeader.':C'.$refPosHeader)->getFont()->setBold(true);
            $helpSheet->getStyle('A'.$refPosHeader.':C'.$refPosHeader)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFE2EFDA');

            $pRow = $refPosHeader + 1;
            foreach ($positions as $position) {
                $divName = $divisions->firstWhere('id', $position->division_id)?->name ?? '-';
                $helpSheet->setCellValue('A'.$pRow, $position->code ?: '-');
                $helpSheet->setCellValue('B'.$pRow, $position->name);
                $helpSheet->setCellValue('C'.$pRow, $divName);
                $pRow++;
            }
            if ($positions->isEmpty()) {
                $helpSheet->setCellValue('A'.$pRow, '-');
                $helpSheet->setCellValue('B'.$pRow, '(Belum ada jabatan terdaftar)');
                $helpSheet->setCellValue('C'.$pRow, '-');
                $pRow++;
            }
            $helpSheet->getStyle('A'.$refPosHeader.':C'.($pRow - 1))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFD9D9D9');

            // Sub Company reference table
            if ($subCompanies->isNotEmpty()) {
                $refSubStart = $pRow + 2;
                $helpSheet->setCellValue('A'.$refSubStart, '=== DAFTAR SUB COMPANY TERDAFTAR (REFERENSI) ===');
                $helpSheet->getStyle('A'.$refSubStart)->getFont()->setBold(true)->getColor()->setARGB('FF1F4E78');
                $refSubHeader = $refSubStart + 1;
                $helpSheet->setCellValue('A'.$refSubHeader, 'Kode Sub Company');
                $helpSheet->setCellValue('B'.$refSubHeader, 'Nama Sub Company');
                $helpSheet->getStyle('A'.$refSubHeader.':B'.$refSubHeader)->getFont()->setBold(true);
                $helpSheet->getStyle('A'.$refSubHeader.':B'.$refSubHeader)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFE2EFDA');

                $sRow = $refSubHeader + 1;
                foreach ($subCompanies as $subCompany) {
                    $helpSheet->setCellValue('A'.$sRow, $subCompany->code ?: '-');
                    $helpSheet->setCellValue('B'.$sRow, $subCompany->name);
                    $sRow++;
                }
                $helpSheet->getStyle('A'.$refSubHeader.':B'.($sRow - 1))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFD9D9D9');
            }

            $helpSheet->getColumnDimension('A')->setAutoSize(true);
            $helpSheet->getColumnDimension('B')->setAutoSize(true);
            $helpSheet->getColumnDimension('C')->setAutoSize(true);
            $helpSheet->getColumnDimension('D')->setAutoSize(true);

            $spreadsheet->setActiveSheetIndex(0);

            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Import employees from CSV template.
     */
    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'import_file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:4096'],
        ]);

        /** @var UploadedFile $file */
        $file = $request->file('import_file');
        $ownerId = $request->user()->accountOwnerId();
        $rows = $this->parseImportRows($file);

        if ($rows === []) {
            throw ValidationException::withMessages([
                'import_file' => 'File import kosong atau tidak memiliki data karyawan.',
            ]);
        }

        $divisions = Division::query()->where('user_id', $ownerId)->get();
        $divisionByCode = $divisions->keyBy(fn (Division $division) => strtoupper(trim((string) $division->code)));
        $divisionByName = $divisions->keyBy(fn (Division $division) => strtoupper(trim((string) $division->name)));

        $positions = Position::query()->where('user_id', $ownerId)->get();
        $positionByCode = $positions->keyBy(fn (Position $position) => strtoupper(trim((string) $position->code)));
        $positionByName = $positions->keyBy(fn (Position $position) => strtoupper(trim((string) $position->name)));

        $subCompanies = SubCompany::query()->where('user_id', $ownerId)->get();
        $subCompanyByCode = $subCompanies->keyBy(fn (SubCompany $subCompany) => strtoupper(trim((string) $subCompany->code)));
        $subCompanyByName = $subCompanies->keyBy(fn (SubCompany $subCompany) => strtoupper(trim((string) $subCompany->name)));

        $createdDivisions = 0;
        $createdPositions = 0;
        $skippedSubCompanies = 0;

        DB::transaction(function () use ($rows, $ownerId, $divisionByCode, $divisionByName, $positions, $positionByCode, $positionByName, $subCompanyByCode, $subCompanyByName, &$createdDivisions, &$createdPositions, &$skippedSubCompanies): void {
            foreach ($rows as $rowNumber => $row) {
                $rawDivision = trim((string) ($row['division_code'] ?? ''));
                $rawSubCompany = trim((string) ($row['sub_company_code'] ?? ''));
                $rawPosition = trim((string) ($row['position_code'] ?? ''));
                $managerCode = strtoupper(trim((string) ($row['manager_employee_code'] ?? '')));

                $division = null;
                if ($rawDivision !== '') {
                    $division = $divisionByCode->get(strtoupper($rawDivision)) ?? $divisionByName->get(strtoupper($rawDivision));
                }
                if ($division === null) {
                    $divLabel = $rawDivision !== '' ? $rawDivision : '-';
                    $divCode = strtoupper($rawDivision !== '' ? substr($rawDivision, 0, 30) : '-');
                    $division = Division::query()->firstOrCreate(
                        ['user_id' => $ownerId, 'code' => $divCode],
                        ['name' => $divLabel, 'is_active' => true],
                    );
                    if ($division->wasRecentlyCreated) {
                        $createdDivisions++;
                    }
                    $divisionByCode->put(strtoupper($division->code), $division);
                    $divisionByName->put(strtoupper($division->name), $division);
                }

                $subCompany = null;
                if ($rawSubCompany !== '') {
                    $subCompany = $subCompanyByCode->get(strtoupper($rawSubCompany)) ?? $subCompanyByName->get(strtoupper($rawSubCompany));
                    if ($subCompany === null) {
                        $skippedSubCompanies++;
                    }
                }

                $position = null;
                if ($rawPosition !== '') {
                    $position = $positionByCode->get(strtoupper($rawPosition));
                    if ($position === null && $division !== null) {
                        $position = $positions->first(function (Position $p) use ($rawPosition, $division) {
                            return (int) $p->division_id === (int) $division->id && strcasecmp(trim((string) $p->name), $rawPosition) === 0;
                        });
                    }
                    if ($position === null) {
                        $position = $positionByName->get(strtoupper($rawPosition));
                    }
                }
                if ($position === null) {
                    $posLabel = $rawPosition !== '' ? $rawPosition : '-';
                    $posCode = strtoupper($rawPosition !== '' ? substr($rawPosition, 0, 30) : '-');
                    $position = Position::query()->firstOrCreate(
                        ['user_id' => $ownerId, 'code' => $posCode],
                        [
                            'division_id' => $division->id,
                            'name' => $posLabel,
                            'level' => '4',
                            'is_active' => true,
                        ],
                    );
                    if ($position->wasRecentlyCreated) {
                        $createdPositions++;
                    }
                    $positions->push($position);
                    $positionByCode->put(strtoupper($position->code), $position);
                    $positionByName->put(strtoupper($position->name), $position);
                }

                $managerId = null;
                if ($managerCode !== '' && $managerCode !== '-') {
                    $managerId = Employee::withoutGlobalScope('sub_user_sub_company_records')
                        ->where('user_id', $ownerId)
                        ->where('employee_code', $managerCode)
                        ->value('id');
                }

                $employeeCode = $this->nullableString($row['employee_code'] ?? null);
                $fullName = Employee::formatCapitalizedWords($this->nullableString($row['full_name'] ?? null)) ?? '';
                $rawSalary = $this->normalizeImportedAmount($row['base_salary'] ?? null);
                $baseSalary = $rawSalary !== null ? (float) $rawSalary : 0.0;
                $hireDate = $this->normalizeImportedDate($row['hire_date'] ?? null) ?? now()->toDateString();

                $payload = [
                    'user_id' => $ownerId,
                    'full_name' => $fullName,
                    'employee_code' => $employeeCode,
                    'first_name' => $fullName,
                    'last_name' => null,
                    'email' => $this->nullableString($row['email'] ?? null),
                    'phone' => $this->cleanPhone($row['phone'] ?? null),
                    'gender' => $this->normalizeImportedGender($row['gender'] ?? null),
                    'birth_place' => Employee::formatCapitalizedWords($this->nullableString($row['birth_place'] ?? null)),
                    'timezone' => $this->normalizeImportedTimezone($row['timezone'] ?? null),
                    'birth_date' => $this->normalizeImportedDate($row['birth_date'] ?? null),
                    'blood_type' => $this->nullableString($row['blood_type'] ?? null),
                    'religion' => $this->nullableString($row['religion'] ?? null),
                    'last_education' => $this->nullableString($row['last_education'] ?? null),
                    'marital_status' => $this->normalizeImportedMaritalStatus($row['marital_status'] ?? null),
                    'children_count' => $this->nullableInteger($row['children_count'] ?? null) ?? 0,
                    'hire_date' => $hireDate,
                    'employment_status' => $this->normalizeImportedEmploymentStatus($row['employment_status'] ?? null),
                    'employment_type' => $subCompany
                        ? 'OS'
                        : $this->normalizeEmploymentType($row['employment_type'] ?? null),
                    'contract_duration_months' => $this->nullableInteger($row['contract_duration_months'] ?? null),
                    'contract_end_date' => $this->normalizeImportedDate($row['contract_end_date'] ?? null),
                    'probation_duration_months' => $this->nullableInteger($row['probation_duration_months'] ?? null),
                    'probation_end_date' => $this->normalizeImportedDate($row['probation_end_date'] ?? null),
                    'pkwtt_activated_at' => $this->normalizeImportedDate($row['pkwtt_activated_at'] ?? null),
                    'is_wfa' => $this->normalizeImportedBoolean($row['is_wfa'] ?? null, false),
                    'is_whitelisted' => $this->normalizeImportedBoolean($row['is_whitelisted'] ?? null, false),
                    'pph21_method' => $this->normalizeImportedPph21Method($row['pph21_method'] ?? null),
                    'pph21_enabled' => $this->normalizeImportedPph21Method($row['pph21_method'] ?? null) !== 'none',
                    'pph21_rate' => $this->normalizeImportedPph21Method($row['pph21_method'] ?? null) === 'none'
                        ? 0
                        : (int) ($this->normalizeImportedAmount($row['pph21_rate'] ?? null) ?? 0),
                    'ptkp_category' => $this->cleanPtkp($row['ptkp_category'] ?? null),
                    'division_id' => $division?->id,
                    'sub_company_id' => $subCompany?->id,
                    'position_id' => $position?->id,
                    'manager_id' => $managerId,
                    'base_salary' => $baseSalary,
                    'address' => $this->nullableString($row['address'] ?? null),
                    'domicile_address' => $this->nullableString($row['domicile_address'] ?? null),
                    'family_card_number' => $this->cleanIdentificationNumber($row['family_card_number'] ?? null),
                    'ktp_number' => $this->cleanIdentificationNumber($row['ktp_number'] ?? null),
                    'npwp_number' => $this->cleanIdentificationNumber($row['npwp_number'] ?? null),
                    'bpjs_kesehatan_number' => $this->cleanIdentificationNumber($row['bpjs_kesehatan_number'] ?? null),
                    'bpjs_ketenagakerjaan_number' => $this->cleanIdentificationNumber($row['bpjs_ketenagakerjaan_number'] ?? null),
                    'sim_a_number' => $this->cleanIdentificationNumber($row['sim_a_number'] ?? null),
                    'sim_b_number' => $this->cleanIdentificationNumber($row['sim_b_number'] ?? null),
                    'sim_c_number' => $this->cleanIdentificationNumber($row['sim_c_number'] ?? null),
                    'biological_mother_name' => $this->nullableString($row['biological_mother_name'] ?? null),
                    'emergency_contact_name' => $this->nullableString($row['emergency_contact_name'] ?? null),
                    'emergency_contact_phone' => $this->cleanPhone($row['emergency_contact_phone'] ?? null),
                    'emergency_contact_relationship' => $this->nullableString($row['emergency_contact_relationship'] ?? null),
                    'notes' => $this->nullableString($row['notes'] ?? null),
                    'is_active' => $this->normalizeImportedBoolean($row['is_active'] ?? null, true),
                ];

                $existingEmployee = null;
                if ($employeeCode !== null && $employeeCode !== '') {
                    $existingEmployee = Employee::withoutGlobalScope('sub_user_sub_company_records')
                        ->where('user_id', $ownerId)
                        ->where('employee_code', $employeeCode)
                        ->first();
                }

                $validator = Validator::make($payload, [
                    'full_name' => ['required', 'string', 'max:150'],
                    'employee_code' => [
                        'nullable',
                        'string',
                        'max:30',
                        Rule::unique('employees', 'employee_code')->where('user_id', $ownerId)->ignore($existingEmployee?->id),
                    ],
                    'first_name' => ['nullable', 'string', 'max:100'],
                    'last_name' => ['nullable', 'string', 'max:100'],
                    'email' => [
                        'nullable',
                        'email',
                        'max:150',
                    ],
                    'phone' => ['nullable', 'string', 'max:30'],
                    'gender' => ['nullable', Rule::in(['male', 'female', 'other'])],
                    'birth_place' => ['nullable', 'string', 'max:150'],
                    'timezone' => ['nullable', Rule::in(array_keys(Employee::TIMEZONES))],
                    'birth_date' => ['nullable', 'date'],
                    'blood_type' => ['nullable', 'string', 'max:10'],
                    'religion' => ['nullable', 'string', 'max:50'],
                    'last_education' => ['nullable', 'string', 'max:100'],
                    'marital_status' => ['nullable', Rule::in(['single', 'married', 'divorced', 'widowed'])],
                    'children_count' => ['nullable', 'integer', 'min:0'],
                    'hire_date' => ['required', 'date'],
                    'employment_status' => ['required', Rule::in(['active', 'probation', 'on_leave', 'resigned'])],
                    'employment_type' => ['required', Rule::in(Employee::EMPLOYMENT_TYPES)],
                    'contract_duration_months' => ['nullable', 'integer', 'min:0'],
                    'contract_end_date' => ['nullable', 'date'],
                    'probation_duration_months' => ['nullable', 'integer', 'min:0'],
                    'probation_end_date' => ['nullable', 'date'],
                    'pkwtt_activated_at' => ['nullable', 'date'],
                    'is_wfa' => ['boolean'],
                    'is_whitelisted' => ['boolean'],
                    'pph21_method' => ['required', Rule::in(['ter_bulanan', 'ter_bulanan_net', 'ter_bulanan_gross_up', 'ter_harian', 'gross', 'net', 'gross_up', 'none'])],
                    'pph21_rate' => ['required', 'integer', 'min:0'],
                    'ptkp_category' => ['nullable', Rule::in(['TK/0', 'TK/1', 'TK/2', 'TK/3', 'K/0', 'K/1', 'K/2', 'K/3'])],
                    'division_id' => ['required', 'integer', Rule::exists('divisions', 'id')->where('user_id', $ownerId)],
                    'sub_company_id' => ['nullable', 'integer', Rule::exists('sub_companies', 'id')->where('user_id', $ownerId)],
                    'position_id' => [
                        'required',
                        'integer',
                        Rule::exists('positions', 'id')->where('user_id', $ownerId),
                        function (string $attribute, mixed $value, \Closure $fail) use ($ownerId, $existingEmployee): void {
                            $positionLevel = Position::query()->whereKey($value)->value('level');

                            if (! in_array((string) $positionLevel, ['0', '1', '2'], true)) {
                                return;
                            }

                            $isOccupied = Employee::withoutGlobalScope('sub_user_sub_company_records')
                                ->where('user_id', $ownerId)
                                ->where('position_id', $value)
                                ->when($existingEmployee, fn ($q) => $q->where('id', '!=', $existingEmployee->id))
                                ->exists();

                            if ($isOccupied) {
                                $fail('Jabatan level 0-2 hanya boleh diisi oleh satu orang.');
                            }
                        },
                    ],
                    'manager_id' => ['nullable', 'integer', Rule::exists('employees', 'id')->where('user_id', $ownerId)],
                    'base_salary' => ['nullable', 'numeric', 'min:0'],
                    'address' => ['nullable', 'string', 'max:500'],
                    'domicile_address' => ['nullable', 'string', 'max:500'],
                    'family_card_number' => ['nullable', 'string', 'max:32'],
                    'ktp_number' => ['nullable', 'string', 'max:32'],
                    'npwp_number' => ['nullable', 'string', 'max:32'],
                    'bpjs_kesehatan_number' => ['nullable', 'string', 'max:32'],
                    'bpjs_ketenagakerjaan_number' => ['nullable', 'string', 'max:32'],
                    'sim_a_number' => ['nullable', 'string', 'max:32'],
                    'sim_b_number' => ['nullable', 'string', 'max:32'],
                    'sim_c_number' => ['nullable', 'string', 'max:32'],
                    'biological_mother_name' => ['nullable', 'string', 'max:100'],
                    'emergency_contact_name' => ['nullable', 'string', 'max:100'],
                    'emergency_contact_phone' => ['nullable', 'string', 'max:30'],
                    'emergency_contact_relationship' => ['nullable', 'string', 'max:100'],
                    'notes' => ['nullable', 'string', 'max:1000'],
                    'is_active' => ['required', 'boolean'],
                ]);

                if ($managerCode !== '' && $managerCode !== '-' && $managerId === null) {
                    $validator->after(function ($validator) use ($managerCode): void {
                        $validator->errors()->add('manager_id', 'Kode manager '.$managerCode.' tidak ditemukan.');
                    });
                }

                if ($validator->fails()) {
                    throw ValidationException::withMessages([
                        'import_file' => [
                            'Baris '.$rowNumber.': '.implode(' ', $validator->errors()->all()),
                        ],
                    ]);
                }

                $this->ensurePositionMatchesDivision($payload['position_id'], $payload['division_id']);

                $finalEmployeeCode = $payload['employee_code'];
                if ($finalEmployeeCode === null || $finalEmployeeCode === '') {
                    $divisionModel = Division::query()->lockForUpdate()->findOrFail($payload['division_id']);
                    $positionModel = Position::query()->lockForUpdate()->findOrFail($payload['position_id']);
                    $finalEmployeeCode = $this->generateEmployeeCode(
                        $divisionModel,
                        $positionModel,
                        (string) $payload['hire_date'],
                    );
                }

                if ($existingEmployee) {
                    $existingEmployee->update([
                        ...$payload,
                        'employee_code' => $finalEmployeeCode,
                    ]);
                    $employee = $existingEmployee;
                } else {
                    $employee = Employee::create([
                        ...$payload,
                        'employee_code' => $finalEmployeeCode,
                    ]);
                }

                $bankName = $this->nullableString($row['bank_name'] ?? null);
                $accountNumber = $this->cleanIdentificationNumber($row['account_number'] ?? null);
                $accountHolderName = $this->nullableString($row['account_holder_name'] ?? null) ?? $employee->full_name;

                if ($bankName === null && $accountNumber !== null) {
                    if (preg_match('/^(BCA|MANDIRI|BRI|BNI|BSI|CIMB|PERMATA|DANAMON|PANIN|OCBC|BTN|BTPN|JAGO|SEABANK|MAYBANK|MEGA|BJB)[\s:-]+(\d+)$/i', $accountNumber, $matches)) {
                        $bankName = strtoupper($matches[1]);
                        $accountNumber = $matches[2];
                    } elseif (preg_match('/^(\d+)[\s:-]+(BCA|MANDIRI|BRI|BNI|BSI|CIMB|PERMATA|DANAMON|PANIN|OCBC|BTN|BTPN|JAGO|SEABANK|MAYBANK|MEGA|BJB)$/i', $accountNumber, $matches)) {
                        $bankName = strtoupper($matches[2]);
                        $accountNumber = $matches[1];
                    }
                }

                if ($accountNumber !== null && $accountNumber !== '') {
                    EmployeeBankAccount::updateOrCreate(
                        [
                            'employee_id' => $employee->id,
                            'is_primary' => true,
                        ],
                        [
                            'user_id' => $ownerId,
                            'bank_name' => $bankName ?? 'Bank Transfer',
                            'account_number' => $accountNumber,
                            'account_holder_name' => $accountHolderName,
                        ]
                    );
                }

                $allowanceAmount = $this->normalizeImportedAmount($row['fixed_allowance'] ?? null);
                if ($allowanceAmount !== null && (float) $allowanceAmount > 0) {
                    $this->syncFixedAllowances($employee, [
                        [
                            'name' => 'Tunjangan Operasional',
                            'amount' => $allowanceAmount,
                        ],
                    ]);
                }
            }
        });

        return back()->with('success', count($rows).' data karyawan berhasil diimpor.');
    }

    /**
     * Generate employee contract draft document.
     */
    public function contract(Employee $employee): HttpResponse
    {
        $employee->loadMissing(['division:id,name', 'position:id,name']);

        $companySetting = CompanySetting::query()->firstOrCreate(
            ['user_id' => request()->user()->accountOwnerId()],
            [
                'name' => 'Perusahaan',
                'details' => null,
                'employee_code_prefix' => 'EMP',
                'employee_code_digits' => 4,
                'employee_code_next_number' => 1,
            ],
        );

        $hireDate = $employee->hire_date instanceof CarbonImmutable
            ? $employee->hire_date
            : CarbonImmutable::parse($employee->hire_date);

        $documentTitle = 'Kontrak_'.$employee->employee_code.'.pdf';
        $contractNumber = sprintf(
            'SPK/%s/%s',
            $employee->employee_code,
            $hireDate->format('m/y'),
        );

        return Pdf::loadView('hris.contracts.employee-contract', [
            'documentTitle' => $documentTitle,
            'companyName' => $companySetting->name,
            'companyDetails' => $companySetting->details ?: '-',
            'employee' => $employee,
            'contractNumber' => $contractNumber,
            'contractDateText' => $hireDate->locale('id')->translatedFormat('d F Y'),
            'hireDateText' => $hireDate->locale('id')->translatedFormat('d F Y'),
            'employmentTypeLabel' => match ($employee->employment_type) {
                'DW' => 'Daily Worker',
                'FL' => 'Freelance',
                'PKWT' => 'PKWT',
                'OS' => 'Outsourcing',
                default => 'PKWTT',
            },
            'baseSalaryText' => $employee->base_salary !== null
                ? 'Rp '.number_format((float) $employee->base_salary, 0, ',', '.')
                : '-',
        ])
            ->setPaper('a4')
            ->download($documentTitle);
    }

    /**
     * Store a newly created employee in storage.
     */
    public function store(StoreEmployeeRequest $request): RedirectResponse
    {
        $validated = $this->prepareEmploymentLifecycle($request->validated());
        $validated = $this->normalizePenaltyOverrides($request, $validated);
        $validated = $this->normalizeOvertimeOverride($request, $validated);
        $pph21Enabled = $request->has('pph21_enabled')
            ? $request->boolean('pph21_enabled')
            : (($validated['pph21_method'] ?? null) !== 'none');

        if (! $pph21Enabled || ($validated['pph21_method'] ?? null) === 'none') {
            $validated['pph21_enabled'] = false;
            $validated['pph21_method'] = 'none';
            $validated['pph21_rate'] = 0;
            $validated['ptkp_category'] = null;
        } else {
            $validated['pph21_enabled'] = true;
            if (in_array($validated['pph21_method'] ?? null, ['ter_bulanan', 'ter_bulanan_net', 'ter_bulanan_gross_up'], true)) {
                $validated['pph21_rate'] = (int) ($validated['pph21_rate'] ?? 0);
                $validated['ptkp_category'] = $validated['ptkp_category'] ?? 'TK/0';
            }
        }

        $fixedAllowances = $validated['fixed_allowances'] ?? [];
        $bankName = $this->nullableString($validated['bank_name'] ?? null);
        $accountNumber = $this->cleanIdentificationNumber($validated['account_number'] ?? null);
        $accountHolderName = $this->nullableString($validated['account_holder_name'] ?? null);
        unset($validated['fixed_allowances'], $validated['bank_name'], $validated['account_number'], $validated['account_holder_name']);

        $this->ensurePositionMatchesDivision($validated['position_id'] ?? null, $validated['division_id'] ?? null);

        try {
            $employee = DB::transaction(function () use ($request, $validated, $fixedAllowances, $bankName, $accountNumber, $accountHolderName): Employee {
                $division = Division::query()
                    ->lockForUpdate()
                    ->findOrFail($validated['division_id']);

                $position = Position::query()
                    ->lockForUpdate()
                    ->findOrFail($validated['position_id']);

                $employeeCode = trim((string) ($validated['employee_code'] ?? ''));

                if ($employeeCode === '') {
                    $employeeCode = $this->generateEmployeeCode(
                        $division,
                        $position,
                        (string) $validated['hire_date'],
                    );
                }

                $employee = Employee::create([
                    ...$validated,
                    'employee_code' => $employeeCode,
                    'is_whitelisted' => $request->boolean('is_whitelisted', false),
                    'is_active' => $request->boolean('is_active', true),
                ]);

                $this->syncFixedAllowances($employee, $fixedAllowances);

                if ($accountNumber !== null && $accountNumber !== '') {
                    EmployeeBankAccount::create([
                        'user_id' => $employee->user_id,
                        'employee_id' => $employee->id,
                        'bank_name' => $bankName ?? 'Bank Transfer',
                        'account_number' => $accountNumber,
                        'account_holder_name' => $accountHolderName ?? $employee->full_name,
                        'is_primary' => true,
                    ]);
                }

                return $employee;
            });

        } catch (Throwable $exception) {
            return back()
                ->withInput()
                ->withErrors([
                    'form' => $this->resolveEmployeeSaveErrorMessage($exception),
                ]);
        }

        return back();
    }

    /**
     * Update the specified employee in storage.
     */
    public function update(
        UpdateEmployeeRequest $request,
        Employee $employee,
        EmployeeEmploymentHistoryService $historyService,
    ): RedirectResponse {
        $validated = $request->validated();
        $effectiveDate = (string) ($validated['change_effective_date'] ?? now()->toDateString());
        $changeNotes = $validated['change_notes'] ?? null;
        $shouldSyncFixedAllowances = array_key_exists('fixed_allowances', $validated);
        $fixedAllowances = $validated['fixed_allowances'] ?? [];
        $hasBankInput = array_key_exists('account_number', $validated) || array_key_exists('bank_name', $validated) || array_key_exists('account_holder_name', $validated);
        $bankName = array_key_exists('bank_name', $validated) ? $this->nullableString($validated['bank_name']) : null;
        $accountNumber = array_key_exists('account_number', $validated) ? $this->cleanIdentificationNumber($validated['account_number']) : null;
        $accountHolderName = array_key_exists('account_holder_name', $validated) ? $this->nullableString($validated['account_holder_name']) : null;
        unset($validated['change_effective_date'], $validated['change_notes'], $validated['fixed_allowances'], $validated['bank_name'], $validated['account_number'], $validated['account_holder_name']);
        $validated = $this->prepareEmploymentLifecycle($validated, $employee);
        $validated = $this->normalizePenaltyOverrides($request, $validated, $employee);
        $validated = $this->normalizeOvertimeOverride($request, $validated, $employee);
        $pph21Enabled = $request->has('pph21_enabled')
            ? $request->boolean('pph21_enabled')
            : (($validated['pph21_method'] ?? null) !== 'none');

        if (! $pph21Enabled || ($validated['pph21_method'] ?? null) === 'none') {
            $validated['pph21_enabled'] = false;
            $validated['pph21_method'] = 'none';
            $validated['pph21_rate'] = 0;
            $validated['ptkp_category'] = null;
        } else {
            $validated['pph21_enabled'] = true;
            if (in_array($validated['pph21_method'] ?? null, ['ter_bulanan', 'ter_bulanan_net', 'ter_bulanan_gross_up'], true)) {
                $validated['pph21_rate'] = (int) ($validated['pph21_rate'] ?? 0);
                $validated['ptkp_category'] = $validated['ptkp_category'] ?? ($employee->ptkp_category ?: 'TK/0');
            }
        }

        $this->ensurePositionMatchesDivision($validated['position_id'] ?? null, $validated['division_id'] ?? null);

        try {
            $employee = DB::transaction(function () use ($employee, $request, $validated, $effectiveDate, $changeNotes, $historyService, $fixedAllowances, $shouldSyncFixedAllowances, $hasBankInput, $bankName, $accountNumber, $accountHolderName): Employee {
                $before = $employee->only([
                    'employment_status', 'division_id', 'position_id',
                    'contract_duration_months', 'contract_end_date',
                    'base_salary', 'daily_wage',
                ]);

                $wasOffboarded = $employee->offboarded_at !== null || $employee->employment_status === 'resigned';
                $isRejoining = $wasOffboarded && ($validated['employment_status'] ?? null) !== 'resigned';
                if (($validated['employment_status'] ?? null) === 'resigned' && $employee->employment_status !== 'resigned') {
                    app(\App\Services\ExitChecklistWorkflowService::class)->assertReady($employee);
                }

                if ($isRejoining) {
                    $validated['offboarded_at'] = null;
                    $validated['offboarding_reason'] = null;
                    $validated['offboarding_notes'] = null;
                }

                $employee->update([
                    ...$validated,
                    'is_whitelisted' => $request->has('is_whitelisted')
                        ? $request->boolean('is_whitelisted')
                        : (bool) $employee->is_whitelisted,
                    'is_active' => $request->boolean('is_active', true),
                ]);

                if ($isRejoining) {
                    $this->portalUserQuery($employee)->update([
                        'suspended_at' => null,
                        'suspension_reason' => null,
                        'suspended_by' => null,
                    ]);
                }

                if ($shouldSyncFixedAllowances) {
                    $this->syncFixedAllowances($employee, $fixedAllowances);
                }

                if ($hasBankInput && $accountNumber !== null && $accountNumber !== '') {
                    $primaryBank = $employee->bankAccounts()->where('is_primary', true)->first()
                        ?? $employee->bankAccounts()->first();

                    if ($primaryBank) {
                        $primaryBank->update([
                            'bank_name' => $bankName ?? ($primaryBank->bank_name ?: 'Bank Transfer'),
                            'account_number' => $accountNumber,
                            'account_holder_name' => $accountHolderName ?? $employee->full_name,
                            'is_primary' => true,
                        ]);
                    } else {
                        EmployeeBankAccount::create([
                            'user_id' => $employee->user_id,
                            'employee_id' => $employee->id,
                            'bank_name' => $bankName ?? 'Bank Transfer',
                            'account_number' => $accountNumber,
                            'account_holder_name' => $accountHolderName ?? $employee->full_name,
                            'is_primary' => true,
                        ]);
                    }
                }

                $historyService->recordChanges(
                    $employee->fresh(),
                    $before,
                    $effectiveDate,
                    $changeNotes ?? ($isRejoining ? 'Onboard kembali (Re-hire) setelah offboarding' : null),
                    $request->user(),
                );

                return $employee->fresh();
            });

        } catch (Throwable $exception) {
            return back()
                ->withInput()
                ->withErrors([
                    'form' => $this->resolveEmployeeSaveErrorMessage($exception),
                ]);
        }

        return back();
    }

    /**
     * @param  array<int, array{name: string, amount: int|float|string, calculation_type?: string|null}>  $allowances
     */
    private function syncFixedAllowances(Employee $employee, array $allowances): void
    {
        $employee->allowances()->delete();

        foreach ($allowances as $allowance) {
            $employee->allowances()->create([
                'user_id' => $employee->user_id,
                'name' => trim($allowance['name']),
                'amount' => $allowance['amount'],
                'calculation_type' => \App\Models\EmployeeAllowance::normalizeCalculationType(
                    isset($allowance['calculation_type']) ? (string) $allowance['calculation_type'] : null
                ),
                'is_active' => true,
                'effective_start_date' => $employee->hire_date?->toDateString(),
                'effective_end_date' => null,
                'notes' => 'Tunjangan tetap',
            ]);
        }
    }

    public function activatePkwtt(
        Request $request,
        Employee $employee,
        EmployeeEmploymentHistoryService $historyService,
    ): RedirectResponse {
        if ($employee->employment_type !== 'PKWTT' || $employee->employment_status !== 'probation') {
            return back()->with('error', 'Hanya karyawan PKWTT berstatus probation yang dapat diaktivasi.');
        }

        $validated = $request->validate([
            'effective_date' => [
                'required',
                'date',
                'before_or_equal:today',
                'after_or_equal:'.$employee->hire_date?->format('Y-m-d'),
            ],
            'add_leave_days' => ['nullable', 'numeric', 'min:0', 'max:365'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($employee, $validated, $request, $historyService): void {
            $oldStatus = $employee->employment_status;
            $employee->update([
                'employment_status' => 'active',
                'pkwtt_activated_at' => $validated['effective_date'],
            ]);

            $historyService->recordPkwttActivation(
                $employee->fresh(),
                $oldStatus,
                $validated['effective_date'],
                $validated['notes'] ?? null,
                $request->user(),
            );

            $bonusDays = array_key_exists('add_leave_days', $validated) && $validated['add_leave_days'] !== null
                ? (float) $validated['add_leave_days']
                : (float) (\App\Models\LeavePolicy::withoutGlobalScopes()
                    ->where('user_id', $employee->user_id)
                    ->where('leave_type', 'annual')
                    ->value('pkwtt_conversion_bonus_days') ?? 0);

            if ($bonusDays > 0) {
                app(\App\Services\LeaveBalanceService::class)->grantPkwttConversionBonus(
                    employee: $employee->fresh(),
                    days: $bonusDays,
                    leaveType: 'annual',
                    year: (int) Carbon::parse($validated['effective_date'])->year,
                    notes: $validated['notes'] ?? null,
                );
            }
        });

        return back()->with('success', 'Kontrak PKWTT berhasil diaktivasi.');
    }

    public function activatePortalUser(
        Request $request,
        Employee $employee,
        UserPortalAccountService $portalAccountService,
    ): RedirectResponse {
        return $this->invitePortalUser($request, $employee, $portalAccountService);
    }

    public function invitePortalUser(
        Request $request,
        Employee $employee,
        UserPortalAccountService $portalAccountService,
    ): RedirectResponse {
        if (! $employee->email) {
            return back()->with('error', 'Undangan gagal: email karyawan wajib diisi.');
        }

        try {
            $invitation = $portalAccountService->inviteFromEmployee($employee);

            if (! $invitation) {
                return back()->with('error', 'Undangan gagal: data kontak karyawan tidak valid.');
            }

            $portalUser = $invitation['user'];
            if (! CompanySetting::employeeActivationOtpEnabledFor($request->user())) {
                $portalUser->forceFill(['email_verified_at' => now()])->save();
            }

            $employee->loadMissing(['division:id,name', 'position:id,name']);
            $companyName = CompanySetting::query()
                ->where('user_id', $request->user()->accountOwnerId())
                ->value('name')
                ?: $request->user()->company_name
                ?: 'Perusahaan';
            $normalizedPhone = $employee->phone
                ? WhatsAppPhone::normalize($employee->phone)
                : '';

            SendEmployeeInvitationWebhook::dispatch([
                'employee_id' => $employee->employee_code,
                'company_name' => $companyName,
                'name' => $employee->full_name,
                'division' => $employee->division?->name ?? '',
                'position' => $employee->position?->name ?? '',
                'email' => $portalUser->email,
                'phone' => $normalizedPhone,
                'username' => $employee->employee_code,
                'temporary_password' => $invitation['password'],
                'login_url' => route('portal.login'),
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', 'Undangan gagal: tidak dapat menjadwalkan automation karyawan.');
        }

        return back()->with('success', 'Undangan login HSS (Humi Self-service) dijadwalkan melalui automation.');
    }

    public function resetPortalPassword(
        Employee $employee,
        UserPortalAccountService $portalAccountService,
    ): RedirectResponse {
        if (! $employee->is_active || $employee->employment_status === 'resigned' || ($employee->offboarded_at !== null && $employee->offboarded_at->lte(today()))) {
            return back()->with('error', 'Reset gagal: karyawan sudah tidak aktif.');
        }

        if (WhatsAppPhone::normalize((string) $employee->phone) === '') {
            return back()->with('error', 'Reset gagal: nomor WhatsApp karyawan belum diisi.');
        }

        try {
            $result = $portalAccountService->resetPasswordToDefaultWhatsApp($employee);
        } catch (QueryException $exception) {
            report($exception);

            return back()->with('error', 'Reset gagal: email atau nomor WhatsApp sudah digunakan oleh akun lain.');
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', 'Reset kata sandi gagal diproses. Silakan cek log error server.');
        }

        if (! $result) {
            return back()->with('error', 'Reset kata sandi gagal. Pastikan data karyawan valid dan aktif.');
        }

        return back()->with(
            'success',
            "Kata sandi {$employee->full_name} berhasil direset ke nomor WhatsApp default ({$result['default_password']}).",
        );
    }

    public function offboard(
        Request $request,
        Employee $employee,
    ): RedirectResponse {
        $validated = $request->validate([
            'offboarded_at' => ['required', 'date', 'after_or_equal:'.$employee->hire_date?->format('Y-m-d')],
            'offboarding_reason' => ['required', Rule::in([
                'resigned',
                'terminated',
                'contract_ended',
                'retired',
                'other',
            ])],
            'offboarding_notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'offboarded_at.after_or_equal' => 'Tanggal offboarding tidak boleh lebih awal dari tanggal masuk.',
            'offboarding_reason.required' => 'Alasan offboarding wajib dipilih.',
            'offboarding_reason.in' => 'Alasan offboarding tidak valid.',
        ]);

        if (! $employee->is_active && $employee->employment_status === 'resigned' && $employee->offboarded_at !== null && Carbon::parse($employee->offboarded_at)->lte(today())) {
            return back()->with('error', 'Karyawan ini sudah melalui proses offboarding.');
        }

        $result = $this->offboardingService->scheduleOrExecuteOffboard($employee, $validated, $request->user());

        return back()->with('success', $result['message']);
    }

    public function cancelOffboard(
        Request $request,
        Employee $employee,
    ): RedirectResponse {
        $this->offboardingService->cancelOffboard($employee, $request->user());

        return back()->with('success', 'Jadwal offboarding karyawan berhasil dibatalkan.');
    }

    /**
     * Hapus data biometrik verifikasi wajah karyawan dari sisi admin.
     */
    public function resetFace(Employee $employee): RedirectResponse
    {
        if ($employee->face_photo_url) {
            try {
                $path = parse_url($employee->face_photo_url, PHP_URL_PATH);
                if ($path) {
                    $relative = ltrim(preg_replace('#^/storage/#', '', $path), '/');
                    if (\App\Support\R2Storage::isConfigured()) {
                        \App\Support\R2Storage::disk()->delete($relative);
                    } else {
                        \Illuminate\Support\Facades\Storage::disk('public')->delete($relative);
                    }
                }
            } catch (\Throwable $e) {
                // Ignore storage cleanup error
            }
        }

        $employee->update([
            'face_embedding' => null,
            'face_photo_url' => null,
            'face_enrolled_at' => null,
        ]);

        return back()->with('success', 'Data verifikasi biometrik wajah karyawan berhasil dihapus.');
    }

    /**
     * Remove the specified employee from storage.
     */
    public function destroy(Employee $employee): RedirectResponse
    {
        $employee->delete();

        return back();
    }

    /**
     * Generate employee code based on position, division sequence, and hire date.
     */
    private function generateEmployeeCode(
        Division $division,
        Position $position,
        string $hireDate,
        ?int $ignoreEmployeeId = null,
    ): string {
        $hireDateValue = CarbonImmutable::parse($hireDate);
        $sequence = Employee::withoutGlobalScope('sub_user_sub_company_records')
            ->where('division_id', $division->id)
            ->when($ignoreEmployeeId !== null, fn ($query) => $query->whereKeyNot($ignoreEmployeeId))
            ->count() + 1;

        $candidate = strtoupper($position->code)
            .str_pad((string) $sequence, 3, '0', STR_PAD_LEFT)
            .$hireDateValue->format('my');

        $exists = Employee::withoutGlobalScope('sub_user_sub_company_records')
            ->when($ignoreEmployeeId !== null, fn ($query) => $query->whereKeyNot($ignoreEmployeeId))
            ->where('employee_code', $candidate)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'employee_code' => 'Kode karyawan otomatis bentrok. Silakan simpan ulang data karyawan.',
            ]);
        }

        return $candidate;
    }

    /**
     * Ensure selected position belongs to selected division.
     */
    private function ensurePositionMatchesDivision(null|int|string $positionId, null|int|string $divisionId): void
    {
        if ($positionId === null || $divisionId === null || $positionId === '' || $divisionId === '') {
            return;
        }

        $positionDivisionId = Position::query()->whereKey($positionId)->value('division_id');

        if ($positionDivisionId !== null && (int) $positionDivisionId !== (int) $divisionId) {
            throw ValidationException::withMessages([
                'position_id' => 'Jabatan harus berasal dari divisi yang sama.',
            ]);
        }
    }

    private function resolveEmployeeSaveErrorMessage(Throwable $exception): string
    {
        if ($exception instanceof QueryException) {
            $message = $exception->getMessage();

            if (str_contains($message, 'UNIQUE constraint failed')) {
                if (str_contains($message, 'employees.email')) {
                    return 'Gagal menyimpan: email karyawan sudah dipakai pada akun ini.';
                }

                if (str_contains($message, 'employees.employee_code')) {
                    return 'Gagal menyimpan: kode karyawan bentrok, silakan pilih kombinasi divisi/jabatan/tanggal masuk yang berbeda.';
                }

                if (str_contains($message, 'users.email')) {
                    return 'Gagal membuat akun HSS: email sudah digunakan akun lain.';
                }

                if (str_contains($message, 'users.phone')) {
                    return 'Gagal membuat akun HSS: nomor HP sudah digunakan akun lain.';
                }

                return 'Gagal menyimpan: ada data duplikat pada kolom yang harus unik.';
            }

            if (str_contains($message, 'FOREIGN KEY constraint failed')) {
                return 'Gagal menyimpan: data relasi (divisi, jabatan, atau atasan) tidak valid.';
            }

            return 'Gagal menyimpan ke database: '.$message;
        }

        return 'Gagal menyimpan data karyawan: '.$exception->getMessage();
    }

    private function portalUserQuery(Employee $employee)
    {
        if (! $employee->email && ! $employee->phone) {
            return User::query()->whereRaw('1 = 0');
        }

        return User::query()
            ->where('parent_user_id', $employee->user_id)
            ->where(function ($query) use ($employee): void {
                if ($employee->email) {
                    $query->where('email', $employee->email);
                }

                if ($employee->phone) {
                    $employee->email
                        ? $query->orWhere('phone', $employee->phone)
                        : $query->where('phone', $employee->phone);
                }
            });
    }

    private function offboardingReasonLabel(string $reason): string
    {
        return match ($reason) {
            'terminated' => 'Diberhentikan',
            'contract_ended' => 'Kontrak berakhir',
            'retired' => 'Pensiun',
            'other' => 'Lainnya',
            default => 'Mengundurkan diri',
        };
    }

    /**
     * @return array<int, array<string, string|null>>
     */
    private function parseImportRows(UploadedFile $file): array
    {
        $spreadsheet = \App\Support\SafeSpreadsheetLoader::load($file->getRealPath(), true);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, false, false, false);

        if ($rows === []) {
            throw ValidationException::withMessages([
                'import_file' => 'File import tidak dapat dibaca.',
            ]);
        }

        $headerRow = array_shift($rows);

        if (! is_array($headerRow)) {
            throw ValidationException::withMessages([
                'import_file' => 'Header file import tidak valid.',
            ]);
        }

        $headerAliases = [
            'kode pegawai' => 'employee_code',
            'kode_pegawai' => 'employee_code',
            'kode karyawan' => 'employee_code',
            'kode_karyawan' => 'employee_code',
            'kode' => 'employee_code',
            'id karyawan' => 'employee_code',
            'id_karyawan' => 'employee_code',
            'nama' => 'full_name',
            'nama lengkap' => 'full_name',
            'nama_lengkap' => 'full_name',
            'nama karyawan' => 'full_name',
            'nama_karyawan' => 'full_name',
            'email' => 'email',
            'telepon' => 'phone',
            'no telepon' => 'phone',
            'no. telepon' => 'phone',
            'no_telepon' => 'phone',
            'nomor telepon' => 'phone',
            'nomor_telepon' => 'phone',
            'no hp' => 'phone',
            'no. hp' => 'phone',
            'no_hp' => 'phone',
            'nomor hp' => 'phone',
            'nomor_hp' => 'phone',
            'hp' => 'phone',
            'no. telepon / whatsapp' => 'phone',
            'no telepon / whatsapp' => 'phone',
            'telepon / whatsapp' => 'phone',
            'no. hp / whatsapp' => 'phone',
            'no hp / whatsapp' => 'phone',
            'jenis kelamin' => 'gender',
            'jenis_kelamin' => 'gender',
            'gender' => 'gender',
            'jk' => 'gender',
            'tempat lahir' => 'birth_place',
            'tempat_lahir' => 'birth_place',
            'kota lahir' => 'birth_place',
            'tanggal lahir' => 'birth_date',
            'tanggal_lahir' => 'birth_date',
            'tgl lahir' => 'birth_date',
            'tgl_lahir' => 'birth_date',
            'golongan darah' => 'blood_type',
            'golongan_darah' => 'blood_type',
            'agama' => 'religion',
            'pendidikan terakhir' => 'last_education',
            'pendidikan_terakhir' => 'last_education',
            'pendidikan' => 'last_education',
            'status pernikahan' => 'marital_status',
            'status_pernikahan' => 'marital_status',
            'jumlah anak' => 'children_count',
            'jumlah_anak' => 'children_count',
            'alamat' => 'address',
            'alamat ktp' => 'address',
            'alamat_ktp' => 'address',
            'alamat domisili' => 'domicile_address',
            'alamat_domisili' => 'domicile_address',
            'kontak darurat' => 'emergency_contact_name',
            'kontak_darurat' => 'emergency_contact_name',
            'telepon darurat' => 'emergency_contact_phone',
            'telepon_darurat' => 'emergency_contact_phone',
            'hubungan kontak darurat' => 'emergency_contact_relationship',
            'hubungan_kontak_darurat' => 'emergency_contact_relationship',
            'no kk' => 'family_card_number',
            'no. kk' => 'family_card_number',
            'no_kk' => 'family_card_number',
            'nomor kk' => 'family_card_number',
            'no ktp' => 'ktp_number',
            'no. ktp' => 'ktp_number',
            'no_ktp' => 'ktp_number',
            'nomor ktp' => 'ktp_number',
            'ktp' => 'ktp_number',
            'nik' => 'ktp_number',
            'nik / no. ktp' => 'ktp_number',
            'nik / no ktp' => 'ktp_number',
            'nik/no. ktp' => 'ktp_number',
            'nik/no ktp' => 'ktp_number',
            'npwp' => 'npwp_number',
            'nomor npwp' => 'npwp_number',
            'no npwp' => 'npwp_number',
            'no. npwp' => 'npwp_number',
            'bpjs kesehatan' => 'bpjs_kesehatan_number',
            'bpjs_kesehatan' => 'bpjs_kesehatan_number',
            'bpjs ketenagakerjaan' => 'bpjs_ketenagakerjaan_number',
            'bpjs_ketenagakerjaan' => 'bpjs_ketenagakerjaan_number',
            'sim a' => 'sim_a_number',
            'sim_a' => 'sim_a_number',
            'sim b' => 'sim_b_number',
            'sim_b' => 'sim_b_number',
            'sim c' => 'sim_c_number',
            'sim_c' => 'sim_c_number',
            'nama ibu kandung' => 'biological_mother_name',
            'nama_ibu_kandung' => 'biological_mother_name',
            'ibu kandung' => 'biological_mother_name',
            'gaji pokok' => 'base_salary',
            'gaji_pokok' => 'base_salary',
            'gaji' => 'base_salary',
            'gapok' => 'base_salary',
            'metode pph21' => 'pph21_method',
            'metode pph 21' => 'pph21_method',
            'metode_pph21' => 'pph21_method',
            'tarif pph21' => 'pph21_rate',
            'tarif_pph21' => 'pph21_rate',
            'kategori ptkp' => 'ptkp_category',
            'kategori_ptkp' => 'ptkp_category',
            'ptkp' => 'ptkp_category',
            'bank utama' => 'bank_name',
            'bank_utama' => 'bank_name',
            'bank' => 'bank_name',
            'nama bank' => 'bank_name',
            'nama_bank' => 'bank_name',
            'bank name' => 'bank_name',
            'bank_name' => 'bank_name',
            'no rekening' => 'account_number',
            'no. rekening' => 'account_number',
            'no_rekening' => 'account_number',
            'nomor rekening' => 'account_number',
            'nomor_rekening' => 'account_number',
            'no rek' => 'account_number',
            'no. rek' => 'account_number',
            'no_rek' => 'account_number',
            'rekening' => 'account_number',
            'rekening bank' => 'account_number',
            'rekening_bank' => 'account_number',
            'no rekening bank' => 'account_number',
            'no. rekening bank' => 'account_number',
            'no_rekening_bank' => 'account_number',
            'nomor rekening bank' => 'account_number',
            'nomor_rekening_bank' => 'account_number',
            'bank account' => 'account_number',
            'bank_account' => 'account_number',
            'bank account number' => 'account_number',
            'bank_account_number' => 'account_number',
            'account number' => 'account_number',
            'account_number' => 'account_number',
            'acc number' => 'account_number',
            'acc no' => 'account_number',
            'nama pemilik rekening' => 'account_holder_name',
            'nama_pemilik_rekening' => 'account_holder_name',
            'pemilik rekening' => 'account_holder_name',
            'pemilik_rekening' => 'account_holder_name',
            'nama pemilik rekening bank' => 'account_holder_name',
            'nama rekening' => 'account_holder_name',
            'nama_rekening' => 'account_holder_name',
            'atas nama' => 'account_holder_name',
            'atas_nama' => 'account_holder_name',
            'nama pemilik' => 'account_holder_name',
            'nama_pemilik' => 'account_holder_name',
            'pemilik' => 'account_holder_name',
            'an' => 'account_holder_name',
            'a.n' => 'account_holder_name',
            'a.n.' => 'account_holder_name',
            'a/n' => 'account_holder_name',
            'account holder' => 'account_holder_name',
            'account_holder' => 'account_holder_name',
            'account holder name' => 'account_holder_name',
            'account_holder_name' => 'account_holder_name',
            'account name' => 'account_holder_name',
            'account_name' => 'account_holder_name',
            'tunjangan tetap' => 'fixed_allowance',
            'tunjangan_tetap' => 'fixed_allowance',
            'tunjangan' => 'fixed_allowance',
            'divisi' => 'division_code',
            'kode divisi' => 'division_code',
            'kode_divisi' => 'division_code',
            'departemen' => 'division_code',
            'sub company' => 'sub_company_code',
            'sub_company' => 'sub_company_code',
            'kode sub company' => 'sub_company_code',
            'kode_sub_company' => 'sub_company_code',
            'jabatan' => 'position_code',
            'kode jabatan' => 'position_code',
            'kode_jabatan' => 'position_code',
            'atasan' => 'manager_employee_code',
            'kode atasan' => 'manager_employee_code',
            'kode_atasan' => 'manager_employee_code',
            'manager' => 'manager_employee_code',
            'status karyawan' => 'employment_status',
            'status_karyawan' => 'employment_status',
            'status' => 'employment_status',
            'tipe karyawan' => 'employment_type',
            'tipe_karyawan' => 'employment_type',
            'tanggal masuk' => 'hire_date',
            'tanggal_masuk' => 'hire_date',
            'durasi kontrak (bulan)' => 'contract_duration_months',
            'durasi kontrak' => 'contract_duration_months',
            'durasi_kontrak' => 'contract_duration_months',
            'tanggal akhir kontrak' => 'contract_end_date',
            'tanggal_akhir_kontrak' => 'contract_end_date',
            'durasi probation (bulan)' => 'probation_duration_months',
            'durasi probation' => 'probation_duration_months',
            'durasi_probation' => 'probation_duration_months',
            'tanggal akhir probation' => 'probation_end_date',
            'tanggal_akhir_probation' => 'probation_end_date',
            'tanggal aktivasi pkwtt' => 'pkwtt_activated_at',
            'tanggal_aktivasi_pkwtt' => 'pkwtt_activated_at',
            'wfa' => 'is_wfa',
            'whitelist' => 'is_whitelisted',
            'whitelist karyawan' => 'is_whitelisted',
            'whitelist_karyawan' => 'is_whitelisted',
            'zona waktu' => 'timezone',
            'zona_waktu' => 'timezone',
            'aktif' => 'is_active',
            'catatan' => 'notes',
            'catatan pekerjaan' => 'notes',
        ];

        $header = array_map(function ($value, $index) use ($headerAliases) {
            $value = (string) $value;

            if ($index === 0) {
                $value = preg_replace('/^\xEF\xBB\xBF/', '', $value) ?? $value;
            }

            $rawKey = Str::of($value)->trim()->lower()->toString();

            return $headerAliases[$rawKey] ?? $rawKey;
        }, $headerRow, array_keys($headerRow));

        $lineNumber = 1;
        $parsedRows = [];

        foreach ($rows as $data) {
            $lineNumber++;

            if ($data === [null] || count(array_filter($data, fn ($value) => trim((string) $value) !== '')) === 0) {
                continue;
            }

            $rowAssociative = array_combine(
                $header,
                array_pad($data, count($header), null)
            ) ?: [];

            $name = trim((string) ($rowAssociative['full_name'] ?? ''));
            $code = trim((string) ($rowAssociative['employee_code'] ?? ''));
            if ($name === '' && $code === '') {
                continue;
            }

            // Skip example / sample row
            $isSample = strtoupper($code) === 'CONTOH'
                || str_starts_with(strtoupper($code), 'CONTOH')
                || strtoupper($name) === 'CONTOH'
                || str_contains(strtolower($name), 'contoh')
                || str_contains(strtolower($name), 'format pengisian');
            if ($isSample) {
                continue;
            }

            $parsedRows[$lineNumber] = $rowAssociative;
        }

        $spreadsheet->disconnectWorksheets();

        return $parsedRows;
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = trim((string) $value);

        return $normalized === '' ? null : $normalized;
    }

    private function nullableInteger(mixed $value): ?int
    {
        $normalized = $this->nullableString($value);

        if ($normalized === null) {
            return null;
        }

        return (int) $normalized;
    }

    private function normalizeImportedAmount(mixed $value): ?string
    {
        $normalized = $this->nullableString($value);

        if ($normalized === null) {
            return null;
        }

        $digits = preg_replace('/[^\d]/', '', $normalized);

        return $digits === '' ? null : $digits;
    }

    private function normalizeImportedBoolean(mixed $value, bool $default = true): bool
    {
        if ($value === null || $value === '' || $value === '-') {
            return $default;
        }

        $normalized = strtolower(trim((string) $value));

        return in_array($normalized, ['1', 'true', 'yes', 'ya', 'aktif'], true);
    }

    private function normalizeImportedDate(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $str = trim((string) $value);
        if ($str === '' || $str === '-' || $str === '0') {
            return null;
        }

        if (is_numeric($str) && (float) $str > 1000 && (float) $str < 100000) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $str)->format('Y-m-d');
            } catch (\Throwable) {
            }
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $str)) {
            return $str;
        }

        if (preg_match('/^(\d{1,2})[\/\.-](\d{1,2})[\/\.-](\d{4})$/', $str, $m)) {
            return sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);
        }

        try {
            return Carbon::parse($str)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    private function normalizeImportedGender(mixed $value): ?string
    {
        $val = strtolower(trim((string) $value));

        return match ($val) {
            'male', 'laki-laki', 'pria', 'l' => 'male',
            'female', 'perempuan', 'wanita', 'p' => 'female',
            'other', 'lainnya' => 'other',
            default => null,
        };
    }

    private function normalizeImportedMaritalStatus(mixed $value): ?string
    {
        $val = strtolower(trim((string) $value));

        return match ($val) {
            'single', 'belum menikah', 'lajang', 'belum kawin' => 'single',
            'married', 'menikah', 'kawin' => 'married',
            'divorced', 'cerai', 'cerai hidup' => 'divorced',
            'widowed', 'janda', 'duda', 'cerai mati' => 'widowed',
            default => null,
        };
    }

    private function normalizeImportedEmploymentStatus(mixed $value): string
    {
        $val = strtolower(trim((string) $value));

        return match ($val) {
            'active', 'aktif' => 'active',
            'probation', 'percobaan' => 'probation',
            'on_leave', 'cuti' => 'on_leave',
            'resigned', 'keluar', 'berhenti' => 'resigned',
            default => 'active',
        };
    }

    private function normalizeImportedTimezone(mixed $value): string
    {
        $val = strtolower(trim((string) $value));

        if (str_contains($val, 'makassar') || str_contains($val, 'wita')) {
            return 'Asia/Makassar';
        }

        if (str_contains($val, 'jayapura') || str_contains($val, 'wit')) {
            return 'Asia/Jayapura';
        }

        return 'Asia/Jakarta';
    }

    private function normalizeImportedPph21Method(mixed $value): string
    {
        $val = strtolower(trim((string) $value));

        return match ($val) {
            'none', 'nonaktif', 'tidak', 'disabled', '0', 'off', 'bebas', 'tanpa' => 'none',
            'ter_bulanan', 'ter bulanan', 'ter_a', 'ter_b', 'ter_c', 'ter' => 'ter_bulanan',
            'ter_bulanan_net', 'ter bulanan net', 'ter net' => 'ter_bulanan_net',
            'ter_bulanan_gross_up', 'ter bulanan gross up', 'ter gross up' => 'ter_bulanan_gross_up',
            'net', 'nett' => 'net',
            'gross_up', 'gross up' => 'gross_up',
            'ter_harian', 'harian' => 'ter_harian',
            default => 'gross',
        };
    }

    private function cleanIdentificationNumber(mixed $value): ?string
    {
        if (is_string($value) && preg_match('/^[+-]?\d+(?:\.\d+)?E[+-]?\d+$/i', trim($value))) {
            $value = sprintf('%.0f', (float) $value);
        } elseif (is_float($value)) {
            $value = sprintf('%.0f', $value);
        }

        $str = $this->nullableString($value);

        if ($str === null || $str === '-') {
            return null;
        }

        $cleaned = trim(rtrim($str, '.'));

        return $cleaned === '' ? null : $cleaned;
    }

    private function cleanPhone(mixed $value): ?string
    {
        $str = $this->nullableString($value);

        if ($str === null || $str === '-') {
            return null;
        }

        $digits = preg_replace('/[^\d+]/', '', $str);

        return $digits === '' ? null : $digits;
    }

    private function cleanPtkp(mixed $value): ?string
    {
        $val = strtoupper(trim((string) $value));

        if (in_array($val, ['TK/0', 'TK/1', 'TK/2', 'TK/3', 'K/0', 'K/1', 'K/2', 'K/3'], true)) {
            return $val;
        }

        return null;
    }

    private function normalizeEmploymentType(mixed $value): string
    {
        return match (strtolower($this->nullableString($value) ?? '')) {
            'permanent', 'tetap', 'pkwtt' => 'PKWTT',
            'contract', 'kontrak', 'pkwt' => 'PKWT',
            'internship', 'magang', 'freelance', 'fl' => 'FL',
            'daily worker', 'daily_worker', 'dw', 'harian' => 'DW',
            'outsourcing', 'os' => 'OS',
            default => 'PKWTT',
        };
    }

    /** @param array<string, mixed> $validated
     * @return array<string, mixed>
     */
    private function prepareEmploymentLifecycle(array $validated, ?Employee $employee = null): array
    {
        $type = $validated['employment_type'];
        $hireDate = CarbonImmutable::parse($validated['hire_date']);

        if ($type === 'PKWT') {
            $duration = isset($validated['contract_duration_months'])
                ? (int) $validated['contract_duration_months']
                : null;
            $validated['contract_duration_months'] = $duration;
            $validated['contract_end_date'] = $duration
                ? $hireDate->addMonthsNoOverflow($duration)->subDay()->toDateString()
                : ($validated['contract_end_date'] ?? null);
            $validated['probation_duration_months'] = null;
            $validated['probation_end_date'] = null;
            $validated['pkwtt_activated_at'] = null;

            return $validated;
        }

        if ($type === 'PKWTT') {
            $months = array_key_exists('probation_duration_months', $validated)
                ? (int) ($validated['probation_duration_months'] ?? 0)
                : (int) ($employee?->probation_duration_months ?? 0);
            $validated['contract_duration_months'] = null;
            $validated['contract_end_date'] = null;
            $validated['probation_duration_months'] = $months;
            $validated['probation_end_date'] = $months > 0
                ? $hireDate->addMonthsNoOverflow($months)->subDay()->toDateString()
                : null;

            if ($employee === null) {
                $validated['employment_status'] = $months > 0 ? 'probation' : 'active';
            }

            return $validated;
        }

        $validated['contract_duration_months'] = null;
        $validated['contract_end_date'] = null;
        $validated['probation_duration_months'] = null;
        $validated['probation_end_date'] = null;
        $validated['pkwtt_activated_at'] = null;

        return $validated;
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeEmployeePenaltyOverrides(Employee $employee): array
    {
        $payload = [];

        foreach (['late', 'early_leave'] as $prefix) {
            $payload["override_{$prefix}_penalty"] = (bool) ($employee->{"override_{$prefix}_penalty"} ?? false);
            $payload["{$prefix}_penalty_enabled"] = $employee->{"{$prefix}_penalty_enabled"} !== null
                ? (bool) $employee->{"{$prefix}_penalty_enabled"}
                : null;
            $payload["{$prefix}_tolerance_minutes"] = $employee->{"{$prefix}_tolerance_minutes"} !== null
                ? (int) $employee->{"{$prefix}_tolerance_minutes"}
                : null;
            $payload["{$prefix}_penalty_type"] = $employee->{"{$prefix}_penalty_type"};
            $payload["{$prefix}_penalty_tiers"] = $employee->{"{$prefix}_penalty_tiers"};
            $payload["{$prefix}_base_penalty_minutes"] = $employee->{"{$prefix}_base_penalty_minutes"} !== null
                ? (int) $employee->{"{$prefix}_base_penalty_minutes"}
                : null;
            $payload["{$prefix}_base_penalty_amount"] = $employee->{"{$prefix}_base_penalty_amount"} !== null
                ? (float) $employee->{"{$prefix}_base_penalty_amount"}
                : null;
            $payload["{$prefix}_incremental_penalty_amount"] = $employee->{"{$prefix}_incremental_penalty_amount"} !== null
                ? (float) $employee->{"{$prefix}_incremental_penalty_amount"}
                : null;
            $payload["{$prefix}_incremental_unit_minutes"] = $employee->{"{$prefix}_incremental_unit_minutes"} !== null
                ? (int) $employee->{"{$prefix}_incremental_unit_minutes"}
                : null;
        }

        return $payload;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function defaultPenaltySettings(?CompanySetting $setting): array
    {
        return [
            'late' => [
                'enabled' => (bool) ($setting?->late_penalty_enabled ?? false),
                'tolerance_minutes' => (int) ($setting?->late_tolerance_minutes ?? 15),
                'penalty_type' => $setting?->late_penalty_type ?? 'tiered',
                'penalty_tiers' => $setting?->late_penalty_tiers ?? [
                    ['from_minute' => 1, 'to_minute' => 15, 'penalty_amount' => 0, 'description' => 'Toleransi'],
                    ['from_minute' => 16, 'to_minute' => 30, 'penalty_amount' => 20000, 'description' => 'Terlambat 16-30 menit'],
                    ['from_minute' => 31, 'to_minute' => 60, 'penalty_amount' => 50000, 'description' => 'Terlambat 31-60 menit'],
                ],
                'base_penalty_minutes' => (int) ($setting?->late_base_penalty_minutes ?? 15),
                'base_penalty_amount' => (float) ($setting?->late_base_penalty_amount ?? 0),
                'incremental_penalty_amount' => (float) ($setting?->late_incremental_penalty_amount ?? 0),
                'incremental_unit_minutes' => (int) ($setting?->late_incremental_unit_minutes ?? 1),
            ],
            'early_leave' => [
                'enabled' => (bool) ($setting?->early_leave_penalty_enabled ?? false),
                'tolerance_minutes' => (int) ($setting?->early_leave_tolerance_minutes ?? 0),
                'penalty_type' => $setting?->early_leave_penalty_type ?? 'tiered',
                'penalty_tiers' => $setting?->early_leave_penalty_tiers ?? [
                    ['from_minute' => 1, 'to_minute' => 30, 'penalty_amount' => 15000, 'description' => 'Pulang awal 1-30 menit'],
                    ['from_minute' => 31, 'to_minute' => 60, 'penalty_amount' => 30000, 'description' => 'Pulang awal 31-60 menit'],
                    ['from_minute' => 61, 'to_minute' => 120, 'penalty_amount' => 50000, 'description' => 'Pulang awal 61-120 menit'],
                ],
                'base_penalty_minutes' => (int) ($setting?->early_leave_base_penalty_minutes ?? 30),
                'base_penalty_amount' => (float) ($setting?->early_leave_base_penalty_amount ?? 25000),
                'incremental_penalty_amount' => (float) ($setting?->early_leave_incremental_penalty_amount ?? 15000),
                'incremental_unit_minutes' => (int) ($setting?->early_leave_incremental_unit_minutes ?? 30),
            ],
        ];
    }

    /**
     * Normalize per-employee penalty override fields before persistence.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function normalizeOvertimeOverride(Request $request, array $validated, ?Employee $employee = null): array
    {
        $enabled = (bool) ($validated['override_overtime'] ?? $employee?->override_overtime ?? false);
        $validated['override_overtime'] = $enabled;
        if (! $enabled) {
            $validated['overtime_settings'] = null;
        } else {
            $setting = CompanySetting::query()->where('user_id', $request->user()->accountOwnerId())->first();
            $validated['overtime_settings'] = array_replace(
                \App\Support\EmployeeOvertimeRules::companyDefaults($setting),
                $employee?->overtime_settings ?? [],
                array_filter($validated['overtime_settings'] ?? [], fn ($value) => $value !== null),
            );
        }

        return $validated;
    }

    private function normalizePenaltyOverrides(Request $request, array $validated, ?Employee $employee = null): array
    {
        $defaults = [
            'late' => [
                'tolerance_minutes' => 15,
                'base_penalty_minutes' => 15,
                'base_penalty_amount' => 0.0,
                'incremental_penalty_amount' => 0.0,
                'incremental_unit_minutes' => 1,
            ],
            'early_leave' => [
                'tolerance_minutes' => 0,
                'base_penalty_minutes' => 30,
                'base_penalty_amount' => 25000.0,
                'incremental_penalty_amount' => 15000.0,
                'incremental_unit_minutes' => 30,
            ],
        ];

        foreach (['late', 'early_leave'] as $prefix) {
            $overrideKey = "override_{$prefix}_penalty";
            $override = $request->has($overrideKey)
                ? $request->boolean($overrideKey)
                : (bool) ($employee?->{$overrideKey} ?? false);

            $validated[$overrideKey] = $override;

            if (! $override) {
                $validated["{$prefix}_penalty_enabled"] = null;
                $validated["{$prefix}_tolerance_minutes"] = null;
                $validated["{$prefix}_penalty_type"] = null;
                $validated["{$prefix}_penalty_tiers"] = null;
                $validated["{$prefix}_base_penalty_minutes"] = null;
                $validated["{$prefix}_base_penalty_amount"] = null;
                $validated["{$prefix}_incremental_penalty_amount"] = null;
                $validated["{$prefix}_incremental_unit_minutes"] = null;

                continue;
            }

            $enabledKey = "{$prefix}_penalty_enabled";
            $validated[$enabledKey] = $request->has($enabledKey)
                ? $request->boolean($enabledKey)
                : (bool) ($employee?->{$enabledKey} ?? false);

            $typeKey = "{$prefix}_penalty_type";
            $validated[$typeKey] = in_array($validated[$typeKey] ?? null, ['tiered', 'progressive'], true)
                ? $validated[$typeKey]
                : ($employee?->{$typeKey} ?? 'tiered');

            $toleranceKey = "{$prefix}_tolerance_minutes";
            $validated[$toleranceKey] = (int) ($validated[$toleranceKey] ?? $employee?->{$toleranceKey} ?? $defaults[$prefix]['tolerance_minutes']);

            $tiersKey = "{$prefix}_penalty_tiers";
            $validated[$tiersKey] = array_values((array) ($validated[$tiersKey] ?? $employee?->{$tiersKey} ?? []));

            $baseMinKey = "{$prefix}_base_penalty_minutes";
            $validated[$baseMinKey] = (int) ($validated[$baseMinKey] ?? $employee?->{$baseMinKey} ?? $defaults[$prefix]['base_penalty_minutes']);

            $baseAmtKey = "{$prefix}_base_penalty_amount";
            $validated[$baseAmtKey] = (float) ($validated[$baseAmtKey] ?? $employee?->{$baseAmtKey} ?? $defaults[$prefix]['base_penalty_amount']);

            $incAmtKey = "{$prefix}_incremental_penalty_amount";
            $validated[$incAmtKey] = (float) ($validated[$incAmtKey] ?? $employee?->{$incAmtKey} ?? $defaults[$prefix]['incremental_penalty_amount']);

            $incUnitKey = "{$prefix}_incremental_unit_minutes";
            $validated[$incUnitKey] = max(1, (int) ($validated[$incUnitKey] ?? $employee?->{$incUnitKey} ?? $defaults[$prefix]['incremental_unit_minutes']));
        }

        return $validated;
    }
}
