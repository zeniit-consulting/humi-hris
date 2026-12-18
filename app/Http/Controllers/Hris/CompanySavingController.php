<?php

namespace App\Http\Controllers\Hris;

use App\Http\Controllers\Controller;
use App\Models\CompanySavingAdjustment;
use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\PayrollItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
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

        $adjustments = CompanySavingAdjustment::query()->where('user_id', $ownerId)->selectRaw('employee_id, SUM(amount) as total')->groupBy('employee_id')->pluck('total', 'employee_id');
        $rows = $employees->map(function (Employee $emp) use ($items, $adjustments): array {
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
                'total_adjustments' => (float) ($adjustments[$emp->id] ?? 0),
                'current_balance' => $initial + $empDeduction + $companyBenefit + (float) ($adjustments[$emp->id] ?? 0),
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

    public function adjust(Request $request, Employee $employee): RedirectResponse
    {
        $ownerId = $request->user()->accountOwnerId();
        abort_unless((int) $employee->user_id === $ownerId, 404);
        $data = $request->validate([
            'balance' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'expected_balance' => ['required', 'numeric'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);
        if (trim($data['reason']) === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan penyesuaian wajib diisi.']);
        }
        DB::transaction(function () use ($employee, $ownerId, $data, $request): void {
            $employee = Employee::query()->where('user_id', $ownerId)->lockForUpdate()->findOrFail($employee->id);
            $payroll = PayrollItem::query()->where('user_id', $ownerId)->where('employee_id', $employee->id)
                ->whereHas('payrollRun', fn ($query) => $query->where('user_id', $ownerId)->where('status', '!=', 'void'))
                ->selectRaw('COALESCE(SUM(company_saving_deduction + company_saving_benefit), 0) as total')->value('total');
            $before = round((float) $employee->company_saving_initial_balance + (float) $payroll
                + (float) CompanySavingAdjustment::query()->where('user_id', $ownerId)->where('employee_id', $employee->id)->sum('amount'), 2);
            if (abs($before - (float) $data['expected_balance']) > 0.005) {
                throw ValidationException::withMessages(['balance' => 'Saldo berubah sejak halaman dibuka. Muat ulang halaman sebelum menyesuaikan saldo.']);
            }
            $after = round((float) $data['balance'], 2);
            if (abs($after - $before) < 0.005) {
                throw ValidationException::withMessages(['balance' => 'Saldo baru sama dengan saldo saat ini.']);
            }
            CompanySavingAdjustment::query()->create([
                'user_id' => $ownerId, 'employee_id' => $employee->id, 'created_by' => $request->user()->id,
                'balance_before' => $before, 'balance_after' => $after, 'amount' => round($after - $before, 2), 'reason' => trim($data['reason']),
            ]);
        });

        return back()->with('success', 'Saldo tabungan karyawan berhasil disesuaikan.');
    }

    public function history(Request $request): Response
    {
        $ownerId = $request->user()->accountOwnerId();
        $filters = $request->validate(['employee_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('employees', 'id')->where('user_id', $ownerId)]]);
        $initial = DB::table('employees')->where('user_id', $ownerId)->where('company_saving_initial_balance', '!=', 0)
            ->selectRaw("id as source_id, id as employee_id, created_at as occurred_at, 'initial' as type, 'Saldo awal' as reference, '' as status, company_saving_initial_balance as amount, 'Saldo awal pada data karyawan (nilai terkini)' as description, NULL as actor_id, NULL as balance_before, NULL as balance_after");
        $payroll = DB::table('payroll_items as i')->join('payroll_runs as r', 'r.id', '=', 'i.payroll_run_id')
            ->where('i.user_id', $ownerId)->where('r.user_id', $ownerId)->where('r.status', '!=', 'void')
            ->whereRaw('(i.company_saving_deduction + i.company_saving_benefit) != 0')
            ->selectRaw("i.id as source_id, i.employee_id, r.created_at as occurred_at, 'payroll' as type, r.code as reference, r.status, (i.company_saving_deduction + i.company_saving_benefit) as amount, r.period as description, NULL as actor_id, NULL as balance_before, NULL as balance_after");
        $adjustments = DB::table('company_saving_adjustments')->where('user_id', $ownerId)
            ->selectRaw("id as source_id, employee_id, created_at as occurred_at, 'adjustment' as type, 'Penyesuaian saldo' as reference, '' as status, amount, reason as description, created_by as actor_id, balance_before, balance_after");
        $entries = DB::query()->fromSub($initial->unionAll($payroll)->unionAll($adjustments), 'entries')
            ->join('employees as e', 'e.id', '=', 'entries.employee_id')->where('e.user_id', $ownerId)
            ->leftJoin('users as actor', 'actor.id', '=', 'entries.actor_id')
            ->when($filters['employee_id'] ?? null, fn ($query, $id) => $query->where('entries.employee_id', $id))
            ->select('entries.*', 'e.employee_code', 'e.first_name', 'e.last_name', 'actor.name as actor_name')
            ->orderByDesc('occurred_at')->orderByDesc('source_id')->orderBy('type')->paginate(30)->withQueryString();
        $entries->through(function ($entry) {
            if ($entry->type === 'adjustment') {
                $entry->description .= ' (Saldo sebelum: Rp '.number_format((float) $entry->balance_before, 0, ',', '.').'; sesudah: Rp '.number_format((float) $entry->balance_after, 0, ',', '.').')';
            }

            return $entry;
        });

        return Inertia::render('hris/company-savings/history', [
            'entries' => $entries, 'filters' => ['employee_id' => (string) ($filters['employee_id'] ?? '')],
            'employees' => Employee::query()->where('user_id', $ownerId)->orderBy('first_name')->get()->map(fn ($employee) => ['id' => $employee->id, 'name' => $employee->employee_code.' - '.$employee->full_name]),
        ]);
    }
}
