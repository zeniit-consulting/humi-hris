<?php

namespace App\Http\Controllers\Hris;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hris\StorePayrollKasbonRequest;
use App\Http\Requests\Hris\UpdatePayrollKasbonRequest;
use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\EmployeeDeduction;
use App\Services\KasbonService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class KasbonController extends Controller
{
    public function __construct(private readonly KasbonService $kasbonService) {}

    /**
     * Display kasbon management page.
     */
    public function index(Request $request): Response
    {
        $ownerId = $request->user()->accountOwnerId();
        $validated = $request->validate([
            'period' => ['nullable', 'date_format:Y-m'],
        ]);

        $period = $validated['period'] ?? now()->format('Y-m');
        $start = Carbon::createFromFormat('Y-m-d', $period.'-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $kasbons = EmployeeDeduction::query()
            ->with([
                'employee:id,employee_code,first_name,last_name',
                'approver:id,name',
            ])
            ->where('type', 'kasbon')
            ->whereBetween('deduction_date', [$start->toDateString(), $end->toDateString()])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('deduction_date')
            ->orderByDesc('id')
            ->get();

        $usedByEmployee = $kasbons
            ->filter(fn (EmployeeDeduction $row): bool => ($row->status ?? 'approved') !== 'rejected')
            ->groupBy('employee_id')
            ->map(fn ($rows) => round((float) $rows->sum('amount'), 2));

        $policy = $this->kasbonService->policyForOwner($ownerId);

        $employeeOptions = Employee::query()
            ->select(['id', 'user_id', 'employee_code', 'first_name', 'last_name', 'base_salary', 'daily_wage', 'employment_type'])
            ->where('is_active', true)
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get()
            ->map(function (Employee $employee) use ($ownerId, $usedByEmployee): array {
                $used = (float) ($usedByEmployee->get($employee->id) ?? 0.0);
                $limit = $this->kasbonService->limitPayload($employee, $used, $ownerId);

                return [
                    'id' => $employee->id,
                    'label' => $employee->employee_code.' - '.$employee->full_name,
                    'salary_reference' => $limit['salary_reference'],
                    'limit_source' => $limit['limit_source'],
                    'company_saving_balance' => $limit['company_saving_balance'],
                    'max_amount' => $limit['max_amount'],
                    'used_amount' => $limit['used_amount'],
                    'available_amount' => $limit['available_amount'],
                ];
            })
            ->values();

        return Inertia::render('hris/kasbons/index', [
            'period' => $period,
            'kasbonSettings' => $policy,
            'kasbons' => $kasbons
                ->map(fn (EmployeeDeduction $deduction) => [
                    'id' => $deduction->id,
                    'employee_id' => $deduction->employee_id,
                    'employee_label' => $deduction->employee
                        ? $deduction->employee->employee_code.' - '.$deduction->employee->full_name
                        : '-',
                    'amount' => $deduction->amount,
                    'status' => $deduction->status ?? 'approved',
                    'approved_at' => $deduction->approved_at?->format('Y-m-d H:i'),
                    'approver_name' => $deduction->approver?->name,
                    'rejection_reason' => $deduction->rejection_reason,
                    'deduction_date' => $deduction->deduction_date?->format('Y-m-d'),
                    'notes' => $deduction->notes,
                    'installment_number' => (int) ($deduction->installment_number ?? 1),
                    'installment_count' => (int) ($deduction->installment_count ?? 1),
                    'total_amount' => $deduction->total_amount !== null ? (float) $deduction->total_amount : (float) $deduction->amount,
                ])
                ->values(),
            'employeeOptions' => $employeeOptions,
        ]);
    }

    /**
     * Store kasbon deduction (supports 1..N installments within salary cap policy).
     */
    public function store(StorePayrollKasbonRequest $request): RedirectResponse
    {
        $ownerId = $request->user()->accountOwnerId();
        $validated = $request->validated();
        $installments = (int) ($validated['installments'] ?? 1);
        $totalAmount = (float) $validated['amount'];
        $startPeriod = Carbon::parse($validated['deduction_date'])->format('Y-m');

        $employee = Employee::query()
            ->where('user_id', $ownerId)
            ->findOrFail($validated['employee_id']);

        $usedAmount = $this->kasbonService->usedAmountForPeriod($ownerId, $employee->id, $startPeriod);
        $limit = $this->kasbonService->limitPayload($employee, $usedAmount, $ownerId);

        if ($limit['limit_source'] === 'company_saving' && $totalAmount > $limit['available_amount']) {
            throw ValidationException::withMessages([
                'amount' => sprintf(
                    'Nominal kasbon melebihi saldo tabungan perusahaan (Saldo Rp %s, sisa limit periode ini Rp %s).',
                    number_format($limit['max_amount'], 0, ',', '.'),
                    number_format($limit['available_amount'], 0, ',', '.'),
                ),
            ]);
        }

        if ($limit['limit_source'] !== 'company_saving' && $limit['salary_reference'] > 0 && $totalAmount > $limit['available_amount']) {
            throw ValidationException::withMessages([
                'amount' => sprintf(
                    'Nominal kasbon melebihi batas maksimal (%s%% dari gaji = Rp %s, sisa limit periode ini Rp %s).',
                    rtrim(rtrim(number_format($limit['max_salary_percentage'], 2, ',', '.'), '0'), ','),
                    number_format($limit['max_amount'], 0, ',', '.'),
                    number_format($limit['available_amount'], 0, ',', '.'),
                ),
            ]);
        }

        $rows = $this->kasbonService->buildInstallmentRows(
            ownerId: $ownerId,
            employeeId: $employee->id,
            totalAmount: $totalAmount,
            installments: $installments,
            firstDeductionDate: $validated['deduction_date'],
            notes: $validated['notes'] ?? null,
        );

        DB::transaction(function () use ($rows, $request): void {
            foreach ($rows as $row) {
                $row['status'] = 'approved';
                $row['approved_by'] = $request->user()?->id;
                $row['approved_at'] = now();
                EmployeeDeduction::query()->create($row);
            }
        });

        $period = $validated['period'] ?? $startPeriod;

        return to_route('hris.kasbons.index', ['period' => $period]);
    }

    /**
     * Update kasbon deduction.
     */
    public function update(
        UpdatePayrollKasbonRequest $request,
        EmployeeDeduction $employeeDeduction
    ): RedirectResponse {
        abort_if($employeeDeduction->type !== 'kasbon', 404);

        $ownerId = $request->user()->accountOwnerId();
        $validated = $request->validated();
        $amount = (float) $validated['amount'];
        $targetPeriod = Carbon::parse($validated['deduction_date'])->format('Y-m');

        $employee = Employee::query()
            ->where('user_id', $ownerId)
            ->findOrFail($validated['employee_id']);

        $usedAmount = $this->kasbonService->usedAmountForPeriod(
            $ownerId,
            $employee->id,
            $targetPeriod,
            excludeDeductionId: $employeeDeduction->id,
        );
        $limit = $this->kasbonService->limitPayload($employee, $usedAmount, $ownerId);

        if ($limit['limit_source'] === 'company_saving' && $amount > $limit['available_amount']) {
            throw ValidationException::withMessages([
                'amount' => sprintf(
                    'Nominal kasbon melebihi saldo tabungan perusahaan (Saldo Rp %s, sisa limit periode ini Rp %s).',
                    number_format($limit['max_amount'], 0, ',', '.'),
                    number_format($limit['available_amount'], 0, ',', '.'),
                ),
            ]);
        }

        if ($limit['limit_source'] !== 'company_saving' && $limit['salary_reference'] > 0 && $amount > $limit['available_amount']) {
            throw ValidationException::withMessages([
                'amount' => sprintf(
                    'Nominal kasbon melebihi batas maksimal (%s%% dari gaji = Rp %s, sisa limit periode ini Rp %s).',
                    rtrim(rtrim(number_format($limit['max_salary_percentage'], 2, ',', '.'), '0'), ','),
                    number_format($limit['max_amount'], 0, ',', '.'),
                    number_format($limit['available_amount'], 0, ',', '.'),
                ),
            ]);
        }

        $employeeDeduction->update([
            'employee_id' => $validated['employee_id'],
            'type' => 'kasbon',
            'amount' => $amount,
            'deduction_date' => $validated['deduction_date'],
            'notes' => $validated['notes'] ?? null,
        ]);

        $period = $validated['period'] ?? $targetPeriod;

        return to_route('hris.kasbons.index', ['period' => $period]);
    }

    /**
     * Update kasbon policy settings (max % of salary and max installments).
     */
    public function updateSettings(Request $request): RedirectResponse
    {
        $ownerId = $request->user()->accountOwnerId();
        $validated = $request->validate([
            'kasbon_max_salary_percentage' => ['required', 'numeric', 'min:1'],
            'kasbon_limit_source' => ['nullable', 'string', 'in:salary_percentage,company_saving'],
            'kasbon_max_installments' => ['required', 'integer', 'min:1', 'max:60'],
            'period' => ['nullable', 'date_format:Y-m'],
        ]);

        $setting = CompanySetting::query()->firstOrCreate(
            ['user_id' => $ownerId],
            ['name' => 'Perusahaan'],
        );

        $requestedSource = $validated['kasbon_limit_source'] ?? ($setting->kasbon_limit_source ?? 'salary_percentage');
        $effectiveSource = ($requestedSource === 'company_saving' && (bool) ($setting->company_saving_enabled ?? false))
            ? 'company_saving'
            : 'salary_percentage';

        $setting->update([
            'kasbon_max_salary_percentage' => (float) $validated['kasbon_max_salary_percentage'],
            'kasbon_limit_source' => $effectiveSource,
            'kasbon_max_installments' => (int) $validated['kasbon_max_installments'],
        ]);

        return to_route('hris.kasbons.index', [
            'period' => $validated['period'] ?? now()->format('Y-m'),
        ])->with('success', 'Pengaturan batas & cicilan kasbon berhasil diperbarui.');
    }

    /**
     * Approve a pending kasbon request (including all installments in the same group).
     */
    public function approve(Request $request, EmployeeDeduction $employeeDeduction): RedirectResponse
    {
        abort_if($employeeDeduction->type !== 'kasbon', 404);
        abort_unless((int) $employeeDeduction->user_id === $request->user()->accountOwnerId(), 403);

        $query = EmployeeDeduction::query()
            ->where('user_id', $employeeDeduction->user_id)
            ->where('type', 'kasbon');

        if ($employeeDeduction->installment_group_id) {
            $query->where('installment_group_id', $employeeDeduction->installment_group_id);
        } else {
            $query->whereKey($employeeDeduction->id);
        }

        $query->update([
            'status' => 'approved',
            'approved_by' => $request->user()?->id,
            'approved_at' => now(),
            'rejection_reason' => null,
        ]);

        return back()->with('success', 'Pengajuan kasbon berhasil disetujui dan akan dipotong pada payroll.');
    }

    /**
     * Reject a pending kasbon request (including all installments in the same group).
     */
    public function reject(Request $request, EmployeeDeduction $employeeDeduction): RedirectResponse
    {
        abort_if($employeeDeduction->type !== 'kasbon', 404);
        abort_unless((int) $employeeDeduction->user_id === $request->user()->accountOwnerId(), 403);

        $validated = $request->validate([
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $query = EmployeeDeduction::query()
            ->where('user_id', $employeeDeduction->user_id)
            ->where('type', 'kasbon');

        if ($employeeDeduction->installment_group_id) {
            $query->where('installment_group_id', $employeeDeduction->installment_group_id);
        } else {
            $query->whereKey($employeeDeduction->id);
        }

        $query->update([
            'status' => 'rejected',
            'approved_by' => $request->user()?->id,
            'approved_at' => now(),
            'rejection_reason' => $validated['rejection_reason'] ?? null,
        ]);

        return back()->with('success', 'Pengajuan kasbon ditolak.');
    }

    /**
     * Delete kasbon deduction.
     */
    public function destroy(EmployeeDeduction $employeeDeduction, Request $request): RedirectResponse
    {
        abort_if($employeeDeduction->type !== 'kasbon', 404);

        $validated = $request->validate([
            'period' => ['nullable', 'date_format:Y-m'],
        ]);

        $period = $validated['period']
            ?? $employeeDeduction->deduction_date?->format('Y-m')
            ?? now()->format('Y-m');

        $employeeDeduction->delete();

        return to_route('hris.kasbons.index', ['period' => $period]);
    }
}
