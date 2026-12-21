<?php

namespace App\Http\Controllers\Api\Mobile\V1;

use App\Http\Controllers\Api\Concerns\InteractsWithMobileApiResponse;
use App\Http\Controllers\Api\Mobile\V1\Concerns\InteractsWithSelfService;
use App\Http\Controllers\Controller;
use App\Models\CompanySavingAdjustment;
use App\Models\CompanySetting;
use App\Models\PayrollItem;
use App\Services\CompanySavingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CompanySavingController extends Controller
{
    use InteractsWithMobileApiResponse, InteractsWithSelfService;

    public function show(Request $request, CompanySavingService $savingService): JsonResponse
    {
        $employee = $this->resolveRequiredSelfServiceEmployee($request->user());
        $ownerId = (int) $employee->user_id;
        $setting = CompanySetting::forAccount($ownerId)->first();

        $label = trim((string) ($setting?->company_saving_label ?? '')) !== ''
            ? (string) $setting->company_saving_label
            : 'Tabungan Perusahaan';

        $balance = $savingService->calculateBalance($ownerId, $employee);

        $payrollHistory = PayrollItem::forAccount($ownerId)
            ->where('employee_id', $employee->id)
            ->whereHas('payrollRun', fn ($query) => $query->forAccount($ownerId)->where('status', '!=', 'void'))
            ->where(function ($query): void {
                $query->where('company_saving_deduction', '>', 0)
                    ->orWhere('company_saving_benefit', '>', 0);
            })
            ->with('payrollRun:id,code,period,status')
            ->orderByDesc('id')
            ->get([
                'id',
                'payroll_run_id',
                'company_saving_deduction',
                'company_saving_benefit',
            ])
            ->map(function (PayrollItem $item): array {
                $deduction = (float) $item->company_saving_deduction;
                $benefit = (float) $item->company_saving_benefit;

                return [
                    'id' => $item->id,
                    'period' => $item->payrollRun?->period ?? '-',
                    'code' => $item->payrollRun?->code ?? '-',
                    'status' => $item->payrollRun?->status ?? '-',
                    'employee_deduction' => $deduction,
                    'company_benefit' => $benefit,
                    'total' => round($deduction + $benefit, 2),
                ];
            })
            ->values();

        $adjustments = CompanySavingAdjustment::forAccount($ownerId)
            ->where('employee_id', $employee->id)
            ->orderByDesc('id')
            ->get(['id', 'amount', 'balance_before', 'balance_after', 'reason', 'created_at'])
            ->map(fn (CompanySavingAdjustment $row): array => [
                'id' => $row->id,
                'amount' => (float) $row->amount,
                'balance_before' => (float) $row->balance_before,
                'balance_after' => (float) $row->balance_after,
                'reason' => (string) $row->reason,
                'created_at' => $row->created_at?->toIso8601String(),
                'date_label' => $row->created_at?->locale('id')->translatedFormat('d M Y') ?? '-',
            ])
            ->values();

        return $this->success([
            'label' => $label,
            'enabled' => (bool) ($setting?->company_saving_enabled ?? false),
            'rules' => [
                'min_balance' => (float) ($setting?->company_saving_min_balance ?? 0),
                'disbursement_period' => (string) ($setting?->company_saving_disbursement_period ?? 'end_of_year'),
                'resign_amount' => (float) ($setting?->company_saving_resign_amount ?? 0),
            ],
            'balance' => $balance,
            'payroll_history' => $payrollHistory,
            'adjustments' => $adjustments,
        ], 'Data tabungan perusahaan berhasil dimuat.');
    }
}
