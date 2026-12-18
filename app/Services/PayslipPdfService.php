<?php

namespace App\Services;

use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\EmployeeDeduction;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\SubCompany;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PayslipPdfService
{
    public function download(PayrollRun $run, PayrollItem $slip, int $ownerId): Response
    {
        $documentTitle = $this->documentTitle($slip->employee, $run->period, $run->code);
        [$view, $paper] = $this->templateConfig($ownerId);

        return Pdf::loadView($view, $this->viewData($run, $slip, $ownerId, $documentTitle))
            ->setPaper($paper)
            ->download($documentTitle);
    }

    public function output(PayrollRun $run, PayrollItem $slip, int $ownerId): string
    {
        $documentTitle = $this->documentTitle($slip->employee, $run->period, $run->code);
        [$view, $paper] = $this->templateConfig($ownerId);

        return Pdf::loadView($view, $this->viewData($run, $slip, $ownerId, $documentTitle))
            ->setPaper($paper)
            ->output();
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function templateConfig(int $ownerId): array
    {
        $template = CompanySetting::forAccount($ownerId)->value('payslip_template');
        if ($template === 'corporate') {
            return ['hris.payrolls.payslip-corporate', 'a4'];
        }

        return ['hris.payrolls.payslip', 'a5'];
    }

    public function documentTitle(?Employee $employee, string $period, ?string $code = null): string
    {
        return sprintf(
            'Payslip_%s_%s%s.pdf',
            $employee?->employee_code ?: 'employee',
            Str::replace('-', '', $period),
            $code ? '_'.$code : '',
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function viewData(PayrollRun $run, PayrollItem $slip, int $ownerId, string $documentTitle): array
    {
        $companySetting = CompanySetting::query()->firstOrCreate(
            ['user_id' => $ownerId],
            [
                'name' => 'Perusahaan',
                'details' => null,
            ],
        );

        $employee = $slip->employee()->where('user_id', $ownerId)->with(['division:id,name', 'position:id,name', 'subCompany:id,name,address', 'bankAccounts'])->first();

        $subCompany = $employee?->subCompany;
        $companyName = $subCompany?->name ?: ($companySetting->name ?: $slip->company_name);
        $companyDetails = $subCompany?->address ?: ($companySetting->details ?: $slip->company_details);
        $eventOvertimes = collect();
        if ($run->batch_purpose !== 'additional' && $employee && $run->period_start && $run->period_end) {
            $eventOvertimes = \App\Models\OvertimeRequest::query()
                ->where('employee_id', $employee->id)
                ->where('is_event', true)
                ->where('status', 'approved')
                ->whereBetween('work_date', [$run->period_start->toDateString(), $run->period_end->toDateString()])
                ->orderBy('work_date')
                ->get();
        }

        return [
            'documentTitle' => $documentTitle,
            'documentSigner' => app(DocumentSignerService::class)->forCompany($companySetting),
            'companyName' => $companyName,
            'companyDetails' => $companyDetails,
            'companySavingLabel' => $companySetting->company_saving_label ?: 'Tabungan Perusahaan',
            'companyLogoPath' => $this->companyLogoPath($slip, $employee, $companySetting, $ownerId),
            'employee' => $employee,
            'run' => $run,
            'slip' => $slip,
            'eventOvertimes' => $eventOvertimes,
            'kasbonRows' => $this->kasbonRows($run, $slip, $ownerId),
            'periodLabel' => $run->period_start?->locale('id')->translatedFormat('F Y') ?? $run->period,
        ];
    }

    /** @return list<array{name: string, amount: float}> */
    private function kasbonRows(PayrollRun $run, PayrollItem $slip, int $ownerId): array
    {
        $total = (float) $slip->kasbon_deduction;
        if ($total <= 0) {
            return [];
        }
        $rows = $slip->calculation_basis['kasbon_installments'] ?? null;
        if ($rows === null && $run->batch_purpose !== 'additional' && $run->period_start && $run->period_end) {
            $rows = EmployeeDeduction::query()->withoutGlobalScopes()
                ->where('user_id', $ownerId)->where('employee_id', $slip->employee_id)
                ->where('type', 'kasbon')
                ->whereBetween('deduction_date', [$run->period_start->toDateString(), $run->period_end->toDateString()])
                ->orderBy('deduction_date')->orderBy('id')
                ->get(['amount', 'installment_number', 'installment_count'])->toArray();
        }
        // Keep the saved payroll amount authoritative when a deduction was edited later.
        if (empty($rows) || abs((float) collect($rows)->sum('amount') - $total) > 0.01) {
            return [['name' => 'Kasbon', 'amount' => $total]];
        }

        return collect($rows)->map(function (array $row): array {
            $number = (int) ($row['installment_number'] ?? 0);
            $count = (int) ($row['installment_count'] ?? 0);

            return [
                'name' => $count > 1 && $number > 0 && $number <= $count
                    ? "Kasbon - Cicilan {$number}/{$count}" : 'Kasbon',
                'amount' => (float) $row['amount'],
            ];
        })->all();
    }

    private function companyLogoPath(PayrollItem $slip, ?Employee $employee, CompanySetting $parent, int $ownerId): ?string
    {
        $identity = $slip->company_identity;
        if ($identity && ((int) ($identity['owner_id'] ?? 0) !== $ownerId || ! empty($identity['unresolved']))) {
            return null;
        }
        $subCompanyId = $identity !== null ? ($identity['sub_company_id'] ?? null) : $employee?->sub_company_id;
        $company = $subCompanyId
            ? SubCompany::query()->where('user_id', $ownerId)->find($subCompanyId)
            : $parent;
        if (! $company || (! $identity && $slip->company_name && $slip->company_name !== $company->name)) {
            return null;
        }
        $path = $company->logo_path;
        if (! $path || ! str_starts_with($path, 'company-logos/') || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        return Storage::disk('public')->path($path);
    }
}
