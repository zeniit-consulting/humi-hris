<?php

namespace App\Http\Controllers\Hris;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeLeaveBalance;
use App\Models\User;
use App\Services\LeaveBalanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class LeaveBalanceController extends Controller
{
    public function __construct(private readonly LeaveBalanceService $balanceService) {}

    /**
     * Display leave balance summary for all employees.
     */
    public function index(Request $request): InertiaResponse
    {
        $ownerId = $request->user()->accountOwnerId();

        $validated = $request->validate([
            'year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'leave_type' => ['nullable', 'string'],
            'employee_id' => ['nullable', 'integer'],
        ]);

        $year = (int) ($validated['year'] ?? now()->year);
        $leaveType = $validated['leave_type'] ?? 'annual';
        $visibleEmployees = Employee::query()
            ->where('user_id', $ownerId)
            ->where('is_active', true)
            ->where('employment_status', '!=', 'resigned')
            ->orderBy('first_name')
            ->get(['id', 'employee_code', 'first_name', 'last_name']);
        $visibleEmployeeIds = $visibleEmployees->pluck('id');
        $employeeFilter = $validated['employee_id'] ?? null;

        abort_if(
            $employeeFilter !== null && ! $visibleEmployeeIds->contains((int) $employeeFilter),
            404
        );

        $filters = [
            'year' => $year,
            'leave_type' => $leaveType,
            'employee_id' => $employeeFilter ?? '',
        ];

        $owner = $request->user()->accountOwnerId() === $request->user()->id
            ? $request->user()
            : User::find($ownerId);

        $policy = $this->balanceService->getPolicy($owner, $leaveType);

        $balancesByEmployeeId = $this->balanceService->getBalanceSummary($owner, $year, $leaveType)
            ->whereIn('employee_id', $visibleEmployeeIds)
            ->keyBy('employee_id');

        $balances = $visibleEmployees
            ->when($employeeFilter !== null, fn ($col) => $col->where('id', (int) $employeeFilter))
            ->map(function (Employee $employee) use ($balancesByEmployeeId, $policy) {
                /** @var EmployeeLeaveBalance|null $balance */
                $balance = $balancesByEmployeeId->get($employee->id);
                $effectivePolicyType = $policy ? $policy->effectivePolicyFor($employee)->policy_type : 'annual';
                $policyType = $balance?->policy_type ?? $effectivePolicyType;
                $totalQuota = $balance?->total_quota ?? (float) ($policy?->yearly_days ?? 12);

                return [
                    'id' => $balance?->id,
                    'employee_id' => $employee->id,
                    'employee_label' => $employee->employee_code.' - '.$employee->full_name,
                    'employment_type' => $employee->employment_type,
                    'base_salary' => (float) ($employee->base_salary ?? 0),
                    'policy_type' => $policyType,
                    'period_start' => $balance?->period_start?->format('Y-m-d'),
                    'period_end' => $balance?->period_end?->format('Y-m-d'),
                    'total_quota' => $totalQuota,
                    'accrued_days' => $balance?->accrued_days ?? 0,
                    'used_days' => $balance?->used_days ?? 0,
                    'adjusted_days' => $balance?->adjusted_days ?? 0,
                    'remaining_balance' => $balance?->remainingBalance() ?? 0,
                    'has_balance' => $balance !== null,
                ];
            })
            ->values();

        $employees = $visibleEmployees
            ->map(fn (Employee $e) => [
                'id' => $e->id,
                'label' => $e->employee_code.' - '.$e->full_name,
            ]);

        return Inertia::render('hris/leaves/balances', [
            'balances' => $balances,
            'employees' => $employees,
            'policy' => $policy ? [
                'id' => $policy->id,
                'leave_type' => $policy->leave_type,
                'policy_type' => $policy->policy_type,
                'policy_type_by_employment_type' => $policy->policy_type_by_employment_type ?? [],
                'yearly_days' => $policy->yearly_days,
                'pkwtt_conversion_bonus_days' => (float) ($policy->pkwtt_conversion_bonus_days ?? 0),
                'waiting_period_months' => $policy->waiting_period_months,
                'max_days_per_request' => $policy->max_days_per_request,
                'min_notice_days' => $policy->min_notice_days,
                'approval_levels' => $policy->approval_levels,
                'is_active' => $policy->is_active,
            ] : null,
            'year' => $year,
            'leave_type' => $leaveType,
            'filters' => $filters,
        ]);
    }

    /**
     * Initialize leave balances for all active employees.
     */
    public function initialize(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'leave_type' => ['required', 'string', 'max:30'],
            'force_all' => ['nullable', 'boolean'],
        ]);

        $owner = User::find($request->user()->accountOwnerId());
        $forceAll = (bool) ($validated['force_all'] ?? false);

        $count = $this->balanceService->initializeBalancesForAll(
            $owner,
            $validated['leave_type'],
            (int) $validated['year'],
            $this->visibleEmployeeIdsFor($request),
            $forceAll
        );

        $message = $forceAll
            ? "Metode dan saldo cuti berhasil diterapkan untuk {$count} karyawan di tahun {$validated['year']}."
            : "Saldo cuti berhasil diinisialisasi untuk {$count} karyawan.";

        return back()->with('success', $message);
    }

    /**
     * Run manual monthly accrual.
     */
    public function accrue(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'leave_type' => ['required', 'string', 'max:30'],
        ]);

        $owner = User::find($request->user()->accountOwnerId());

        $count = $this->balanceService->accrueMonthly(
            $owner,
            $validated['leave_type'],
            $this->visibleEmployeeIdsFor($request)
        );

        return back()->with('success', "Akrual bulanan berhasil dijalankan untuk {$count} karyawan.");
    }

    /**
     * Manual balance adjustment for a single employee.
     */
    public function adjust(Request $request, Employee $employee): RedirectResponse
    {
        abort_if($employee->user_id !== $request->user()->accountOwnerId(), 404);

        $validated = $request->validate([
            'leave_type' => ['required', 'string', 'max:30'],
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'amount' => ['required', 'numeric', 'min:0'],
            'description' => ['required', 'string', 'max:255'],
        ]);

        $this->balanceService->setBalance(
            $employee,
            $validated['leave_type'],
            (int) $validated['year'],
            (float) $validated['amount'],
            $validated['description']
        );

        return back()->with('success', 'Penyesuaian saldo cuti berhasil disimpan.');
    }

    /**
     * Encash employee leave balance days into cash (optionally adding a payroll allowance).
     */
    public function encash(Request $request, Employee $employee): RedirectResponse
    {
        abort_if($employee->user_id !== $request->user()->accountOwnerId(), 404);

        $validated = $request->validate([
            'leave_type' => ['required', 'string', 'max:30'],
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'days' => ['required', 'numeric', 'gt:0', 'max:365'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'add_to_payroll' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $result = $this->balanceService->encashBalance(
            employee: $employee,
            leaveType: $validated['leave_type'],
            year: (int) $validated['year'],
            days: (float) $validated['days'],
            manualAmount: isset($validated['amount']) ? (float) $validated['amount'] : null,
            addToPayroll: $request->boolean('add_to_payroll', true),
            notes: $validated['notes'] ?? null,
        );

        return back()->with(
            'success',
            sprintf(
                'Pencairan %s hari cuti (Rp %s) berhasil dicatat. Sisa cuti: %s hari.',
                rtrim(rtrim(number_format($result['days'], 2, '.', ''), '0'), '.'),
                number_format($result['amount'], 0, ',', '.'),
                rtrim(rtrim(number_format($result['remaining_after'], 2, '.', ''), '0'), '.'),
            ),
        );
    }

    /**
     * Display leave transaction ledger for a single employee.
     */
    public function ledger(Request $request, Employee $employee): InertiaResponse
    {
        $ownerId = $request->user()->accountOwnerId();

        abort_if($employee->user_id !== $ownerId, 404);

        $validated = $request->validate([
            'year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'leave_type' => ['nullable', 'string'],
        ]);

        $year = (int) ($validated['year'] ?? now()->year);
        $leaveType = $validated['leave_type'] ?? 'annual';

        $owner = User::find($ownerId);

        $transactions = $this->balanceService->getLedger($employee, $year, $leaveType)
            ->map(fn ($tx) => [
                'id' => $tx->id,
                'amount' => $tx->amount,
                'type' => $tx->type,
                'description' => $tx->description,
                'balance_after' => $tx->balance_after,
                'effective_date' => $tx->effective_date->format('Y-m-d'),
                'leave_request_id' => $tx->leave_request_id,
            ]);

        $balance = EmployeeLeaveBalance::withoutGlobalScopes()
            ->where('employee_id', $employee->id)
            ->where('leave_type', $leaveType)
            ->where('year', $year)
            ->first();

        return Inertia::render('hris/leaves/ledger', [
            'transactions' => $transactions,
            'employee' => [
                'id' => $employee->id,
                'label' => $employee->employee_code.' - '.$employee->full_name,
            ],
            'balance' => $balance ? [
                'policy_type' => $balance->policy_type,
                'period_start' => $balance->period_start?->format('Y-m-d'),
                'period_end' => $balance->period_end?->format('Y-m-d'),
                'total_quota' => $balance->total_quota,
                'accrued_days' => $balance->accrued_days,
                'used_days' => $balance->used_days,
                'adjusted_days' => $balance->adjusted_days,
                'remaining_balance' => $balance->remainingBalance(),
            ] : null,
            'year' => $year,
            'leave_type' => $leaveType,
        ]);
    }

    private function visibleEmployeeIdsFor(Request $request): ?array
    {
        if (! $request->user()->parent_user_id) {
            return null;
        }

        return Employee::query()
            ->where('user_id', $request->user()->accountOwnerId())
            ->where('is_active', true)
            ->where('employment_status', '!=', 'resigned')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }
}
