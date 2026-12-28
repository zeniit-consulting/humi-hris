<?php

namespace App\Http\Controllers\Api\Mobile\V1;

use App\Http\Controllers\Api\Concerns\InteractsWithMobileApiResponse;
use App\Http\Controllers\Api\Mobile\V1\Concerns\InteractsWithSelfService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Hris\StorePayrollKasbonRequest;
use App\Http\Requests\Hris\UpdatePayrollKasbonRequest;
use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\EmployeeDeduction;
use App\Models\PayrollItem;
use App\Models\User;
use App\Services\KasbonService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class KasbonController extends Controller
{
    use InteractsWithMobileApiResponse, InteractsWithSelfService;

    public function index(Request $request): JsonResponse
    {
        $this->guardPortalKasbon($request);
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validate([
            'period' => ['nullable', 'date_format:Y-m'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $period = $validated['period'] ?? now()->format('Y-m');
        $start = Carbon::createFromFormat('Y-m-d', $period.'-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $employee = $this->isSelfServiceUser($user)
            ? $this->resolveRequiredSelfServiceEmployee($user)
            : null;

        $periodQuery = EmployeeDeduction::query()
            ->where('type', 'kasbon')
            ->whereBetween('deduction_date', [$start->toDateString(), $end->toDateString()])
            ->when($employee, fn ($builder) => $builder->where('employee_id', $employee->id));

        $totalAmount = (clone $periodQuery)
            ->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'rejected'))
            ->sum('amount');
        $limit = $employee ? $this->kasbonLimitPayload($employee, (float) $totalAmount) : null;

        $query = EmployeeDeduction::query()
            ->with('employee:id,employee_code,first_name,last_name')
            ->where('type', 'kasbon')
            ->when($employee, fn ($builder) => $builder->where('employee_id', $employee->id))
            ->when(
                $employee,
                fn ($builder) => $builder->where(function ($q) use ($start, $end): void {
                    $q->whereBetween('deduction_date', [$start->toDateString(), $end->toDateString()])
                        ->orWhereNull('status')
                        ->orWhere('status', 'approved')
                        ->orWhere('installment_count', '>', 1);
                }),
                fn ($builder) => $builder->whereBetween('deduction_date', [$start->toDateString(), $end->toDateString()]),
            )
            ->orderByDesc('deduction_date')
            ->orderByDesc('id');

        $balance = null;
        $payrollHistory = [];
        $paidPeriodsByEmployee = [];
        if ($employee) {
            $totalApproved = (float) EmployeeDeduction::query()
                ->where('employee_id', $employee->id)
                ->where('type', 'kasbon')
                ->where(fn ($q) => $q->whereNull('status')->orWhere('status', 'approved'))
                ->sum('amount');

            $totalPending = (float) EmployeeDeduction::query()
                ->where('employee_id', $employee->id)
                ->where('type', 'kasbon')
                ->where('status', 'pending')
                ->sum('amount');

            $deductedItems = PayrollItem::query()
                ->with('payrollRun:id,period,code,status,is_saved')
                ->where('employee_id', $employee->id)
                ->where('kasbon_deduction', '>', 0)
                ->whereHas('payrollRun', fn ($q) => $q->released())
                ->orderByDesc('id')
                ->get(['id', 'payroll_run_id', 'kasbon_deduction']);

            foreach ($deductedItems as $deductedItem) {
                $itemPeriod = (string) ($deductedItem->payrollRun?->period ?? '');
                if ($itemPeriod !== '') {
                    $paidPeriodsByEmployee[$employee->id][$itemPeriod] = true;
                }
            }

            $totalDeducted = (float) $deductedItems->sum('kasbon_deduction');

            $balance = [
                'total_approved' => round($totalApproved, 2),
                'total_pending' => round($totalPending, 2),
                'total_deducted' => round($totalDeducted, 2),
                'remaining_balance' => round(max(0.0, $totalApproved - $totalDeducted), 2),
            ];

            $payrollHistory = $deductedItems
                ->map(fn (PayrollItem $item): array => [
                    'id' => $item->id,
                    'period' => (string) ($item->payrollRun?->period ?? '-'),
                    'code' => (string) ($item->payrollRun?->code ?? '-'),
                    'amount' => round((float) $item->kasbon_deduction, 2),
                ])
                ->values()
                ->all();
        }

        $paginator = $query
            ->paginate((int) ($validated['per_page'] ?? 20))
            ->withQueryString();

        $pageItems = collect($paginator->items());
        if (! $employee && $pageItems->isNotEmpty()) {
            $employeeIds = $pageItems->pluck('employee_id')->unique()->values()->all();
            $releasedItems = PayrollItem::query()
                ->with('payrollRun:id,period,status,is_saved')
                ->whereIn('employee_id', $employeeIds)
                ->where('kasbon_deduction', '>', 0)
                ->whereHas('payrollRun', fn ($q) => $q->released())
                ->get(['id', 'employee_id', 'payroll_run_id', 'kasbon_deduction']);

            foreach ($releasedItems as $releasedItem) {
                $itemPeriod = (string) ($releasedItem->payrollRun?->period ?? '');
                if ($itemPeriod !== '') {
                    $paidPeriodsByEmployee[$releasedItem->employee_id][$itemPeriod] = true;
                }
            }
        }

        return $this->success([
            'period' => $period,
            'summary' => [
                'total_entries' => $paginator->total(),
                'total_amount' => (float) $totalAmount,
            ],
            'balance' => $balance,
            'payroll_history' => $payrollHistory,
            'limit' => $limit,
            'items' => $pageItems->map(fn (EmployeeDeduction $deduction) => $this->payload($deduction, $paidPeriodsByEmployee))->values(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function store(StorePayrollKasbonRequest $request): JsonResponse
    {
        $this->guardPortalKasbon($request);
        $validated = $request->validated();
        /** @var User $user */
        $user = $request->user();
        $ownerId = $user->accountOwnerId();
        $kasbonService = app(KasbonService::class);
        $installments = (int) ($validated['installments'] ?? 1);

        if ($this->isSelfServiceUser($user)) {
            $employee = $this->resolveRequiredSelfServiceEmployee($user);
            $validated['employee_id'] = $employee->id;
            $validated['deduction_date'] = $validated['deduction_date'] ?? now()->toDateString();

            $period = Carbon::parse($validated['deduction_date'])->format('Y-m');
            $usedAmount = $kasbonService->usedAmountForPeriod($ownerId, $employee->id, $period);
            $limit = $kasbonService->limitPayload($employee, $usedAmount, $ownerId);

            if ((float) $validated['amount'] > (float) $limit['available_amount']) {
                return $this->error(
                    $limit['limit_source'] === 'company_saving'
                        ? 'Nominal kasbon melebihi saldo tabungan perusahaan yang tersedia.'
                        : 'Nominal kasbon melebihi limit yang tersedia.'
                );
            }
        }

        $rows = $kasbonService->buildInstallmentRows(
            ownerId: $ownerId,
            employeeId: (int) $validated['employee_id'],
            totalAmount: (float) $validated['amount'],
            installments: $installments,
            firstDeductionDate: (string) $validated['deduction_date'],
            notes: $validated['notes'] ?? null,
        );

        $firstDeduction = DB::transaction(function () use ($rows): EmployeeDeduction {
            $created = null;
            foreach ($rows as $row) {
                $row['status'] = 'pending';
                $record = EmployeeDeduction::query()->create($row);
                $created ??= $record;
            }

            return $created;
        });

        $firstDeduction->load('employee:id,employee_code,first_name,last_name');

        return $this->success($this->payload($firstDeduction), 'Pengajuan kasbon berhasil dikirim dan menunggu persetujuan admin.', 201);
    }

    public function update(UpdatePayrollKasbonRequest $request, EmployeeDeduction $employeeDeduction): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->guardSelfServiceRecordOwnership($user, (int) $employeeDeduction->employee_id);
        abort_if($employeeDeduction->type !== 'kasbon', 404);

        $validated = $request->validated();

        $employeeDeduction->update([
            'employee_id' => $validated['employee_id'],
            'type' => 'kasbon',
            'amount' => $validated['amount'],
            'deduction_date' => $validated['deduction_date'],
            'notes' => $validated['notes'] ?? null,
        ]);

        $employeeDeduction->refresh()->load('employee:id,employee_code,first_name,last_name');

        return $this->success($this->payload($employeeDeduction), 'Kasbon berhasil diperbarui.');
    }

    public function destroy(EmployeeDeduction $employeeDeduction): JsonResponse
    {
        /** @var User $user */
        $user = request()->user();
        $this->guardSelfServiceRecordOwnership($user, (int) $employeeDeduction->employee_id);
        abort_if($employeeDeduction->type !== 'kasbon', 404);

        $employeeDeduction->delete();

        return $this->success(null, 'Kasbon berhasil dihapus.');
    }

    /**
     * @param  array<int, array<string, bool>>  $paidPeriodsByEmployee
     * @return array<string, mixed>
     */
    private function payload(EmployeeDeduction $deduction, array $paidPeriodsByEmployee = []): array
    {
        $status = $deduction->status ?? 'approved';
        $deductionPeriod = $deduction->deduction_date?->format('Y-m');
        $paymentStatus = null;
        if ($status === 'approved') {
            $paymentStatus = ($deductionPeriod && ! empty($paidPeriodsByEmployee[$deduction->employee_id][$deductionPeriod]))
                ? 'paid'
                : 'unpaid';
        }

        return [
            'id' => $deduction->id,
            'employee_id' => $deduction->employee_id,
            'employee_label' => $deduction->employee
                ? $deduction->employee->employee_code.' - '.$deduction->employee->full_name
                : '-',
            'type' => $deduction->type,
            'status' => $status,
            'payment_status' => $paymentStatus,
            'rejection_reason' => $deduction->rejection_reason,
            'approved_at' => $deduction->approved_at?->toIso8601String(),
            'amount' => $deduction->amount,
            'deduction_date' => $deduction->deduction_date?->format('Y-m-d'),
            'notes' => $deduction->notes,
            'installment_number' => (int) ($deduction->installment_number ?? 1),
            'installment_count' => (int) ($deduction->installment_count ?? 1),
            'total_amount' => $deduction->total_amount !== null ? (float) $deduction->total_amount : (float) $deduction->amount,
        ];
    }

    /**
     * @return array<string, float|int>
     */
    private function kasbonLimitPayload(Employee $employee, float $usedAmount): array
    {
        return app(KasbonService::class)->limitPayload($employee, $usedAmount, (int) $employee->user_id);
    }

    private function guardPortalKasbon(Request $request): void
    {
        if ($request->is('portal/api/kasbons')) {
            abort_unless(CompanySetting::portalKasbonEnabledFor($request->user()), 404);
        }
    }
}
