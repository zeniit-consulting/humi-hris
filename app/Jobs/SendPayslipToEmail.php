<?php

namespace App\Jobs;

use App\Mail\PayslipMail;
use App\Models\CompanySetting;
use App\Models\PayrollItem;
use App\Services\PayslipPdfService;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

class SendPayslipToEmail implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly int $payrollItemId,
        public readonly int $ownerId,
    ) {
        $this->onQueue('emails');
    }

    /**
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [(new RateLimited('transactional-email'))->releaseAfter(30)];
    }

    public function handle(PayslipPdfService $payslipPdfService): void
    {
        $item = PayrollItem::query()
            ->withoutGlobalScopes()
            ->with([
                'payrollRun',
                'employee:id,employee_code,first_name,last_name,email,phone,division_id,position_id',
                'employee.division:id,name',
                'employee.position:id,name',
            ])
            ->where('user_id', $this->ownerId)
            ->findOrFail($this->payrollItemId);

        $run = $item->payrollRun;
        $employee = $item->employee;

        if (! $run || (! $run->is_saved && ! $run->isReleased())) {
            throw new RuntimeException('Payroll belum disimpan atau dirilis.');
        }

        $email = trim((string) ($employee?->email ?? ''));
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('Alamat email karyawan tidak valid.');
        }

        $company = CompanySetting::query()
            ->withoutGlobalScopes()
            ->where('user_id', $this->ownerId)
            ->first();

        $filename = $payslipPdfService->documentTitle($employee, $run->period, $run->code);
        $pdfContent = $payslipPdfService->output($run, $item, $this->ownerId);
        $periodLabel = $run->period_start?->locale('id')->translatedFormat('F Y') ?? $run->period;
        $companyName = $item->company_name ?: ($company?->name ?: config('app.name', 'Perusahaan'));

        Mail::to($email)->send(new PayslipMail(
            employeeName: $employee->full_name,
            periodLabel: $periodLabel,
            companyName: $companyName,
            filename: $filename,
            pdfContent: $pdfContent,
        ));

        Log::info('payroll.payslip_email.queued_job_sent', [
            'payroll_run_id' => $run->id,
            'payroll_item_id' => $item->id,
            'employee_id' => $employee->id,
        ]);
    }
}
