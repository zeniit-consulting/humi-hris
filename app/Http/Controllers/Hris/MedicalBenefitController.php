<?php

namespace App\Http\Controllers\Hris;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\MedicalBenefitPolicy;
use App\Models\ReimbursementRequest;
use App\Services\MedicalBenefitService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class MedicalBenefitController extends Controller
{
    public function index(Request $request, MedicalBenefitService $benefits)
    {
        $owner = $request->user()->accountOwnerId();
        abort_unless($benefits->enabled($owner), 403, 'Plafon benefit belum diaktifkan pada Pengaturan.');
        $data = $request->validate(['employee_id' => ['nullable', 'integer', Rule::exists('employees', 'id')->where('user_id', $owner)], 'year' => ['nullable', 'integer', 'between:1970,2200']]);
        $year = (int) ($data['year'] ?? now()->year);
        $employee = ! empty($data['employee_id']) ? Employee::query()->where('user_id', $owner)->findOrFail($data['employee_id']) : null;
        $claims = ReimbursementRequest::query()->where('user_id', $owner)->whereHas('employee')->whereNotNull('benefit_category')->where('benefit_year', $year)
            ->when($employee, fn ($query) => $query->where('employee_id', $employee->id))->with('employee:id,employee_code,first_name,last_name')
            ->latest('id')->paginate(20)->withQueryString()->through(fn ($row) => [
                'id' => $row->id, 'employee_name' => $row->employee?->full_name, 'category' => MedicalBenefitPolicy::CATEGORIES[$row->benefit_category] ?? $row->benefit_category,
                'expense_date' => $row->expense_date?->toDateString(), 'beneficiary_name' => $row->beneficiary_name, 'amount' => $row->amount,
                'status' => $row->status, 'attachments' => $row->receiptAttachments(), 'created_period' => $row->created_at?->format('Y-m'),
            ]);

        return Inertia::render('hris/medical-benefits/index', [
            'employees' => Employee::query()->where('user_id', $owner)->orderBy('first_name')->get()->map(fn ($row) => ['id' => $row->id, 'name' => $row->employee_code.' - '.$row->full_name]),
            'balances' => $employee ? $benefits->summary($employee, $year) : [], 'claims' => $claims,
            'filters' => ['employee_id' => (string) ($employee?->id ?? ''), 'year' => $year],
        ]);
    }
}
