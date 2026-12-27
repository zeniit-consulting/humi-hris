<?php

namespace App\Http\Controllers\Hris;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hris\GeneratePayrollRequest;
use App\Jobs\SendPayslipToEmail;
use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\SubCompany;
use App\Services\ErrorAuditLogService;
use App\Services\PayrollAdjustmentService;
use App\Services\PayrollGenerationService;
use App\Services\PayrollReadinessService;
use App\Services\PayslipPdfService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PayrollController extends Controller
{
    public function bulkAssignCompensation(Request $request): RedirectResponse
    {
        $ownerId = $request->user()->accountOwnerId();

        $validated = $request->validate([
            'employee_ids' => ['required', 'array', 'min:1'],
            'employee_ids.*' => ['required', 'integer', 'distinct', Rule::exists('employees', 'id')->where('user_id', $ownerId)],
            'component_type' => ['required', 'in:allowance,deduction'],
            'name' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0'],
            'calculation_type' => ['required', 'in:monthly,daily'],
            'effective_start_date' => ['nullable', 'date'],
            'effective_end_date' => ['nullable', 'date', 'after_or_equal:effective_start_date'],
        ]);

        $employees = Employee::query()
            ->where('user_id', $ownerId)
            ->whereIn('id', $validated['employee_ids'])
            ->get(['id']);

        $amount = $validated['component_type'] === 'deduction'
            ? -abs((float) $validated['amount'])
            : abs((float) $validated['amount']);

        DB::transaction(function () use ($employees, $ownerId, $validated, $amount): void {
            foreach ($employees as $employee) {
                \App\Models\EmployeeAllowance::query()->create([
                    'user_id' => $ownerId,
                    'employee_id' => $employee->id,
                    'name' => $validated['name'],
                    'amount' => $amount,
                    'calculation_type' => \App\Models\EmployeeAllowance::normalizeCalculationType($validated['calculation_type']),
                    'is_active' => true,
                    'effective_start_date' => $validated['effective_start_date'] ?? null,
                    'effective_end_date' => $validated['effective_end_date'] ?? null,
                ]);
            }
        });
        $count = $employees->count();

        $label = $validated['component_type'] === 'deduction' ? 'potongan' : 'tunjangan';

        return back()->with('status', "Berhasil menambahkan {$label} untuk {$count} karyawan.");
    }

    /**
     * Display payroll generation and preview page.
     */
    public function index(Request $request, PayrollReadinessService $readiness): Response
    {
        $ownerId = $request->user()->accountOwnerId();

        $validated = $request->validate([
            'period' => ['nullable', 'date_format:Y-m'],
            'type' => ['nullable', 'in:regular,thr'],
            'run_id' => ['nullable', 'integer', Rule::exists('payroll_runs', 'id')->where('user_id', $ownerId)],
            'sub_company_id' => ['nullable', 'integer', Rule::exists('sub_companies', 'id')->where('user_id', $ownerId)],
        ]);

        $period = $validated['period'] ?? now()->format('Y-m');
        $type = $validated['type'] ?? 'regular';
        $subCompanyId = $validated['sub_company_id'] ?? null;

        $run = PayrollRun::query()
            ->with([
                'lockedBy:id,name',
                'releasedBy:id,name',
                'items.employee:id,employee_code,first_name,last_name,email,phone,sub_company_id,division_id,hire_date,offboarded_at,base_salary,is_active,employment_status,employment_type,is_whitelisted,is_wfa',
                'items.employee.subCompany:id,code,name',
                'items.employee.division:id,name',
                'items.employee.bankAccounts:id,employee_id,bank_name,account_number,account_holder_name,is_primary',
            ])
            ->where('user_id', $ownerId)
            ->where('period', $period)
            ->where('type', $type)
            ->when($request->integer('run_id'), fn ($q) => $q->whereKey($request->integer('run_id')))
            ->latest('id')->first();

        $items = $run
            ? $run->items
                ->when($subCompanyId !== null, fn ($collection) => $collection->filter(
                    fn ($item) => (int) ($item->employee?->sub_company_id ?? 0) === (int) $subCompanyId
                ))
                ->values()
            : collect();

        $filteredTotals = [
            'employees_count' => $items->count(),
            'total_base_salary' => round((float) $items->sum('base_salary'), 2),
            'total_allowances' => round((float) $items->sum('allowances_total'), 2),
            'total_deductions' => round((float) $items->sum('deductions_total'), 2),
            'total_net_salary' => round((float) $items->sum('net_salary'), 2),
        ];

        $companySetting = CompanySetting::query()->where('user_id', $ownerId)->first();

        $paidEmployeeIds = PayrollItem::query()->where('user_id', $ownerId)->whereHas('payrollRun', fn ($q) => $q->where('user_id', $ownerId)->where('period', $period)->where('type', 'regular')->where('batch_purpose', 'regular')->released())->pluck('employee_id')->all();

        $payrolls = app(PayrollGenerationService::class);
        [$periodStart, $periodEnd] = $payrolls->calculatePeriodDates($period, $companySetting);

        $fallbackAttendanceSummaries = [];
        if ($run && $type === 'regular' && $run->batch_purpose !== 'additional') {
            $missingBasisItems = $items->filter(function ($item): bool {
                $basis = is_array($item->calculation_basis) ? $item->calculation_basis : [];

                return ! array_key_exists('valid_attendance_days', $basis) && $item->employee !== null;
            });

            if ($missingBasisItems->isNotEmpty()) {
                $summaryStart = $run->period_start ? Carbon::parse($run->period_start)->startOfDay() : $periodStart->copy();
                $summaryEnd = $run->period_end ? Carbon::parse($run->period_end)->endOfDay() : $periodEnd->copy();
                $missingEmployees = new \Illuminate\Database\Eloquent\Collection(
                    $missingBasisItems->pluck('employee')->filter()->unique('id')->values()->all()
                );
                $missingEmployees->load([
                    'schedules' => fn ($q) => $q->withoutGlobalScopes()
                        ->where('user_id', $ownerId)
                        ->whereDate('work_date', '>=', $summaryStart->toDateString())
                        ->whereDate('work_date', '<=', $summaryEnd->toDateString()),
                    'attendances' => fn ($q) => $q->withoutGlobalScopes()
                        ->where(fn ($w) => $w->where('user_id', $ownerId)->orWhereNull('user_id'))
                        ->whereDate('attendance_date', '>=', $summaryStart->toDateString())
                        ->whereDate('attendance_date', '<=', $summaryEnd->toDateString()),
                    'leaveRequests' => fn ($q) => $q->withoutGlobalScopes()
                        ->where('user_id', $ownerId)
                        ->where('status', 'approved')
                        ->whereDate('start_date', '<=', $summaryEnd->toDateString())
                        ->whereDate('end_date', '>=', $summaryStart->toDateString()),
                ]);

                foreach ($missingEmployees as $emp) {
                    $fallbackAttendanceSummaries[$emp->id] = $payrolls->summarizeAttendanceForPeriod(
                        $emp,
                        $summaryStart,
                        $summaryEnd,
                        $companySetting,
                    );
                }
            }
        }

        $employeesWithAttendance = DB::table('employee_attendances')
            ->where(function ($q) use ($ownerId) {
                $q->where('user_id', $ownerId)->orWhereNull('user_id');
            })
            ->whereBetween('attendance_date', [$periodStart->toDateString(), $periodEnd->toDateString()])
            ->where(function ($att) {
                $att->whereNotNull('check_in_at')
                    ->orWhereIn('status', ['present', 'late', 'wfa', 'on_leave', 'sick']);
            })
            ->distinct()
            ->pluck('employee_id')
            ->flip()
            ->all();

        $employeeOptions = Employee::query()
            ->with('subCompany:id,code,name')
            ->where('user_id', $ownerId)
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get(['id', 'employee_code', 'first_name', 'last_name', 'sub_company_id', 'service_fee_points', 'employment_status', 'is_active', 'hire_date', 'offboarded_at'])
            ->map(function (Employee $employee) use ($paidEmployeeIds, $periodStart, $periodEnd, $employeesWithAttendance): array {
                $isActive = $employee->is_active && in_array($employee->employment_status, ['active', 'probation', 'on_leave'], true);
                $offboardedAtStr = $employee->offboarded_at ? Carbon::parse($employee->offboarded_at)->toDateString() : null;
                $hasAttendance = isset($employeesWithAttendance[$employee->id]);

                // Resign with prorata: has resigned/offboarded, AND was employed during this period.
                // An employee who was offboarded before this period started has already left in a past period
                // and cannot receive salary in this period, even if orphaned attendance records exist.
                $resignedBeforePeriod = $offboardedAtStr && $offboardedAtStr < $periodStart->toDateString();
                $isResignedWithSalary = ! $isActive && ! $resignedBeforePeriod && (
                    ($offboardedAtStr && $offboardedAtStr >= $periodStart->toDateString() && (! $employee->hire_date || $employee->hire_date->toDateString() <= $periodEnd->toDateString()))
                    || ($offboardedAtStr === null && $hasAttendance)
                );

                if ($isActive) {
                    $payrollStatus = 'active';
                } elseif ($isResignedWithSalary) {
                    $payrollStatus = 'resigned';
                } else {
                    $payrollStatus = 'inactive';
                }

                return [
                    'id' => $employee->id,
                    'employee_code' => $employee->employee_code,
                    'full_name' => $employee->full_name,
                    'label' => $employee->employee_code.' - '.$employee->full_name,
                    'sub_company_label' => $employee->subCompany
                        ? $employee->subCompany->code.' - '.$employee->subCompany->name
                        : 'Internal',
                    'service_fee_points' => $employee->service_fee_points,
                    'sub_company_id' => $employee->sub_company_id,
                    'employment_status' => $employee->employment_status,
                    'is_active' => (bool) $employee->is_active,
                    'offboarded_at' => $offboardedAtStr,
                    'payroll_status' => $payrollStatus,
                    'has_prorata' => $isResignedWithSalary,
                    'is_default' => $payrollStatus === 'active' || $payrollStatus === 'resigned',
                    'regular_paid' => in_array($employee->id, $paidEmployeeIds, true),
                ];
            });

        $resignedEmployeeOptions = Employee::query()
            ->with(['subCompany:id,code,name', 'division:id,name'])
            ->where('user_id', $ownerId)
            ->where('employment_status', 'resigned')
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get(['id', 'employee_code', 'first_name', 'last_name', 'sub_company_id', 'division_id', 'offboarded_at', 'base_salary'])
            ->map(fn (Employee $employee): array => [
                'id' => $employee->id,
                'employee_code' => $employee->employee_code,
                'full_name' => $employee->full_name,
                'label' => $employee->employee_code.' - '.$employee->full_name.' (Resign'.($employee->offboarded_at ? ': '.Carbon::parse($employee->offboarded_at)->format('d/m/Y') : '').')',
                'offboarded_at' => $employee->offboarded_at ? Carbon::parse($employee->offboarded_at)->format('Y-m-d') : null,
                'sub_company_label' => $employee->subCompany
                    ? $employee->subCompany->code.' - '.$employee->subCompany->name
                    : 'Internal',
                'division_name' => $employee->division?->name ?? '-',
                'base_salary' => (float) ($employee->base_salary ?? 0),
            ]);

        $existingRuns = PayrollRun::query()
            ->where('user_id', $ownerId)
            ->where('type', $type)
            ->latest('id')
            ->get(['id', 'period', 'type', 'status', 'is_saved', 'employees_count', 'total_net_salary', 'created_at']);

        $existingPeriods = $existingRuns
            ->groupBy('period')
            ->map(function ($periodRuns, $periodKey): array {
                return [
                    'period' => (string) $periodKey,
                    'batches_count' => $periodRuns->count(),
                    'total_employees' => (int) $periodRuns->sum('employees_count'),
                    'total_net_salary' => (float) $periodRuns->sum('total_net_salary'),
                    'has_released' => $periodRuns->contains(fn ($r) => $r->status === 'released' || (bool) $r->is_saved),
                    'latest_created_at' => $periodRuns->max('created_at')?->toIso8601String(),
                ];
            })
            ->sortByDesc('period')
            ->values();

        return Inertia::render('hris/payrolls/index', [
            'period' => $period,
            'type' => $type,
            'existingPeriods' => $existingPeriods,
            'batches' => PayrollRun::query()->where('user_id', $ownerId)->where('period', $period)->where('type', $type)->latest('id')->get(['id', 'code', 'batch_purpose', 'status', 'employees_count', 'total_net_salary']),
            'sub_company_id' => $subCompanyId ? (string) $subCompanyId : '',
            'payrollSettings' => [
                'payroll_cutoff_day' => (string) ($companySetting?->payroll_cutoff_day ?? 'end_of_month'),
                'payroll_period_start_day' => $companySetting?->payroll_period_start_day ? (string) $companySetting->payroll_period_start_day : null,
                'payroll_cutoff_anchor_date' => $companySetting?->payroll_cutoff_anchor_date?->toDateString(),
                'payroll_cutoff_working_days' => (int) ($companySetting?->payroll_cutoff_working_days ?? $companySetting?->active_working_days ?? 22),
                'payroll_cutoff_workweek' => (string) ($companySetting?->payroll_cutoff_workweek ?? ($companySetting?->working_days_type === '6_days' ? '6_days' : '5_days')),
                'payroll_cutoff_skip_holidays' => (bool) ($companySetting?->payroll_cutoff_skip_holidays ?? true),
                'public_holiday_dates' => \App\Support\PayrollCutoffPeriod::publicHolidayDatesForSetting($companySetting),
            ],
            'employeeOptions' => $employeeOptions,
            'resignedEmployeeOptions' => $resignedEmployeeOptions,
            'subCompanies' => SubCompany::query()
                ->where('user_id', $ownerId)
                ->orderBy('name')
                ->get(['id', 'code', 'name'])
                ->map(fn (SubCompany $company): array => [
                    'id' => $company->id,
                    'label' => $company->code.' - '.$company->name,
                ]),
            'run' => $run ? [
                'id' => $run->id,
                'code' => $run->code,
                'batch_purpose' => $run->batch_purpose,
                'period' => $run->period,
                'type' => $run->type,
                'status' => $run->status ?? ($run->is_saved ? 'released' : 'draft'),
                'released_at' => $run->released_at?->toIso8601String(),
                'released_by' => $run->released_by,
                'released_by_name' => $run->releasedBy?->name,
                'period_start' => $run->period_start?->format('Y-m-d'),
                'period_end' => $run->period_end?->format('Y-m-d'),
                'thr_reference_date' => $run->thr_reference_date?->format('Y-m-d'),
                'generated_at' => $run->generated_at?->toIso8601String(),
                'is_saved' => $run->is_saved,
                'saved_at' => $run->saved_at?->toIso8601String(),
                'is_locked' => (bool) $run->is_locked,
                'locked_at' => $run->locked_at?->toIso8601String(),
                'locked_by' => $run->locked_by,
                'locked_by_name' => $run->lockedBy?->name,
                'is_locked_by_me' => (int) ($run->locked_by ?? 0) === (int) $request->user()->id,
                'employees_count' => $filteredTotals['employees_count'],
                'total_base_salary' => $filteredTotals['total_base_salary'],
                'total_allowances' => $filteredTotals['total_allowances'],
                'total_deductions' => $filteredTotals['total_deductions'],
                'total_net_salary' => $filteredTotals['total_net_salary'],
                'service_fee_total' => $run->service_fee_total,
                'unfiltered_employees_count' => $run->employees_count,
                'unfiltered_total_net_salary' => $run->total_net_salary,
            ] : null,
            'items' => $items
                ->map(function ($item) use ($fallbackAttendanceSummaries, $run, $type, $companySetting, $periodStart, $periodEnd) {
                    $primaryBank = $item->employee?->bankAccounts?->firstWhere('is_primary', true)
                        ?? $item->employee?->bankAccounts?->first();
                    [$lateDeduction, $attendanceDeduction] = $this->splitDenda($item);

                    $allowanceBreakdown = $item->allowance_breakdown ?? [];
                    $fixedAllowancesTotal = (float) collect($allowanceBreakdown)->sum();
                    if ($fixedAllowancesTotal == 0 && (float) $item->allowances_total > 0) {
                        $fixedAllowancesTotal = max(0, (float) $item->allowances_total - (float) collect($item->variable_allowance_breakdown ?? [])->sum() - (float) collect($item->bonus_breakdown ?? [])->sum());
                    }
                    $variableAllowancesTotal = (float) collect($item->variable_allowance_breakdown ?? [])->sum();
                    $bonusTotal = (float) collect($item->bonus_breakdown ?? [])->sum();
                    $overtimePay = (float) $item->overtime_pay;
                    $totalTunjangan = round($fixedAllowancesTotal + $variableAllowancesTotal + $overtimePay + $bonusTotal, 2);

                    $basis = is_array($item->calculation_basis) ? $item->calculation_basis : [];
                    $fallbackSummary = $fallbackAttendanceSummaries[$item->employee_id] ?? null;
                    $isRegularItem = $type === 'regular' && ($run?->batch_purpose ?? 'regular') !== 'additional';

                    $validAttendanceDays = $isRegularItem
                        ? ($basis['valid_attendance_days'] ?? $fallbackSummary['valid_days'] ?? null)
                        : null;
                    // Display the denominator used by payroll, rather than the attendance calendar count.
                    $payrollWorkingDays = (int) ($item->proration_working_days ?? 0);
                    $expectedWorkingDays = $isRegularItem
                        ? ($payrollWorkingDays > 0 ? $payrollWorkingDays : (
                            $companySetting?->resolveActiveWorkingDays($run?->period_start ?? $periodStart, $run?->period_end ?? $periodEnd, $item->employee)
                            ?? $basis['expected_working_days'] ?? $fallbackSummary['expected_working_days'] ?? null
                        ))
                        : null;
                    $alphaDays = $isRegularItem
                        ? ($basis['alpha_days'] ?? $fallbackSummary['alpha_days'] ?? 0)
                        : 0;
                    $alphaDates = $isRegularItem
                        ? ($basis['alpha_dates'] ?? $fallbackSummary['alpha_dates'] ?? [])
                        : [];
                    $hasAlpha = $isRegularItem
                        ? (bool) ($basis['has_alpha'] ?? $fallbackSummary['has_alpha'] ?? ($alphaDays > 0))
                        : false;
                    $leaveDays = $isRegularItem
                        ? ($basis['leave_days'] ?? $fallbackSummary['leave_days'] ?? 0)
                        : 0;
                    $dailyAllowanceDetails = $basis['effective_daily_allowance_details'] ?? $basis['daily_allowance_details'] ?? [];

                    return [
                        'id' => $item->id,
                        'employee_id' => $item->employee_id,
                        'employee_code' => $item->employee?->employee_code ?? '-',
                        'employee_name' => $item->employee?->full_name ?? '-',
                        'employee_label' => $item->employee
                            ? $item->employee->employee_code.' - '.$item->employee->full_name
                            : '-',
                        'division_name' => $item->employee?->division?->name ?? '-',
                        'hire_date' => $item->employee?->hire_date?->format('d M Y'),
                        'offboarded_at' => $item->employee?->offboarded_at?->format('d M Y'),
                        'employment_status' => $item->employee?->employment_status ?? null,
                        'employment_type' => $item->employee?->employment_type ?? null,
                        'is_whitelisted' => (bool) ($item->employee?->is_whitelisted ?? false),
                        'bank_name' => $primaryBank?->bank_name ?? null,
                        'account_number' => $primaryBank?->account_number ?? null,
                        'account_holder_name' => $primaryBank?->account_holder_name ?? null,
                        'unprorated_base_salary' => $item->employee?->base_salary,
                        'sub_company_label' => $item->employee?->subCompany
                            ? $item->employee->subCompany->code.' - '.$item->employee->subCompany->name
                            : 'Internal',
                        'can_send_payslip' => filled($item->employee?->email)
                            && filter_var(trim((string) $item->employee->email), FILTER_VALIDATE_EMAIL) !== false,
                        'base_salary' => $item->base_salary,
                        'allowances_total' => $item->allowances_total,
                        'fixed_allowances_total' => round($fixedAllowancesTotal, 2),
                        'variable_allowances_total' => round($variableAllowancesTotal, 2),
                        'bonus_total' => round($bonusTotal, 2),
                        'total_allowances' => round($totalTunjangan, 2),
                        'is_prorated' => $item->is_prorated,
                        'calculation_basis' => $item->calculation_basis,
                        'valid_attendance_days' => $validAttendanceDays !== null ? (int) $validAttendanceDays : null,
                        'expected_working_days' => $expectedWorkingDays !== null ? (int) $expectedWorkingDays : null,
                        'alpha_days' => (int) $alphaDays,
                        'alpha_dates' => array_values($alphaDates),
                        'has_alpha' => $hasAlpha,
                        'leave_days' => (int) $leaveDays,
                        'daily_allowance_details' => $dailyAllowanceDetails,
                        'tax_reviewed' => $item->tax_reviewed,
                        'proration_working_days' => $item->proration_working_days,
                        'proration_payable_days' => $item->proration_payable_days,
                        'proration_factor' => $item->proration_factor,
                        'overtime_hours' => $item->overtime_hours,
                        'overtime_pay' => $item->overtime_pay,
                        'pph21_method' => $item->pph21_method,
                        'pph21_rate' => $item->pph21_rate,
                        'pph21_allowance' => $item->pph21_allowance,
                        'pph21_deduction' => $item->pph21_deduction,
                        'pph21_company_borne' => $item->pph21_company_borne,
                        'bpjs_kesehatan_company' => $item->bpjs_kesehatan_company,
                        'bpjs_kesehatan_employee' => $item->bpjs_kesehatan_employee,
                        'bpjs_kesehatan_class' => $item->bpjs_kesehatan_class,
                        'bpjs_jkk_company' => $item->bpjs_jkk_company,
                        'bpjs_jkm_company' => $item->bpjs_jkm_company,
                        'bpjs_jht_company' => $item->bpjs_jht_company,
                        'bpjs_jht_employee' => $item->bpjs_jht_employee,
                        'bpjs_jp_company' => $item->bpjs_jp_company,
                        'bpjs_jp_employee' => $item->bpjs_jp_employee,
                        'bpjs_total_company' => $item->bpjs_total_company,
                        'bpjs_total_employee' => $item->bpjs_total_employee,
                        'private_insurance_name' => $item->private_insurance_name,
                        'private_insurance_nominal' => $item->private_insurance_nominal,
                        'kasbon_deduction' => $item->kasbon_deduction,
                        'denda_deduction' => $item->denda_deduction,
                        'company_saving_deduction' => $item->company_saving_deduction,
                        'company_saving_benefit' => $item->company_saving_benefit,
                        'denda_breakdown' => $item->denda_breakdown ?? [],
                        'late_deduction' => $lateDeduction,
                        'attendance_deduction' => $attendanceDeduction,
                        'unpaid_leave_deduction' => $item->unpaid_leave_deduction,
                        'manual_deduction_total' => (float) ($item->manual_deduction_total ?? 0),
                        'manual_deduction_breakdown' => $item->manual_deduction_breakdown ?? [],
                        'deductions_total' => $item->deductions_total,
                        'net_salary' => $item->net_salary,
                        'allowance_breakdown' => $item->allowance_breakdown ?? [],
                        'variable_allowance_breakdown' => $item->variable_allowance_breakdown ?? [],
                        'bonus_breakdown' => $item->bonus_breakdown ?? [],
                        'thr_months_of_service' => $item->thr_months_of_service,
                        'thr_amount' => $item->thr_amount,
                    ];
                })->values(),
            'payrollReadiness' => $readiness->summarize($ownerId, $period, $run),
        ]);
    }

    /**
     * Auto-generate payroll for selected period.
     */
    public function generate(GeneratePayrollRequest $request, PayrollGenerationService $payrolls, ErrorAuditLogService $errorAuditLog): RedirectResponse
    {
        $ownerId = $request->user()->accountOwnerId();
        $period = $request->validated('period');
        $employeeScope = $request->validated('employee_scope') ?? 'all';
        $excludedEmployeeIds = $request->validated('excluded_employee_ids') ?? [];
        $serviceFeeTotal = (float) ($request->validated('service_fee_total') ?? 0);
        $periodStart = $request->validated('period_start');
        $periodEnd = $request->validated('period_end');
        $selectedEmployeeIds = $request->validated('selected_employee_ids');
        $batchPurpose = $request->validated('batch_purpose') ?? 'regular';
        $runId = $request->validated('run_id');

        try {
            $run = $payrolls->generateForPeriod(
                $ownerId,
                $period,
                $request->user()?->id,
                markAsDraft: true,
                includeSubCompanyEmployees: $employeeScope === 'all',
                excludedEmployeeIds: $excludedEmployeeIds,
                serviceFeeTotal: $serviceFeeTotal,
                customPeriodStart: $periodStart,
                customPeriodEnd: $periodEnd,
                selectedEmployeeIds: $selectedEmployeeIds,
                batchPurpose: $batchPurpose,
                runId: $runId,
            );
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $context = [
                'owner_id' => $ownerId,
                'period' => $period,
                'run_id' => $runId,
                'batch_purpose' => $batchPurpose,
                'period_start' => $periodStart,
                'period_end' => $periodEnd,
                'selected_employee_ids_count' => is_array($selectedEmployeeIds) ? count($selectedEmployeeIds) : null,
                'exception' => $e::class,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ];

            Log::error('Payroll generation controller caught unexpected error', $context);
            $errorAuditLog->recordException($e, 'payroll', $context, 'error', $request);

            return to_route('hris.payrolls.index', array_filter([
                'period' => $period,
                'type' => 'regular',
                'run_id' => $runId,
            ]))->with('error', 'Gagal memproses generate payroll: '.$e->getMessage());
        }

        return to_route('hris.payrolls.index', ['period' => $period, 'type' => 'regular', 'run_id' => $run->id]);
    }

    /**
     * Generate THR payroll for the given reference date.
     */
    public function generateThr(Request $request, PayrollGenerationService $payrolls): RedirectResponse
    {
        $ownerId = $request->user()->accountOwnerId();
        $validated = $request->validate([
            'reference_date' => ['required', 'date'],
        ]);

        $run = $payrolls->generateThr($ownerId, $validated['reference_date']);

        return to_route('hris.payrolls.index', ['period' => $run->period, 'type' => 'thr'])
            ->with('success', 'THR berhasil digenerate untuk '.Carbon::parse($validated['reference_date'])->locale('id')->translatedFormat('F Y').'.');
    }

    /**
     * Save/finalize generated payroll.
     */
    public function save(PayrollRun $payrollRun, Request $request, PayrollReadinessService $readiness): RedirectResponse
    {
        $ownerId = $request->user()->accountOwnerId();
        abort_if((int) $payrollRun->user_id !== $ownerId, 403);

        $summary = $readiness->summarize($ownerId, $payrollRun->period, $payrollRun);

        app(PayrollAdjustmentService::class)->release($payrollRun, $request->user()?->id, false);

        $redirect = to_route('hris.payrolls.index', ['period' => $payrollRun->period, 'type' => $payrollRun->type ?? 'regular', 'run_id' => $payrollRun->id]);

        if (($summary['warning_count'] ?? 0) > 0 || ($summary['error_count'] ?? 0) > 0) {
            return $redirect->with(
                'warning',
                'Payroll disimpan dengan '.($summary['warning_count'] ?? 0).' warning dan '.($summary['error_count'] ?? 0).' error checklist. Mohon review catatan readiness.'
            );
        }

        return $redirect->with('success', 'Payroll berhasil disimpan.');
    }

    /**
     * Release the locked draft payroll so employees can access their payslips.
     */
    public function void(PayrollRun $payrollRun, Request $request): RedirectResponse
    {
        abort_unless((int) $payrollRun->user_id === (int) $request->user()->accountOwnerId(), 403);

        $payrollRun->forceFill([
            'status' => 'void',
            'released_at' => null,
            'is_saved' => false,
            'is_locked' => true,
        ])->save();

        return back()->with('status', "Payroll {$payrollRun->code} berhasil di-set Void.");
    }

    public function release(PayrollRun $payrollRun, Request $request, PayrollReadinessService $readiness): RedirectResponse
    {
        $ownerId = $request->user()->accountOwnerId();
        abort_if((int) $payrollRun->user_id !== $ownerId, 403);

        if ($payrollRun->status === 'void') {
            \Illuminate\Support\Facades\Log::warning('Payroll release rejected', ['reason' => 'payroll_void', 'payroll_run_id' => $payrollRun->id, 'batch_code' => $payrollRun->code, 'period' => $payrollRun->period, 'owner_id' => $ownerId, 'actor_id' => $request->user()->id]);

            return back()->with('error', 'Payroll yang sudah di-void tidak dapat dirilis.');
        }

        if ($payrollRun->isReleased()) {
            return back()->with('info', 'Payroll periode ini sudah dirilis sebelumnya.');
        }

        if (! $payrollRun->is_locked) {
            \Illuminate\Support\Facades\Log::warning('Payroll release rejected', ['reason' => 'draft_not_locked', 'payroll_run_id' => $payrollRun->id, 'batch_code' => $payrollRun->code, 'period' => $payrollRun->period, 'owner_id' => $ownerId, 'actor_id' => $request->user()->id]);

            return back()->with('error', 'Kunci (lock) draft payroll terlebih dahulu sebelum melakukan release.');
        }

        $validated = $request->validate([
            'confirm_tax_reviewed' => ['nullable', 'boolean'],
        ]);

        $summary = $readiness->summarize($ownerId, $payrollRun->period, $payrollRun);

        app(PayrollAdjustmentService::class)->release(
            $payrollRun,
            $request->user()?->id,
            true,
            (bool) ($validated['confirm_tax_reviewed'] ?? false),
        );

        $redirect = to_route('hris.payrolls.index', ['period' => $payrollRun->period, 'type' => $payrollRun->type ?? 'regular', 'run_id' => $payrollRun->id]);

        if (($summary['warning_count'] ?? 0) > 0 || ($summary['error_count'] ?? 0) > 0) {
            return $redirect->with(
                'warning',
                'Payroll berhasil dirilis ke karyawan dengan '.($summary['warning_count'] ?? 0).' warning dan '.($summary['error_count'] ?? 0).' error checklist readiness.'
            );
        }

        return $redirect->with('success', 'Payroll berhasil dirilis. Payslip kini sudah dapat diakses oleh seluruh karyawan.');
    }

    /**
     * Delete a payroll batch.
     */
    public function destroy(PayrollRun $payrollRun, Request $request): RedirectResponse
    {
        $ownerId = $request->user()->accountOwnerId();
        abort_if((int) $payrollRun->user_id !== $ownerId, 403);

        if ($payrollRun->status === 'void') {
            return back()->with('error', 'Payroll yang sudah di-void tidak dapat dirilis.');
        }

        if ($payrollRun->isReleased()) {
            return back()->with('error', 'Batch payroll yang telah dirilis tidak dapat dihapus.');
        }

        $isOwner = (int) $request->user()->id === (int) $ownerId;
        if ($payrollRun->is_locked && (int) $payrollRun->locked_by !== (int) $request->user()->id && ! $isOwner) {
            return back()->with('error', 'Batch payroll sedang dikunci oleh admin lain.');
        }

        $period = $payrollRun->period;
        $type = $payrollRun->type ?? 'regular';
        $batchCode = $payrollRun->code;

        DB::transaction(function () use ($payrollRun): void {
            $payrollRun->items()->delete();
            $payrollRun->delete();
        });

        $nextRun = PayrollRun::query()
            ->where('user_id', $ownerId)
            ->where('period', $period)
            ->where('type', $type)
            ->latest('id')
            ->first();

        $redirectParams = [
            'period' => $period,
            'type' => $type,
        ];

        if ($nextRun) {
            $redirectParams['run_id'] = $nextRun->id;
        }

        if ($request->filled('sub_company_id')) {
            $redirectParams['sub_company_id'] = $request->input('sub_company_id');
        }

        return to_route('hris.payrolls.index', $redirectParams)
            ->with('success', "Batch payroll {$batchCode} berhasil dihapus.");
    }

    /**
     * Lock or unlock the payroll run.
     */
    public function toggleLock(PayrollRun $payrollRun, Request $request): RedirectResponse
    {
        $ownerId = $request->user()->accountOwnerId();
        abort_if((int) $payrollRun->user_id !== $ownerId, 403);

        if ($payrollRun->status === 'void') {
            return back()->with('error', 'Payroll yang sudah di-void tidak dapat dirilis.');
        }

        if ($payrollRun->isReleased()) {
            return back()->with('error', 'Payroll yang sudah dirilis tidak memerlukan lock/unlock.');
        }

        $user = $request->user();

        // If currently locked, perform unlock with PIN verification (user phone number)
        if ($payrollRun->is_locked) {
            $validated = $request->validate([
                'pin' => ['required', 'string'],
            ], [
                'pin.required' => 'PIN (nomor telepon pengunci) wajib diisi untuk melakukan unlock.',
            ]);

            $lockingUser = $payrollRun->lockedBy;
            $cleanInputPin = preg_replace('/\D/', '', (string) $validated['pin']);
            $cleanUserPhone = $lockingUser ? preg_replace('/\D/', '', (string) $lockingUser->phone) : '';

            // Normalize trailing digits if international / leading zero (e.g. 0812 vs 62812)
            $matchesPhone = false;
            if ($cleanUserPhone !== '' && $cleanInputPin !== '') {
                if ($cleanUserPhone === $cleanInputPin) {
                    $matchesPhone = true;
                } elseif (str_ends_with($cleanUserPhone, $cleanInputPin) || str_ends_with($cleanInputPin, $cleanUserPhone)) {
                    $matchesPhone = true;
                }
            }

            if (! $matchesPhone) {
                return back()->with('error', 'PIN tidak valid. Masukkan nomor telepon user yang melakukan lock payroll.');
            }

            $payrollRun->update([
                'is_locked' => false,
                'locked_at' => null,
                'locked_by' => null,
            ]);

            return back()->with('success', 'Payroll berhasil di-unlock. Data sekarang dapat diedit.');
        }

        // If currently unlocked, lock it under current user
        $payrollRun->update([
            'is_locked' => true,
            'locked_at' => now(),
            'locked_by' => $user->id,
        ]);

        return back()->with('success', "Payroll berhasil di-lock oleh {$user->name}. Admin lain tidak dapat mengubah data tanpa PIN.");
    }

    /**
     * Delete an individual item from a payroll batch.
     */
    public function destroyItem(PayrollRun $payrollRun, PayrollItem $payrollItem, Request $request, PayrollAdjustmentService $adjustments): RedirectResponse
    {
        $ownerId = $request->user()->accountOwnerId();
        abort_if((int) $payrollRun->user_id !== $ownerId, 403);
        abort_unless((int) $payrollItem->payroll_run_id === (int) $payrollRun->id, 404);

        if ($payrollRun->isReleased() || $payrollRun->is_saved) {
            return back()->with('error', 'Item payroll pada batch yang telah dirilis atau disimpan tidak dapat dihapus.');
        }

        $isOwner = (int) $request->user()->id === (int) $ownerId;
        if ($payrollRun->is_locked && (int) $payrollRun->locked_by !== (int) $request->user()->id && ! $isOwner) {
            return back()->with('error', 'Batch payroll sedang dikunci oleh admin lain.');
        }

        $employeeName = $payrollItem->employee?->full_name ?? 'Karyawan';

        DB::transaction(function () use ($payrollRun, $payrollItem, $adjustments): void {
            $payrollItem->delete();
            $adjustments->refreshTotals($payrollRun);

            $payrollRun->update([
                'selected_employee_ids' => $payrollRun->items()->pluck('employee_id')->all(),
            ]);
        });

        return back()->with('success', "Staff {$employeeName} berhasil dikeluarkan dari payroll.");
    }

    /**
     * Bulk delete / exclude items from a payroll batch.
     */
    public function bulkDestroyItems(PayrollRun $payrollRun, Request $request, PayrollAdjustmentService $adjustments): RedirectResponse
    {
        $ownerId = $request->user()->accountOwnerId();
        abort_if((int) $payrollRun->user_id !== $ownerId, 403);

        if ($payrollRun->isReleased() || $payrollRun->is_saved) {
            return back()->with('error', 'Item payroll pada batch yang telah dirilis atau disimpan tidak dapat dihapus.');
        }

        $isOwner = (int) $request->user()->id === (int) $ownerId;
        if ($payrollRun->is_locked && (int) $payrollRun->locked_by !== (int) $request->user()->id && ! $isOwner) {
            return back()->with('error', 'Batch payroll sedang dikunci oleh admin lain.');
        }

        $validated = $request->validate([
            'item_ids' => ['required', 'array', 'min:1'],
            'item_ids.*' => ['integer'],
        ]);

        $itemIds = $validated['item_ids'];
        $count = count($itemIds);

        DB::transaction(function () use ($payrollRun, $itemIds, $adjustments): void {
            $payrollRun->items()->whereIn('id', $itemIds)->delete();
            $adjustments->refreshTotals($payrollRun);

            $payrollRun->update([
                'selected_employee_ids' => $payrollRun->items()->pluck('employee_id')->all(),
            ]);
        });

        return back()->with('success', "{$count} staff berhasil dikeluarkan dari payroll.");
    }

    /**
     * Add a resigned / manual employee to a draft payroll run with manual input values.
     */
    public function storeItem(PayrollRun $payrollRun, Request $request): RedirectResponse
    {
        $ownerId = $request->user()->accountOwnerId();
        abort_if((int) $payrollRun->user_id !== $ownerId, 403);

        if ($payrollRun->isReleased() || $payrollRun->is_saved) {
            return back()->with('error', 'Payroll yang sudah disimpan atau dirilis tidak bisa ditambahkan karyawan.');
        }

        $isOwner = (int) $request->user()->id === (int) $ownerId;
        if ($payrollRun->is_locked && (int) $payrollRun->locked_by !== (int) $request->user()->id && ! $isOwner) {
            $lockedByName = $payrollRun->lockedBy?->name ?? 'Admin lain';

            return back()->with('error', "Payroll sedang di-lock oleh {$lockedByName}. Hanya user tersebut yang dapat mengedit.");
        }

        $this->normalizePayrollItemInput($request);
        $this->normalizeCompensationRows($request, 'fixed_allowances');
        $this->normalizeCompensationRows($request, 'variable_allowances');
        $this->normalizeCompensationRows($request, 'bonuses');
        $this->normalizeCompensationRows($request, 'manual_deductions');

        $validated = $request->validate([
            'employee_id' => [
                'required',
                'integer',
                Rule::exists('employees', 'id')->where('user_id', $ownerId),
                Rule::unique('payroll_items', 'employee_id')->where('payroll_run_id', $payrollRun->id),
            ],
            'base_salary' => ['required', 'numeric', 'min:0'],
            'fixed_allowances' => ['nullable', 'array', 'max:20'],
            'fixed_allowances.*.name' => ['required', 'string', 'max:100'],
            'fixed_allowances.*.amount' => ['required', 'numeric', 'min:0'],
            'fixed_allowances.*.prorate' => ['sometimes', 'boolean'],
            'variable_allowances' => ['nullable', 'array', 'max:20'],
            'variable_allowances.*.name' => ['required', 'string', 'max:100'],
            'variable_allowances.*.amount' => ['required', 'numeric', 'min:0'],
            'bonuses' => ['nullable', 'array', 'max:20'],
            'bonuses.*.name' => ['required', 'string', 'max:100'],
            'bonuses.*.amount' => ['required', 'numeric', 'min:0'],
            'manual_deductions' => ['nullable', 'array', 'max:20'],
            'manual_deductions.*.name' => ['required', 'string', 'max:100'],
            'manual_deductions.*.amount' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $employee = Employee::query()->where('user_id', $ownerId)->findOrFail($validated['employee_id']);
        $setting = CompanySetting::query()->where('user_id', $ownerId)->first();

        $baseSalary = (float) $validated['base_salary'];
        $fixedAllowances = $this->compensationBreakdown($validated['fixed_allowances'] ?? []);
        $variableAllowances = $this->compensationBreakdown($validated['variable_allowances'] ?? []);
        $bonuses = $this->compensationBreakdown($validated['bonuses'] ?? []);
        $manualDeductions = $this->compensationBreakdown($validated['manual_deductions'] ?? []);

        $allowancesTotal = round(
            collect($fixedAllowances)->sum() + collect($variableAllowances)->sum() + collect($bonuses)->sum(),
            2
        );
        $deductionsTotal = round(collect($manualDeductions)->sum(), 2);
        $netSalary = max(0, round($baseSalary + $allowancesTotal - $deductionsTotal, 2));

        DB::transaction(function () use ($ownerId, $payrollRun, $employee, $setting, $baseSalary, $fixedAllowances, $variableAllowances, $bonuses, $manualDeductions, $allowancesTotal, $deductionsTotal, $netSalary, $validated): void {
            $item = new PayrollItem;
            $item->user_id = $ownerId;
            $item->payroll_run_id = $payrollRun->id;
            $item->employee_id = $employee->id;
            $item->company_identity = ['owner_id' => $ownerId, 'sub_company_id' => $employee->sub_company_id];
            $item->company_name = $employee->subCompany?->name ?: ($setting?->name ?: 'Perusahaan');
            $item->company_details = $employee->subCompany ? $employee->subCompany->address : $setting?->details;
            $item->calculation_basis = [
                'base_salary' => $baseSalary,
                'fixed_allowances' => $fixedAllowances,
                'monthly' => true,
                'ptkp_category' => $employee->ptkp_category ?: 'TK/0',
                'unpaid_days' => 0,
            ];
            $item->base_salary = $baseSalary;
            $item->allowances_total = $allowancesTotal;
            $item->is_prorated = false;
            $item->proration_working_days = 0;
            $item->proration_payable_days = 0;
            $item->proration_factor = 1.0;
            $item->overtime_hours = 0;
            $item->overtime_pay = 0;
            $item->pph21_method = 'none';
            $item->salary_type = $employee->salary_type ?? 'gross';
            $item->pph21_rate = 0;
            $item->pph21_allowance = 0;
            $item->pph21_deduction = 0;
            $item->pph21_company_borne = 0;
            $item->bpjs_kesehatan_company = 0;
            $item->bpjs_kesehatan_employee = 0;
            $item->bpjs_jkk_company = 0;
            $item->bpjs_jkm_company = 0;
            $item->bpjs_jht_company = 0;
            $item->bpjs_jht_employee = 0;
            $item->bpjs_jp_company = 0;
            $item->bpjs_jp_employee = 0;
            $item->bpjs_total_company = 0;
            $item->bpjs_total_employee = 0;
            $item->private_insurance_name = null;
            $item->private_insurance_nominal = 0;
            $item->kasbon_deduction = 0;
            $item->denda_deduction = 0;
            $item->denda_breakdown = [];
            $item->unpaid_leave_deduction = 0;
            $item->manual_deduction_total = $deductionsTotal;
            $item->manual_deduction_breakdown = $manualDeductions;
            $item->deductions_total = $deductionsTotal;
            $item->net_salary = $netSalary;
            $item->allowance_breakdown = $fixedAllowances;
            $item->variable_allowance_breakdown = $variableAllowances;
            $item->bonus_breakdown = $bonuses;

            $item->manual_overrides = [
                'is_manual_entry' => true,
                'base_salary' => $baseSalary,
                'base_salary_basis' => $baseSalary,
                'fixed_allowances' => $validated['fixed_allowances'] ?? [],
                'variable_allowances' => $validated['variable_allowances'] ?? [],
                'bonuses' => $validated['bonuses'] ?? [],
                'manual_deductions' => $validated['manual_deductions'] ?? [],
            ];
            $item->save();

            $payrollRun->update([
                'selected_employee_ids' => $payrollRun->items()->pluck('employee_id')->all(),
            ]);

            app(PayrollAdjustmentService::class)->refreshTotals($payrollRun);
        });

        return to_route('hris.payrolls.index', [
            'period' => $payrollRun->period,
            'type' => $payrollRun->type ?? 'regular',
            'run_id' => $payrollRun->id,
        ])->with('success', "Karyawan {$employee->full_name} berhasil ditambahkan ke batch payroll secara manual.");
    }

    public function updateItem(PayrollRun $payrollRun, PayrollItem $payrollItem, Request $request): RedirectResponse
    {
        $ownerId = $request->user()->accountOwnerId();
        abort_if((int) $payrollRun->user_id !== $ownerId, 403);
        abort_unless((int) $payrollItem->payroll_run_id === (int) $payrollRun->id, 404);

        if ($payrollRun->isReleased() || $payrollRun->is_saved) {
            return back()->with('error', 'Payroll yang sudah disimpan tidak bisa diedit.');
        }

        if ($payrollRun->is_locked && (int) $payrollRun->locked_by !== (int) $request->user()->id) {
            $lockedByName = $payrollRun->lockedBy?->name ?? 'Admin lain';

            return back()->with('error', "Payroll sedang di-lock oleh {$lockedByName}. Hanya user tersebut yang dapat mengedit atau melakukan unlock.");
        }

        $terRate = $request->input('pph21_rate');
        $this->normalizePayrollItemInput($request);
        if (str_starts_with((string) $payrollItem->pph21_method, 'ter_bulanan') && $request->has('pph21_rate')) {
            $request->merge(['pph21_rate' => $terRate]);
        }
        $this->normalizeCompensationRows($request, 'fixed_allowances');
        $this->normalizeCompensationRows($request, 'variable_allowances');
        $this->normalizeCompensationRows($request, 'bonuses');
        $this->normalizeCompensationRows($request, 'manual_deductions');

        $recurringRule = $payrollRun->batch_purpose === 'additional' ? ['in:0'] : [];
        $validated = $request->validate([
            'fixed_allowances' => ['nullable', 'array', 'max:20'],
            'fixed_allowances.*.name' => ['required', 'string', 'max:100'],
            'fixed_allowances.*.amount' => ['required', 'numeric', 'min:0'],
            'fixed_allowances.*.prorate' => ['sometimes', 'boolean'],
            'proration_payable_days' => ['nullable', 'integer', 'min:0'],
            'tax_reviewed' => ['sometimes', 'boolean'],
            'reset_overrides' => ['sometimes', 'boolean'],
            'base_salary' => ['nullable', 'numeric', 'min:0'],
            'allowances_total' => ['nullable', 'numeric', 'min:0'],
            'overtime_hours' => ['nullable', 'numeric', 'min:0'],
            'overtime_pay' => ['nullable', 'numeric', 'min:0'],
            'pph21_rate' => ['nullable', 'numeric', 'min:0'],
            'pph21_allowance' => ['nullable', 'numeric', 'min:0'],
            'pph21_deduction' => ['nullable', 'numeric'],
            'pph21_company_borne' => ['nullable', 'numeric', 'min:0'],
            'kasbon_deduction' => ['nullable', 'numeric', 'min:0', ...$recurringRule],
            'denda_deduction' => ['nullable', 'numeric', 'min:0', ...$recurringRule],
            'bpjs_kesehatan_company' => ['nullable', 'numeric', 'min:0', ...$recurringRule],
            'bpjs_kesehatan_employee' => ['nullable', 'numeric', 'min:0', ...$recurringRule],
            'bpjs_jkk_company' => ['nullable', 'numeric', 'min:0', ...$recurringRule],
            'bpjs_jkm_company' => ['nullable', 'numeric', 'min:0', ...$recurringRule],
            'bpjs_jht_company' => ['nullable', 'numeric', 'min:0', ...$recurringRule],
            'bpjs_jht_employee' => ['nullable', 'numeric', 'min:0', ...$recurringRule],
            'bpjs_jp_company' => ['nullable', 'numeric', 'min:0', ...$recurringRule],
            'bpjs_jp_employee' => ['nullable', 'numeric', 'min:0', ...$recurringRule],
            'private_insurance_name' => ['nullable', 'string', 'max:100'],
            'private_insurance_nominal' => ['nullable', 'numeric', 'min:0', ...$recurringRule],
            'variable_allowances' => ['nullable', 'array', 'max:20'],
            'variable_allowances.*.name' => ['required', 'string', 'max:100'],
            'variable_allowances.*.amount' => ['required', 'numeric', 'min:0'],
            'bonuses' => ['nullable', 'array', 'max:20'],
            'bonuses.*.name' => ['required', 'string', 'max:100'],
            'bonuses.*.amount' => ['required', 'numeric', 'min:0'],
            'manual_deductions' => ['nullable', 'array', 'max:20'],
            'manual_deductions.*.name' => ['required', 'string', 'max:100'],
            'manual_deductions.*.amount' => ['required', 'numeric', 'min:0'],
        ]);

        app(PayrollAdjustmentService::class)->update($payrollItem, $validated);

        return to_route('hris.payrolls.index', ['period' => $payrollRun->period, 'type' => $payrollRun->type ?? 'regular', 'run_id' => $payrollRun->id])
            ->with('success', 'Item payroll berhasil diperbarui.');
    }

    /**
     * Revert or restore a specific penalty item from employee's payroll item.
     */
    public function revertDenda(PayrollRun $payrollRun, PayrollItem $payrollItem, Request $request): RedirectResponse
    {
        $ownerId = $request->user()->accountOwnerId();
        abort_if((int) $payrollRun->user_id !== $ownerId, 403);
        abort_unless((int) $payrollItem->payroll_run_id === (int) $payrollRun->id, 404);

        if ($payrollRun->isReleased() || $payrollRun->is_saved) {
            return back()->with('error', 'Payroll yang sudah dirilis/disimpan tidak bisa diedit.');
        }

        if ($payrollRun->is_locked && (int) $payrollRun->locked_by !== (int) $request->user()->id) {
            $lockedByName = $payrollRun->lockedBy?->name ?? 'Admin lain';

            return back()->with('error', "Payroll sedang di-lock oleh {$lockedByName}. Hanya user tersebut yang dapat mengedit atau melakukan unlock.");
        }

        $validated = $request->validate([
            'denda_id' => ['required', 'string'],
            'action' => ['nullable', 'in:revert,restore,toggle'],
        ]);

        $dendaId = $validated['denda_id'];
        $action = $validated['action'] ?? 'toggle';

        $breakdown = $payrollItem->denda_breakdown ?? [];

        // If breakdown is empty but denda_deduction > 0, synthesize a single denda item
        if (empty($breakdown) && (float) $payrollItem->denda_deduction > 0) {
            $breakdown = [
                [
                    'id' => 'legacy_denda',
                    'type' => 'manual_denda',
                    'type_label' => 'Potongan Denda',
                    'reference_id' => null,
                    'date' => $payrollRun->period_start?->toDateString(),
                    'title' => 'Potongan Denda',
                    'description' => 'Denda payroll',
                    'amount' => (float) $payrollItem->denda_deduction,
                    'is_reverted' => false,
                ],
            ];
            if ($dendaId !== 'legacy_denda' && $dendaId !== 'all') {
                $dendaId = 'legacy_denda';
            }
        }

        $itemFound = false;
        $isNowReverted = false;

        if ($dendaId === 'all') {
            if (! empty($breakdown)) {
                $itemFound = true;
                $isNowReverted = $action !== 'restore';

                foreach ($breakdown as &$entry) {
                    if ($isNowReverted) {
                        $wasReverted = (bool) ($entry['is_reverted'] ?? false);
                        $entry['is_reverted'] = true;
                        if (! $wasReverted) {
                            $entry['reverted_at'] = now()->toIso8601String();
                            $entry['reverted_by'] = $request->user()->name;
                        }
                    } else {
                        $entry['is_reverted'] = false;
                        unset($entry['reverted_at'], $entry['reverted_by']);
                    }
                }
                unset($entry);
            }
        } else {
            foreach ($breakdown as &$entry) {
                if ((string) ($entry['id'] ?? '') === $dendaId) {
                    $itemFound = true;
                    if ($action === 'revert') {
                        $entry['is_reverted'] = true;
                    } elseif ($action === 'restore') {
                        $entry['is_reverted'] = false;
                    } else {
                        $entry['is_reverted'] = ! ((bool) ($entry['is_reverted'] ?? false));
                    }
                    $isNowReverted = (bool) $entry['is_reverted'];

                    if ($isNowReverted) {
                        $entry['reverted_at'] = now()->toIso8601String();
                        $entry['reverted_by'] = $request->user()->name;
                    } else {
                        unset($entry['reverted_at'], $entry['reverted_by']);
                    }
                    break;
                }
            }
            unset($entry);
        }

        if (! $itemFound) {
            return back()->with('error', 'Item denda tidak ditemukan.');
        }

        $newDendaTotal = round(
            (float) collect($breakdown)->where('is_reverted', false)->sum('amount'),
            2
        );

        app(PayrollAdjustmentService::class)->update($payrollItem, [
            'denda_breakdown' => $breakdown,
            'denda_deduction' => $newDendaTotal,
        ]);

        if ($dendaId === 'all') {
            $msg = $isNowReverted
                ? 'Semua denda berhasil dibatalkan (tidak di-apply).'
                : 'Semua denda berhasil diterapkan kembali.';
        } else {
            $msg = $isNowReverted
                ? 'Denda berhasil dibatalkan (tidak di-apply).'
                : 'Denda berhasil diterapkan kembali.';
        }

        return back()->with('success', $msg);
    }

    /**
     * Export full payroll records to CSV.
     */
    public function exportCsv(PayrollRun $payrollRun, Request $request): StreamedResponse
    {
        if (in_array(strtolower((string) $request->query('format')), ['excel', 'xlsx', 'xls'], true)) {
            return $this->exportExcel($payrollRun, $request);
        }

        $ownerId = $request->user()->accountOwnerId();
        abort_if((int) $payrollRun->user_id !== $ownerId, 403);

        $payrollRun->loadMissing([
            'items.employee:id,employee_code,first_name,last_name,sub_company_id,division_id,position_id,employment_status,ktp_number,npwp_number,ptkp_category',
            'items.employee.subCompany:id,code,name',
            'items.employee.division:id,name',
            'items.employee.position:id,name',
            'items.employee.bankAccounts' => fn ($q) => $q->where('is_primary', true)->limit(1),
        ]);

        $subCompanyId = $request->integer('sub_company_id') ?: null;
        $items = $payrollRun->items
            ->when($subCompanyId !== null, fn ($collection) => $collection->filter(
                fn ($item) => (int) ($item->employee?->sub_company_id ?? 0) === (int) $subCompanyId
            ))
            ->values();

        $isThr = $payrollRun->type === 'thr';
        $prefix = $isThr ? 'thr_' : 'payroll_';
        $statusSuffix = $payrollRun->is_saved ? '' : '_draft';
        $filename = $prefix.$payrollRun->period.'_'.$payrollRun->code.$statusSuffix.'.csv';

        $fixedAllowanceNames = $items
            ->flatMap(fn ($item) => array_keys($item->allowance_breakdown ?? []))
            ->unique()
            ->values()
            ->all();

        return response()->streamDownload(function () use ($items, $isThr, $fixedAllowanceNames): void {
            $out = fopen('php://output', 'wb');
            // BOM for UTF-8 Excel compatibility
            fwrite($out, "\xEF\xBB\xBF");

            if ($isThr) {
                $totalBaseSalary = 0;
                $totalThrAmount = 0;
                $totalPph21 = 0;
                $totalNetSalary = 0;

                foreach ($items as $item) {
                    $totalBaseSalary += (float) $item->base_salary;
                    $totalThrAmount += (float) ($item->thr_amount ?: $item->net_salary);
                    $totalPph21 += (float) $item->pph21_deduction;
                    $totalNetSalary += (float) $item->net_salary;
                }

                // Baris Total di atas header
                fputcsv($out, [
                    'TOTAL',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    (int) round($totalBaseSalary),
                    '',
                    (int) round($totalThrAmount),
                    (int) round($totalPph21),
                    (int) round($totalNetSalary),
                ]);

                fputcsv($out, [
                    'No',
                    'NIK',
                    'Nama Karyawan',
                    'No. KTP',
                    'No. NPWP',
                    'Status Pajak',
                    'Perusahaan / Entitas',
                    'Divisi',
                    'Jabatan',
                    'Status Karyawan',
                    'Bank',
                    'No Rekening',
                    'Atas Nama',
                    'Gaji Pokok',
                    'Masa Kerja (Bulan)',
                    'Nominal THR',
                    'PPh 21',
                    'Total THR Bersih',
                ]);

                $no = 1;
                foreach ($items as $item) {
                    $employee = $item->employee;
                    $bank = $employee?->bankAccounts->first();

                    fputcsv($out, [
                        $no++,
                        $employee?->employee_code ?? '',
                        $employee?->full_name ?? '-',
                        $employee?->ktp_number ? "'".$employee->ktp_number : '-',
                        $employee?->npwp_number ? "'".$employee->npwp_number : '-',
                        $employee?->ptkp_category ?? '-',
                        $employee?->subCompany?->name ?? 'Internal',
                        $employee?->division?->name ?? '-',
                        $employee?->position?->name ?? '-',
                        $employee?->employment_status ?? '-',
                        strtoupper($bank?->bank_name ?? ''),
                        $bank?->account_number ?? '',
                        $bank?->account_holder_name ?? '',
                        (int) round((float) $item->base_salary),
                        $item->thr_months_of_service ?? 0,
                        (int) round((float) ($item->thr_amount ?: $item->net_salary)),
                        (int) round((float) $item->pph21_deduction),
                        (int) round((float) $item->net_salary),
                    ]);
                }
            } else {
                $headers = [
                    'No',
                    'NIK',
                    'Nama Karyawan',
                    'No. KTP',
                    'No. NPWP',
                    'Status Pajak',
                    'Perusahaan / Entitas',
                    'Divisi',
                    'Jabatan',
                    'Status Karyawan',
                    'Bank',
                    'No Rekening',
                    'Atas Nama',
                    'Gaji Pokok',
                ];

                foreach ($fixedAllowanceNames as $allowanceName) {
                    $headers[] = str_starts_with(strtolower($allowanceName), 'tunjangan')
                        ? $allowanceName
                        : 'Tunjangan '.$allowanceName;
                }

                $headers[] = 'Total Tunjangan Diterima';
                $headers[] = 'Tunjangan Tidak Tetap';
                $headers[] = 'Jam Lembur';
                $headers[] = 'Uang Lembur';
                $headers[] = 'Bonus';
                $headers[] = 'Total Tunjangan';
                $headers[] = 'Potongan PPh 21';
                $headers[] = 'Iuran BPJS TK';
                $headers[] = 'Iuran BPJS Kesehatan';
                $headers[] = 'Iuran Asuransi Swasta';
                $headers[] = 'Potongan Kasbon';
                $headers[] = 'Denda Keterlambatan';
                $headers[] = 'Potongan Kehadiran';
                $headers[] = 'Potongan Unpaid Leave';
                $headers[] = 'Potongan Lainnya';
                $headers[] = 'Total Potongan';
                $headers[] = 'Gaji Bersih';
                $headers[] = 'Benefit - BPJS TK Perusahaan';
                $headers[] = 'Benefit - BPJS Kes Perusahaan';
                $headers[] = 'Benefit - Tunjangan PPh 21';

                // Hitung total untuk setiap kolom nominal
                $totalBaseSalary = 0;
                $totalAllowancesByName = array_fill_keys($fixedAllowanceNames, 0);
                $totalAllowancesReceived = 0;
                $totalVariableAllowances = 0;
                $totalOvertimeHours = 0;
                $totalOvertimePay = 0;
                $totalBonus = 0;
                $totalTotalTunjangan = 0;
                $totalPph21Deduction = 0;
                $totalBpjsTkEmployee = 0;
                $totalBpjsKesEmployee = 0;
                $totalPrivateInsurance = 0;
                $totalKasbon = 0;
                $totalDendaLate = 0;
                $totalAttendanceDeduction = 0;
                $totalUnpaidLeave = 0;
                $totalManualDeduction = 0;
                $totalDeductions = 0;
                $totalNetSalary = 0;
                $totalBpjsTkCompany = 0;
                $totalBpjsKesCompany = 0;
                $totalPph21Allowance = 0;

                foreach ($items as $item) {
                    $bpjsTkCompany = round((float) $item->bpjs_jkk_company + (float) $item->bpjs_jkm_company + (float) $item->bpjs_jht_company + (float) $item->bpjs_jp_company, 2);
                    $bpjsTkEmployee = round((float) $item->bpjs_jht_employee + (float) $item->bpjs_jp_employee, 2);
                    $employeePph21 = $item->pph21_method === 'gross_up' ? 0.0 : (float) $item->pph21_deduction;
                    $allowanceBreakdown = $item->allowance_breakdown ?? [];

                    $fixedAllowancesTotal = (float) collect($allowanceBreakdown)->sum();
                    if ($fixedAllowancesTotal == 0 && (float) $item->allowances_total > 0) {
                        $fixedAllowancesTotal = max(0, (float) $item->allowances_total - (float) collect($item->variable_allowance_breakdown ?? [])->sum() - (float) collect($item->bonus_breakdown ?? [])->sum());
                    }
                    $variableAllowancesTotal = (float) collect($item->variable_allowance_breakdown ?? [])->sum();
                    $bonusTotal = (float) collect($item->bonus_breakdown ?? [])->sum();
                    $overtimeHours = (float) $item->overtime_hours;
                    $overtimePay = (float) $item->overtime_pay;
                    $totalTunjangan = round($fixedAllowancesTotal + $variableAllowancesTotal + $overtimePay + $bonusTotal, 2);

                    $totalBaseSalary += (float) $item->base_salary;
                    foreach ($fixedAllowanceNames as $allowanceName) {
                        $totalAllowancesByName[$allowanceName] += (float) ($allowanceBreakdown[$allowanceName] ?? 0);
                    }
                    $totalAllowancesReceived += $fixedAllowancesTotal;
                    $totalVariableAllowances += $variableAllowancesTotal;
                    $totalOvertimeHours += $overtimeHours;
                    $totalOvertimePay += $overtimePay;
                    $totalBonus += $bonusTotal;
                    $totalTotalTunjangan += $totalTunjangan;
                    $totalPph21Deduction += $employeePph21;
                    $totalBpjsTkEmployee += $bpjsTkEmployee;
                    $totalBpjsKesEmployee += (float) $item->bpjs_kesehatan_employee;
                    $totalPrivateInsurance += (float) $item->private_insurance_nominal;
                    $totalKasbon += (float) $item->kasbon_deduction;
                    [$itemLate, $itemAttendance] = $this->splitDenda($item);
                    $totalDendaLate += $itemLate;
                    $totalAttendanceDeduction += $itemAttendance;
                    $totalUnpaidLeave += (float) $item->unpaid_leave_deduction;
                    $totalManualDeduction += (float) ($item->manual_deduction_total ?? 0);
                    $totalDeductions += (float) $item->deductions_total;
                    $totalNetSalary += (float) $item->net_salary;
                    $totalBpjsTkCompany += $bpjsTkCompany;
                    $totalBpjsKesCompany += (float) $item->bpjs_kesehatan_company;
                    $totalPph21Allowance += (float) $item->pph21_allowance;
                }

                $totalsRow = [
                    'TOTAL',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    (int) round($totalBaseSalary),
                ];

                foreach ($fixedAllowanceNames as $allowanceName) {
                    $totalsRow[] = (int) round($totalAllowancesByName[$allowanceName]);
                }

                $totalsRow[] = (int) round($totalAllowancesReceived);
                $totalsRow[] = (int) round($totalVariableAllowances);
                $totalsRow[] = round($totalOvertimeHours, 2);
                $totalsRow[] = (int) round($totalOvertimePay);
                $totalsRow[] = (int) round($totalBonus);
                $totalsRow[] = (int) round($totalTotalTunjangan);
                $totalsRow[] = (int) round($totalPph21Deduction);
                $totalsRow[] = (int) round($totalBpjsTkEmployee);
                $totalsRow[] = (int) round($totalBpjsKesEmployee);
                $totalsRow[] = (int) round($totalPrivateInsurance);
                $totalsRow[] = (int) round($totalKasbon);
                $totalsRow[] = (int) round($totalDendaLate);
                $totalsRow[] = (int) round($totalAttendanceDeduction);
                $totalsRow[] = (int) round($totalUnpaidLeave);
                $totalsRow[] = (int) round($totalManualDeduction);
                $totalsRow[] = (int) round($totalDeductions);
                $totalsRow[] = (int) round($totalNetSalary);
                $totalsRow[] = (int) round($totalBpjsTkCompany);
                $totalsRow[] = (int) round($totalBpjsKesCompany);
                $totalsRow[] = (int) round($totalPph21Allowance);

                // Baris Total di atas nama table header
                fputcsv($out, $totalsRow);

                // Baris Header
                fputcsv($out, $headers);

                $no = 1;
                foreach ($items as $item) {
                    $employee = $item->employee;
                    $bank = $employee?->bankAccounts->first();
                    $bpjsTkCompany = round((float) $item->bpjs_jkk_company + (float) $item->bpjs_jkm_company + (float) $item->bpjs_jht_company + (float) $item->bpjs_jp_company, 2);
                    $bpjsTkEmployee = round((float) $item->bpjs_jht_employee + (float) $item->bpjs_jp_employee, 2);
                    $employeePph21 = $item->pph21_method === 'gross_up' ? 0.0 : (float) $item->pph21_deduction;

                    $row = [
                        $no++,
                        $employee?->employee_code ?? '',
                        $employee?->full_name ?? '-',
                        $employee?->ktp_number ? "'".$employee->ktp_number : '-',
                        $employee?->npwp_number ? "'".$employee->npwp_number : '-',
                        $employee?->ptkp_category ?? '-',
                        $employee?->subCompany?->name ?? 'Internal',
                        $employee?->division?->name ?? '-',
                        $employee?->position?->name ?? '-',
                        $employee?->employment_status ?? '-',
                        strtoupper($bank?->bank_name ?? ''),
                        $bank?->account_number ?? '',
                        $bank?->account_holder_name ?? '',
                        (int) round((float) $item->base_salary),
                    ];

                    $allowanceBreakdown = $item->allowance_breakdown ?? [];
                    foreach ($fixedAllowanceNames as $allowanceName) {
                        $row[] = (int) round((float) ($allowanceBreakdown[$allowanceName] ?? 0));
                    }

                    $fixedAllowancesTotal = (float) collect($allowanceBreakdown)->sum();
                    if ($fixedAllowancesTotal == 0 && (float) $item->allowances_total > 0) {
                        $fixedAllowancesTotal = max(0, (float) $item->allowances_total - (float) collect($item->variable_allowance_breakdown ?? [])->sum() - (float) collect($item->bonus_breakdown ?? [])->sum());
                    }
                    $variableAllowancesTotal = (float) collect($item->variable_allowance_breakdown ?? [])->sum();
                    $bonusTotal = (float) collect($item->bonus_breakdown ?? [])->sum();
                    $overtimeHours = (float) $item->overtime_hours;
                    $overtimePay = (float) $item->overtime_pay;
                    $totalTunjangan = round($fixedAllowancesTotal + $variableAllowancesTotal + $overtimePay + $bonusTotal, 2);

                    $row[] = (int) round($fixedAllowancesTotal);
                    $row[] = (int) round($variableAllowancesTotal);
                    $row[] = (float) $overtimeHours;
                    $row[] = (int) round($overtimePay);
                    $row[] = (int) round($bonusTotal);
                    $row[] = (int) round($totalTunjangan);

                    // Potongan (Mengurangi gaji karyawan)
                    $row[] = (int) round($employeePph21);
                    $row[] = (int) round((float) $bpjsTkEmployee);
                    $row[] = (int) round((float) $item->bpjs_kesehatan_employee);
                    $row[] = (int) round((float) $item->private_insurance_nominal);
                    $row[] = (int) round((float) $item->kasbon_deduction);
                    [$itemLate, $itemAttendance] = $this->splitDenda($item);
                    $row[] = (int) round($itemLate);
                    $row[] = (int) round($itemAttendance);
                    $row[] = (int) round((float) $item->unpaid_leave_deduction);
                    $row[] = (int) round((float) ($item->manual_deduction_total ?? 0));
                    $row[] = (int) round((float) $item->deductions_total);
                    $row[] = (int) round((float) $item->net_salary);

                    // Benefit (Ditanggung Perusahaan) - Paling kanan setelah take home pay/netto
                    $row[] = (int) round((float) $bpjsTkCompany);
                    $row[] = (int) round((float) $item->bpjs_kesehatan_company);
                    $row[] = (int) round((float) $item->pph21_allowance);

                    fputcsv($out, $row);
                }
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Export full payroll records to Excel (XLSX).
     */
    public function exportExcel(PayrollRun $payrollRun, Request $request): StreamedResponse
    {
        $ownerId = $request->user()->accountOwnerId();
        abort_if((int) $payrollRun->user_id !== $ownerId, 403);

        $payrollRun->loadMissing([
            'items.employee:id,employee_code,first_name,last_name,sub_company_id,division_id,position_id,employment_status,ktp_number,npwp_number,ptkp_category',
            'items.employee.subCompany:id,code,name',
            'items.employee.division:id,name',
            'items.employee.position:id,name',
            'items.employee.bankAccounts' => fn ($q) => $q->where('is_primary', true)->limit(1),
        ]);

        $subCompanyId = $request->integer('sub_company_id') ?: null;
        $items = $payrollRun->items
            ->when($subCompanyId !== null, fn ($collection) => $collection->filter(
                fn ($item) => (int) ($item->employee?->sub_company_id ?? 0) === (int) $subCompanyId
            ))
            ->values();

        $isThr = $payrollRun->type === 'thr';
        $prefix = $isThr ? 'thr_' : 'payroll_';
        $statusSuffix = $payrollRun->is_saved ? '' : '_draft';
        $filename = $prefix.$payrollRun->period.'_'.$payrollRun->code.$statusSuffix.'.xlsx';

        $fixedAllowanceNames = $items
            ->flatMap(fn ($item) => array_keys($item->allowance_breakdown ?? []))
            ->unique()
            ->values()
            ->all();

        return response()->streamDownload(function () use ($items, $isThr, $fixedAllowanceNames): void {
            $spreadsheet = new Spreadsheet;
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle($isThr ? 'THR' : 'Payroll');

            $dataRowCount = $items->count();
            $lastDataRow = $dataRowCount > 0 ? (2 + $dataRowCount) : 3;

            if ($isThr) {
                $headers = [
                    'No',
                    'NIK',
                    'Nama Karyawan',
                    'No. KTP',
                    'No. NPWP',
                    'Status Pajak',
                    'Perusahaan / Entitas',
                    'Divisi',
                    'Jabatan',
                    'Status Karyawan',
                    'Bank',
                    'No Rekening',
                    'Atas Nama',
                    'Gaji Pokok',
                    'Masa Kerja (Bulan)',
                    'Nominal THR',
                    'PPh 21',
                    'Total THR Bersih',
                ];

                // Baris 1: TOTAL DI ATAS HEADER
                $sheet->setCellValue('A1', 'TOTAL');
                $sheet->setCellValue('N1', "=SUM(N3:N{$lastDataRow})");
                $sheet->setCellValue('P1', "=SUM(P3:P{$lastDataRow})");
                $sheet->setCellValue('Q1', "=SUM(Q3:Q{$lastDataRow})");
                $sheet->setCellValue('R1', "=SUM(R3:R{$lastDataRow})");

                $sheet->getStyle('A1:R1')->getFont()->setBold(true);
                $sheet->getStyle('A1:R1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFE2E8F0');
                $sheet->getStyle('N1:R1')->getNumberFormat()->setFormatCode('#,##0');

                // Baris 2: TABLE HEADERS
                foreach ($headers as $colIdx => $header) {
                    $colLetter = Coordinate::stringFromColumnIndex($colIdx + 1);
                    $sheet->setCellValue("{$colLetter}2", $header);
                }
                $sheet->getStyle('A2:R2')->getFont()->setBold(true);
                $sheet->getStyle('A2:R2')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF1F5F9');

                // Baris 3..N: DATA ROWS
                $currentRow = 3;
                $no = 1;
                foreach ($items as $item) {
                    $employee = $item->employee;
                    $bank = $employee?->bankAccounts->first();

                    $sheet->setCellValue("A{$currentRow}", $no++);
                    $sheet->setCellValueExplicit("B{$currentRow}", (string) ($employee?->employee_code ?? ''), DataType::TYPE_STRING);
                    $sheet->setCellValue("C{$currentRow}", $employee?->full_name ?? '-');
                    $sheet->setCellValueExplicit("D{$currentRow}", (string) ($employee?->ktp_number ?? '-'), DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit("E{$currentRow}", (string) ($employee?->npwp_number ?? '-'), DataType::TYPE_STRING);
                    $sheet->setCellValue("F{$currentRow}", $employee?->ptkp_category ?? '-');
                    $sheet->setCellValue("G{$currentRow}", $employee?->subCompany?->name ?? 'Internal');
                    $sheet->setCellValue("H{$currentRow}", $employee?->division?->name ?? '-');
                    $sheet->setCellValue("I{$currentRow}", $employee?->position?->name ?? '-');
                    $sheet->setCellValue("J{$currentRow}", $employee?->employment_status ?? '-');
                    $sheet->setCellValue("K{$currentRow}", strtoupper($bank?->bank_name ?? ''));
                    $sheet->setCellValueExplicit("L{$currentRow}", (string) ($bank?->account_number ?? ''), DataType::TYPE_STRING);
                    $sheet->setCellValue("M{$currentRow}", $bank?->account_holder_name ?? '');
                    $sheet->setCellValue("N{$currentRow}", (int) round((float) $item->base_salary));
                    $sheet->setCellValue("O{$currentRow}", (int) ($item->thr_months_of_service ?? 0));
                    $sheet->setCellValue("P{$currentRow}", (int) round((float) ($item->thr_amount ?: $item->net_salary)));
                    $sheet->setCellValue("Q{$currentRow}", (int) round((float) $item->pph21_deduction));
                    $sheet->setCellValue("R{$currentRow}", (int) round((float) $item->net_salary));

                    $sheet->getStyle("N{$currentRow}:R{$currentRow}")->getNumberFormat()->setFormatCode('#,##0');
                    $currentRow++;
                }

                for ($col = 1; $col <= count($headers); $col++) {
                    $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($col))->setAutoSize(true);
                }
            } else {
                $headers = [
                    'No',
                    'NIK',
                    'Nama Karyawan',
                    'No. KTP',
                    'No. NPWP',
                    'Status Pajak',
                    'Perusahaan / Entitas',
                    'Divisi',
                    'Jabatan',
                    'Status Karyawan',
                    'Bank',
                    'No Rekening',
                    'Atas Nama',
                    'Gaji Pokok',
                ];

                foreach ($fixedAllowanceNames as $allowanceName) {
                    $headers[] = str_starts_with(strtolower($allowanceName), 'tunjangan')
                        ? $allowanceName
                        : 'Tunjangan '.$allowanceName;
                }

                $headers[] = 'Total Tunjangan Diterima';
                $headers[] = 'Tunjangan Tidak Tetap';
                $headers[] = 'Jam Lembur';
                $headers[] = 'Uang Lembur';
                $headers[] = 'Bonus';
                $headers[] = 'Total Tunjangan';
                $headers[] = 'Potongan PPh 21';
                $headers[] = 'Iuran BPJS TK';
                $headers[] = 'Iuran BPJS Kesehatan';
                $headers[] = 'Iuran Asuransi Swasta';
                $headers[] = 'Potongan Kasbon';
                $headers[] = 'Denda Keterlambatan';
                $headers[] = 'Potongan Kehadiran';
                $headers[] = 'Potongan Unpaid Leave';
                $headers[] = 'Potongan Lainnya';
                $headers[] = 'Total Potongan';
                $headers[] = 'Gaji Bersih';
                $headers[] = 'Benefit - BPJS TK Perusahaan';
                $headers[] = 'Benefit - BPJS Kes Perusahaan';
                $headers[] = 'Benefit - Tunjangan PPh 21';

                $totalCols = count($headers);
                $lastColLetter = Coordinate::stringFromColumnIndex($totalCols);

                // Baris 1: TOTAL DI ATAS HEADER
                $sheet->setCellValue('A1', 'TOTAL');

                // Isi SUM untuk setiap kolom nominal (mulai kolom 14 = Gaji Pokok hingga kolom terakhir)
                for ($colIdx = 14; $colIdx <= $totalCols; $colIdx++) {
                    $colLetter = Coordinate::stringFromColumnIndex($colIdx);
                    $sheet->setCellValue("{$colLetter}1", "=SUM({$colLetter}3:{$colLetter}{$lastDataRow})");
                }

                $sheet->getStyle("A1:{$lastColLetter}1")->getFont()->setBold(true);
                $sheet->getStyle("A1:{$lastColLetter}1")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFE2E8F0');
                $sheet->getStyle("N1:{$lastColLetter}1")->getNumberFormat()->setFormatCode('#,##0');

                // Baris 2: TABLE HEADERS
                foreach ($headers as $colIdx => $header) {
                    $colLetter = Coordinate::stringFromColumnIndex($colIdx + 1);
                    $sheet->setCellValue("{$colLetter}2", $header);
                }
                $sheet->getStyle("A2:{$lastColLetter}2")->getFont()->setBold(true);
                $sheet->getStyle("A2:{$lastColLetter}2")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF1F5F9');

                // Baris 3..N: DATA ROWS
                $currentRow = 3;
                $no = 1;
                foreach ($items as $item) {
                    $employee = $item->employee;
                    $bank = $employee?->bankAccounts->first();
                    $bpjsTkCompany = round((float) $item->bpjs_jkk_company + (float) $item->bpjs_jkm_company + (float) $item->bpjs_jht_company + (float) $item->bpjs_jp_company, 2);
                    $bpjsTkEmployee = round((float) $item->bpjs_jht_employee + (float) $item->bpjs_jp_employee, 2);
                    $employeePph21 = $item->pph21_method === 'gross_up' ? 0.0 : (float) $item->pph21_deduction;
                    $allowanceBreakdown = $item->allowance_breakdown ?? [];

                    $colNum = 1;
                    $sheet->setCellValue(Coordinate::stringFromColumnIndex($colNum++)."{$currentRow}", $no++);
                    $sheet->setCellValueExplicit(Coordinate::stringFromColumnIndex($colNum++)."{$currentRow}", (string) ($employee?->employee_code ?? ''), DataType::TYPE_STRING);
                    $sheet->setCellValue(Coordinate::stringFromColumnIndex($colNum++)."{$currentRow}", $employee?->full_name ?? '-');
                    $sheet->setCellValueExplicit(Coordinate::stringFromColumnIndex($colNum++)."{$currentRow}", (string) ($employee?->ktp_number ?? '-'), DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit(Coordinate::stringFromColumnIndex($colNum++)."{$currentRow}", (string) ($employee?->npwp_number ?? '-'), DataType::TYPE_STRING);
                    $sheet->setCellValue(Coordinate::stringFromColumnIndex($colNum++)."{$currentRow}", $employee?->ptkp_category ?? '-');
                    $sheet->setCellValue(Coordinate::stringFromColumnIndex($colNum++)."{$currentRow}", $employee?->subCompany?->name ?? 'Internal');
                    $sheet->setCellValue(Coordinate::stringFromColumnIndex($colNum++)."{$currentRow}", $employee?->division?->name ?? '-');
                    $sheet->setCellValue(Coordinate::stringFromColumnIndex($colNum++)."{$currentRow}", $employee?->position?->name ?? '-');
                    $sheet->setCellValue(Coordinate::stringFromColumnIndex($colNum++)."{$currentRow}", $employee?->employment_status ?? '-');
                    $sheet->setCellValue(Coordinate::stringFromColumnIndex($colNum++)."{$currentRow}", strtoupper($bank?->bank_name ?? ''));
                    $sheet->setCellValueExplicit(Coordinate::stringFromColumnIndex($colNum++)."{$currentRow}", (string) ($bank?->account_number ?? ''), DataType::TYPE_STRING);
                    $sheet->setCellValue(Coordinate::stringFromColumnIndex($colNum++)."{$currentRow}", $bank?->account_holder_name ?? '');
                    $sheet->setCellValue(Coordinate::stringFromColumnIndex($colNum++)."{$currentRow}", (int) round((float) $item->base_salary));

                    foreach ($fixedAllowanceNames as $allowanceName) {
                        $sheet->setCellValue(Coordinate::stringFromColumnIndex($colNum++)."{$currentRow}", (int) round((float) ($allowanceBreakdown[$allowanceName] ?? 0)));
                    }

                    $fixedAllowancesTotal = (float) collect($allowanceBreakdown)->sum();
                    if ($fixedAllowancesTotal == 0 && (float) $item->allowances_total > 0) {
                        $fixedAllowancesTotal = max(0, (float) $item->allowances_total - (float) collect($item->variable_allowance_breakdown ?? [])->sum() - (float) collect($item->bonus_breakdown ?? [])->sum());
                    }
                    $variableAllowancesTotal = (float) collect($item->variable_allowance_breakdown ?? [])->sum();
                    $bonusTotal = (float) collect($item->bonus_breakdown ?? [])->sum();
                    $overtimeHours = (float) $item->overtime_hours;
                    $overtimePay = (float) $item->overtime_pay;
                    $totalTunjangan = round($fixedAllowancesTotal + $variableAllowancesTotal + $overtimePay + $bonusTotal, 2);

                    $sheet->setCellValue(Coordinate::stringFromColumnIndex($colNum++)."{$currentRow}", (int) round($fixedAllowancesTotal));
                    $sheet->setCellValue(Coordinate::stringFromColumnIndex($colNum++)."{$currentRow}", (int) round($variableAllowancesTotal));
                    $sheet->setCellValue(Coordinate::stringFromColumnIndex($colNum++)."{$currentRow}", (float) $overtimeHours);
                    $sheet->setCellValue(Coordinate::stringFromColumnIndex($colNum++)."{$currentRow}", (int) round($overtimePay));
                    $sheet->setCellValue(Coordinate::stringFromColumnIndex($colNum++)."{$currentRow}", (int) round($bonusTotal));
                    $sheet->setCellValue(Coordinate::stringFromColumnIndex($colNum++)."{$currentRow}", (int) round($totalTunjangan));

                    // Potongan
                    $sheet->setCellValue(Coordinate::stringFromColumnIndex($colNum++)."{$currentRow}", (int) round($employeePph21));
                    $sheet->setCellValue(Coordinate::stringFromColumnIndex($colNum++)."{$currentRow}", (int) round((float) $bpjsTkEmployee));
                    $sheet->setCellValue(Coordinate::stringFromColumnIndex($colNum++)."{$currentRow}", (int) round((float) $item->bpjs_kesehatan_employee));
                    $sheet->setCellValue(Coordinate::stringFromColumnIndex($colNum++)."{$currentRow}", (int) round((float) $item->private_insurance_nominal));
                    $sheet->setCellValue(Coordinate::stringFromColumnIndex($colNum++)."{$currentRow}", (int) round((float) $item->kasbon_deduction));
                    [$itemLate, $itemAttendance] = $this->splitDenda($item);
                    $sheet->setCellValue(Coordinate::stringFromColumnIndex($colNum++)."{$currentRow}", (int) round($itemLate));
                    $sheet->setCellValue(Coordinate::stringFromColumnIndex($colNum++)."{$currentRow}", (int) round($itemAttendance));
                    $sheet->setCellValue(Coordinate::stringFromColumnIndex($colNum++)."{$currentRow}", (int) round((float) $item->unpaid_leave_deduction));
                    $sheet->setCellValue(Coordinate::stringFromColumnIndex($colNum++)."{$currentRow}", (int) round((float) ($item->manual_deduction_total ?? 0)));
                    $sheet->setCellValue(Coordinate::stringFromColumnIndex($colNum++)."{$currentRow}", (int) round((float) $item->deductions_total));
                    $sheet->setCellValue(Coordinate::stringFromColumnIndex($colNum++)."{$currentRow}", (int) round((float) $item->net_salary));

                    // Benefit (Paling kanan setelah take home pay/netto)
                    $sheet->setCellValue(Coordinate::stringFromColumnIndex($colNum++)."{$currentRow}", (int) round((float) $bpjsTkCompany));
                    $sheet->setCellValue(Coordinate::stringFromColumnIndex($colNum++)."{$currentRow}", (int) round((float) $item->bpjs_kesehatan_company));
                    $sheet->setCellValue(Coordinate::stringFromColumnIndex($colNum++)."{$currentRow}", (int) round((float) $item->pph21_allowance));

                    $sheet->getStyle("N{$currentRow}:{$lastColLetter}{$currentRow}")->getNumberFormat()->setFormatCode('#,##0');
                    $currentRow++;
                }

                for ($col = 1; $col <= $totalCols; $col++) {
                    $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($col))->setAutoSize(true);
                }
            }

            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Export transfer format Mandiri (CSV semicolon).
     */
    public function exportMandiri(PayrollRun $payrollRun, Request $request): StreamedResponse
    {
        $ownerId = $request->user()->accountOwnerId();
        abort_if((int) $payrollRun->user_id !== $ownerId, 403);
        abort_unless(
            $payrollRun->is_saved || $payrollRun->is_locked || $payrollRun->isReleased(),
            422,
            'Kunci atau release payroll terlebih dahulu.',
        );

        $payrollRun->loadMissing([
            'items.employee:id,employee_code,first_name,last_name,sub_company_id',
            'items.employee.bankAccounts' => fn ($q) => $q->where('is_primary', true)->limit(1),
        ]);

        $subCompanyId = $request->integer('sub_company_id') ?: null;
        $items = $payrollRun->items
            ->when($subCompanyId !== null, fn ($collection) => $collection->filter(
                fn ($item) => (int) ($item->employee?->sub_company_id ?? 0) === (int) $subCompanyId
            ))
            ->values();

        $period = Carbon::createFromFormat('Y-m-d', $payrollRun->period.'-01')->locale('id')->translatedFormat('F Y');
        $filename = 'transfer_mandiri_'.$payrollRun->period.'_'.$payrollRun->code.'.csv';

        return response()->streamDownload(function () use ($items, $period): void {
            $out = fopen('php://output', 'wb');
            // BOM untuk Excel compatibility
            fwrite($out, "\xEF\xBB\xBF");
            // Header Mandiri - format semicolon
            fputcsv($out, ['No', 'Nama Penerima', 'No Rekening', 'Kode Bank', 'Nominal', 'Keterangan'], ';');

            $no = 1;
            foreach ($items as $item) {
                $employee = $item->employee;
                $bank = $employee?->bankAccounts->first();
                fputcsv($out, [
                    $no++,
                    $employee?->full_name ?? '-',
                    $bank?->account_number ?? '',
                    strtoupper($bank?->bank_name ?? ''),
                    (int) round((float) $item->net_salary),
                    'GAJI '.$period,
                ], ';');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function normalizePayrollItemInput(Request $request): void
    {
        $currencyFields = [
            'base_salary',
            'allowances_total',
            'overtime_hours',
            'overtime_pay',
            'pph21_rate',
            'pph21_allowance',
            'pph21_deduction',
            'pph21_company_borne',
            'kasbon_deduction',
            'denda_deduction',
        ];

        $normalized = [];

        foreach ($currencyFields as $field) {
            if (! $request->has($field)) {
                continue;
            }

            $normalized[$field] = $this->normalizeAmount($request->input($field), $field === 'overtime_hours');
            if ($field === 'pph21_deduction' && str_starts_with(trim((string) $request->input($field)), '-') && $normalized[$field] !== null) {
                $normalized[$field] = '-'.$normalized[$field];
            }
        }

        $request->merge($normalized);
    }

    private function normalizeCompensationRows(Request $request, string $key): void
    {
        if (! $request->has($key)) {
            return;
        }

        $rows = collect($request->input($key, []))
            ->map(function (mixed $row): mixed {
                if (! is_array($row)) {
                    return $row;
                }

                $row['amount'] = preg_replace('/[^\d]/', '', (string) ($row['amount'] ?? ''));

                return $row;
            })
            ->all();

        $request->merge([$key => $rows]);
    }

    /**
     * @param  array<int|string, mixed>  $rows
     * @return array<string, float>
     */
    private function compensationBreakdown(array $rows): array
    {
        $breakdown = [];

        foreach ($rows as $key => $row) {
            $name = is_array($row) ? trim((string) ($row['name'] ?? '')) : (string) $key;
            $amount = is_array($row) ? (float) ($row['amount'] ?? 0) : (float) $row;

            $breakdown[$name] = round(($breakdown[$name] ?? 0) + $amount, 2);
        }

        return $breakdown;
    }

    private function normalizeAmount(mixed $value, bool $allowDecimal = false): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $normalized = $allowDecimal
            ? preg_replace('/[^\d.]/', '', str_replace(',', '.', (string) $value))
            : preg_replace('/[^\d]/', '', (string) $value);

        return $normalized === '' ? null : $normalized;
    }

    private function refreshPayrollRunTotals(PayrollRun $payrollRun): void
    {
        $payrollRun->load('items');

        $payrollRun->update([
            'employees_count' => $payrollRun->items->count(),
            'total_base_salary' => round((float) $payrollRun->items->sum('base_salary'), 2),
            'total_allowances' => round((float) $payrollRun->items->sum('allowances_total'), 2),
            'total_deductions' => round((float) $payrollRun->items->sum('deductions_total'), 2),
            'total_net_salary' => round((float) $payrollRun->items->sum('net_salary'), 2),
        ]);
    }

    /**
     * Export transfer format BCA (CSV comma).
     */
    public function exportBca(PayrollRun $payrollRun, Request $request): StreamedResponse
    {
        $ownerId = $request->user()->accountOwnerId();
        abort_if((int) $payrollRun->user_id !== $ownerId, 403);
        abort_unless(
            $payrollRun->is_saved || $payrollRun->is_locked || $payrollRun->isReleased(),
            422,
            'Kunci atau release payroll terlebih dahulu.',
        );

        $payrollRun->loadMissing([
            'items.employee:id,employee_code,first_name,last_name,sub_company_id',
            'items.employee.bankAccounts' => fn ($q) => $q->where('is_primary', true)->limit(1),
        ]);

        $subCompanyId = $request->integer('sub_company_id') ?: null;
        $items = $payrollRun->items
            ->when($subCompanyId !== null, fn ($collection) => $collection->filter(
                fn ($item) => (int) ($item->employee?->sub_company_id ?? 0) === (int) $subCompanyId
            ))
            ->values();

        $period = Carbon::createFromFormat('Y-m-d', $payrollRun->period.'-01')->locale('id')->translatedFormat('F Y');
        $filename = 'transfer_bca_'.$payrollRun->period.'_'.$payrollRun->code.'.csv';

        return response()->streamDownload(function () use ($items, $period): void {
            $out = fopen('php://output', 'wb');
            fwrite($out, "\xEF\xBB\xBF");
            // Header BCA - format comma, quoted
            fputcsv($out, ['NAMA PENERIMA', 'NO REKENING', 'NOMINAL', 'BERITA TRANSFER']);

            foreach ($items as $item) {
                $employee = $item->employee;
                $bank = $employee?->bankAccounts->first();
                fputcsv($out, [
                    strtoupper($employee?->full_name ?? '-'),
                    $bank?->account_number ?? '',
                    (int) round((float) $item->net_salary),
                    'GAJI '.strtoupper($period),
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function sendPayslips(PayrollRun $payrollRun, Request $request): RedirectResponse
    {
        if (! $payrollRun->is_saved && ! $payrollRun->isReleased()) {
            return back()->with('error', 'Simpan atau rilis payroll terlebih dahulu sebelum mengirim payslip via email.');
        }

        $payrollRun->loadMissing([
            'items.employee:id,employee_code,first_name,last_name,email,phone,division_id,position_id',
            'items.employee.division:id,name',
            'items.employee.position:id,name',
        ]);

        if ($payrollRun->items->isEmpty()) {
            return back()->with('error', 'Tidak ada item payroll yang bisa dikirim.');
        }

        $ownerId = $request->user()->accountOwnerId();
        $queued = 0;
        $skipped = 0;

        foreach ($payrollRun->items as $item) {
            $email = trim((string) ($item->employee?->email ?? ''));

            if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $skipped++;

                continue;
            }

            SendPayslipToEmail::dispatch($item->id, $ownerId)
                ->delay(now()->addSeconds(intdiv($queued, 10) * 60));

            $queued++;
        }

        $message = sprintf(
            'Payslip masuk queue pengiriman email untuk %d karyawan. %d dilewati karena alamat email tidak valid.',
            $queued,
            $skipped,
        );

        return back()->with($queued > 0 ? 'success' : 'error', $message);
    }

    public function downloadPayslip(PayrollRun $payrollRun, PayrollItem $payrollItem, Request $request, PayslipPdfService $payslipPdfService): HttpResponse
    {
        $ownerId = $request->user()->accountOwnerId();
        abort_unless((int) $payrollRun->user_id === $ownerId && (int) $payrollItem->user_id === $ownerId, 403);
        abort_unless((int) $payrollItem->payroll_run_id === (int) $payrollRun->id, 404);
        abort_unless($payrollRun->isReleased() || $payrollRun->is_saved, 422, 'Slip gaji hanya dapat diunduh setelah payroll dirilis.');

        return $payslipPdfService->download($payrollRun, $payrollItem, $ownerId);
    }

    public function sendPayslip(PayrollRun $payrollRun, PayrollItem $payrollItem, Request $request): RedirectResponse
    {
        if (! $payrollRun->is_saved && ! $payrollRun->isReleased()) {
            return back()->with('error', 'Simpan atau rilis payroll terlebih dahulu sebelum mengirim payslip via email.');
        }

        abort_unless((int) $payrollItem->payroll_run_id === (int) $payrollRun->id, 404);

        $payrollItem->loadMissing('employee:id,employee_code,first_name,last_name,email');

        $email = trim((string) ($payrollItem->employee?->email ?? ''));
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return back()->with('error', 'Alamat email karyawan tidak valid.');
        }

        SendPayslipToEmail::dispatch($payrollItem->id, $request->user()->accountOwnerId());

        return back()->with('success', 'Payslip karyawan masuk queue pengiriman email.');
    }

    /**
     * Split denda into late deduction (Denda Keterlambatan) and attendance deduction (Potongan Kehadiran).
     *
     * @return array{0: float, 1: float} [late_deduction, attendance_deduction]
     */
    private function splitDenda(PayrollItem $item): array
    {
        $breakdown = $item->denda_breakdown ?? [];
        $lateDeduction = 0.0;
        $attendanceDeduction = 0.0;

        if (! empty($breakdown)) {
            foreach ($breakdown as $entry) {
                if (! empty($entry['is_reverted'])) {
                    continue;
                }

                $amount = (float) ($entry['amount'] ?? 0);
                $type = (string) ($entry['type'] ?? '');
                $desc = strtolower((string) ($entry['description'] ?? ''));
                $title = strtolower((string) ($entry['title'] ?? ''));
                $isHalfDay = ! empty($entry['is_half_day']) || str_contains($desc, 'setengah hari') || str_contains($title, 'setengah hari');

                if ($type === 'unrecorded_cutoff' || ($type === 'late_attendance' && $isHalfDay)) {
                    $attendanceDeduction += $amount;
                } else {
                    $lateDeduction += $amount;
                }
            }
        } else {
            $lateDeduction = (float) $item->denda_deduction;
            $attendanceDeduction = 0.0;
        }

        return [round($lateDeduction, 2), round($attendanceDeduction, 2)];
    }
}
