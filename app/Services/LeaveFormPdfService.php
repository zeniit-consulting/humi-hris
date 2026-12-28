<?php

namespace App\Services;

use App\Models\CompanySetting;
use App\Models\EmployeeLeaveBalance;
use App\Models\LeaveRequest;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfInstance;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

class LeaveFormPdfService
{
    /**
     * Build the A4 portrait PDF form for a leave request.
     *
     * @param  array{
     *     with_backup?: bool,
     *     backup_name?: string|null,
     *     backup_position?: string|null,
     *     backup_tasks?: string|null,
     * }  $options
     */
    public function build(LeaveRequest $leave, array $options = []): DomPdfInstance
    {
        $leave->loadMissing([
            'employee.division',
            'employee.position',
            'employee.subCompany',
            'approver',
            'firstApprover',
        ]);

        $employee = $leave->employee;
        $ownerId = (int) ($leave->user_id ?: $employee?->user_id);

        $companySetting = CompanySetting::withoutGlobalScopes()
            ->where('user_id', $ownerId)
            ->first();

        $subCompany = $employee?->subCompany;

        $companyName = trim((string) ($subCompany?->name ?: $companySetting?->name ?: config('app.name', 'Perusahaan')));
        $companyAddress = trim((string) ($subCompany?->address ?: $companySetting?->location_address ?: $companySetting?->details ?: ''));
        $companyPhone = trim((string) ($subCompany?->phone ?? ''));
        $companyEmail = trim((string) ($subCompany?->email ?? ''));
        $companyLogo = $this->resolveLogoDataUri($subCompany?->logo_path ?? null)
            ?? $this->resolveLogoDataUri($companySetting?->logo_path ?? null);

        $startDate = $leave->start_date ? Carbon::parse($leave->start_date) : null;
        $endDate = $leave->end_date ? Carbon::parse($leave->end_date) : null;
        $returnDate = $this->resolveReturnDate($endDate);

        $year = $startDate?->year ?? (int) now()->year;
        $leaveBalance = $employee
            ? EmployeeLeaveBalance::withoutGlobalScopes()
                ->where('employee_id', $employee->id)
                ->where('leave_type', $leave->leave_type)
                ->where('year', $year)
                ->first()
            : null;

        $takenDays = (float) $leave->total_days;
        $currentRemaining = $leaveBalance ? (float) $leaveBalance->remainingBalance() : null;
        $beforeBalance = null;
        $afterBalance = null;

        if ($currentRemaining !== null) {
            if ($leave->status === 'approved') {
                $afterBalance = $currentRemaining;
                $beforeBalance = $currentRemaining + $takenDays;
            } else {
                $beforeBalance = $currentRemaining;
                $afterBalance = $currentRemaining - $takenDays;
            }
        }

        $withBackup = (bool) ($options['with_backup'] ?? false);
        $backupName = trim((string) ($options['backup_name'] ?? ''));
        $backupPosition = trim((string) ($options['backup_position'] ?? ''));
        $backupTasks = trim((string) ($options['backup_tasks'] ?? ''));

        $approverName = $leave->approver?->name
            ?? $leave->firstApprover?->name
            ?? $companySetting?->document_signer_name
            ?? '';
        $approverPosition = $leave->approver
            ? 'Atasan / HRD'
            : ($companySetting?->document_signer_position ?? 'Atasan / HRD');

        $data = [
            'leave' => $leave,
            'requestNumber' => $leave->request_number ?: $leave->id,
            'employee' => $employee,
            'companyName' => $companyName,
            'companyAddress' => $companyAddress,
            'companyPhone' => $companyPhone,
            'companyEmail' => $companyEmail,
            'companyLogo' => $companyLogo,
            'leaveTypeLabel' => $this->leaveTypeLabel((string) $leave->leave_type),
            'startDateLabel' => $startDate ? $startDate->locale('id')->translatedFormat('d F Y') : '-',
            'endDateLabel' => $endDate ? $endDate->locale('id')->translatedFormat('d F Y') : '-',
            'returnDateLabel' => $returnDate ? $returnDate->locale('id')->translatedFormat('d F Y') : '-',
            'requestDateLabel' => $leave->created_at
                ? Carbon::parse($leave->created_at)->locale('id')->translatedFormat('d F Y')
                : now()->locale('id')->translatedFormat('d F Y'),
            'totalDays' => $takenDays,
            'withBackup' => $withBackup,
            'backupName' => $backupName,
            'backupPosition' => $backupPosition,
            'backupTasks' => $backupTasks,
            'approverName' => $approverName,
            'approverPosition' => $approverPosition,
            'beforeBalance' => $beforeBalance,
            'takenDays' => $takenDays,
            'afterBalance' => $afterBalance,
            'statusLabel' => $this->statusLabel((string) $leave->status),
        ];

        return Pdf::loadView('hris.leaves.form_pdf', $data)->setPaper('a4', 'portrait');
    }

    public function filename(LeaveRequest $leave): string
    {
        $code = $leave->employee?->employee_code ?: 'karyawan';
        $date = $leave->start_date ? Carbon::parse($leave->start_date)->format('Ymd') : now()->format('Ymd');
        $safeCode = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $code) ?: 'karyawan';
        $number = $leave->request_number ?: $leave->id;

        return "formulir-cuti-{$safeCode}-{$date}-{$number}.pdf";
    }

    private function resolveReturnDate(?Carbon $endDate): ?Carbon
    {
        if (! $endDate) {
            return null;
        }

        $returnDate = $endDate->copy()->addDay();
        while ($returnDate->isWeekend()) {
            $returnDate->addDay();
        }

        return $returnDate;
    }

    private function resolveLogoDataUri(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        $normalized = ltrim(str_replace('storage/', '', $path), '/');
        if (! Storage::disk('public')->exists($normalized)) {
            return null;
        }

        $contents = Storage::disk('public')->get($normalized);
        $mime = Storage::disk('public')->mimeType($normalized) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode($contents);
    }

    private function leaveTypeLabel(string $type): string
    {
        return match ($type) {
            'annual' => 'Cuti Tahunan',
            'sick' => 'Cuti Sakit',
            'unpaid' => 'Cuti Tanpa Gaji (Unpaid)',
            'other' => 'Cuti Khusus / Lainnya',
            default => ucwords(str_replace('_', ' ', $type)),
        };
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            'cancelled' => 'Dibatalkan',
            default => 'Menunggu Persetujuan',
        };
    }
}
