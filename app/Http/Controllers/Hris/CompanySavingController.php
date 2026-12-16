<?php

namespace App\Http\Controllers\Hris;

use App\Http\Controllers\Controller;
use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\PayrollItem;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CompanySavingController extends Controller
{
    public function index(Request $request): Response
    {
        $ownerId = $request->user()->accountOwnerId();
        $setting = CompanySetting::forAccount($ownerId)->first();

        $employees = Employee::query()
            ->where('user_id', $ownerId)
            ->with(['division:id,name', 'position:id,name'])
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get([
                'id',
                'employee_code',
                'first_name',
                'last_name',
                'division_id',
                'position_id',
                'employment_status',
                'company_saving_initial_balance',
            ]);

        $items = PayrollItem::query()
            ->where('user_id', $ownerId)
            ->whereHas('payrollRun', fn ($q) => $q->where('status', '!=', 'void'))
            ->where(function ($q): void {
                $q->where('company_saving_deduction', '>', 0)
                    ->orWhere('company_saving_benefit', '>', 0);
            })
            ->with('payrollRun:id,code,period,status')
            ->orderByDesc('id')
            ->get([
                'id',
                'payroll_run_id',
                'employee_id',
                'company_saving_deduction',
                'company_saving_benefit',
            ])
            ->groupBy('employee_id');

        $rows = $employees->map(function (Employee $emp) use ($items): array {
            $empItems = $items->get($emp->id, collect());
            $initial = (float) ($emp->company_saving_initial_balance ?? 0);
            $empDeduction = (float) $empItems->sum('company_saving_deduction');
            $companyBenefit = (float) $empItems->sum('company_saving_benefit');

            return [
                'id' => $emp->id,
                'employee_code' => $emp->employee_code,
                'full_name' => $emp->full_name,
                'division' => $emp->division?->name ?? '-',
                'position' => $emp->position?->name ?? '-',
                'employment_status' => $emp->employment_status,
                'initial_balance' => $initial,
                'total_employee_deduction' => $empDeduction,
                'total_company_benefit' => $companyBenefit,
                'current_balance' => $initial + $empDeduction + $companyBenefit,
                'history' => $empItems->map(fn (PayrollItem $item): array => [
                    'id' => $item->id,
                    'period' => $item->payrollRun?->period ?? '-',
                    'code' => $item->payrollRun?->code ?? '-',
                    'status' => $item->payrollRun?->status ?? '-',
                    'employee_deduction' => (float) $item->company_saving_deduction,
                    'company_benefit' => (float) $item->company_saving_benefit,
                ])->values()->all(),
            ];
        })->values();

        return Inertia::render('hris/company-savings/index', [
            'rows' => $rows,
            'setting' => [
                'enabled' => (bool) ($setting?->company_saving_enabled ?? false),
                'min_balance' => (float) ($setting?->company_saving_min_balance ?? 0),
                'disbursement_period' => $setting?->company_saving_disbursement_period ?? 'end_of_year',
            ],
        ]);
    }
}
