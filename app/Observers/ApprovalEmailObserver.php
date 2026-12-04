<?php

namespace App\Observers;

use App\Jobs\SendApprovalStatusEmail;
use App\Models\AttendanceCorrectionRequest;
use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\ReimbursementRequest;
use App\Models\ShiftChangeRequest;
use Illuminate\Database\Eloquent\Model;

class ApprovalEmailObserver
{
    public const TYPES = [
        LeaveRequest::class => 'Cuti / Izin',
        OvertimeRequest::class => 'Lembur',
        AttendanceCorrectionRequest::class => 'Koreksi Absensi',
        ShiftChangeRequest::class => 'Perubahan Shift',
        ReimbursementRequest::class => 'Reimbursement',
    ];

    public function created(Model $request): void
    {
        if (($request->status ?? 'pending') === 'pending') {
            $this->dispatch($request, 'submitted');
        }
    }

    public function updated(Model $request): void
    {
        if ($request->wasChanged('status')) {
            $event = match ($request->status) {
                'pending' => 'submitted',
                'approved' => 'approved',
                'rejected' => 'rejected',
                'processing', 'paid' => $request instanceof ReimbursementRequest && $request->getOriginal('status') === 'pending' ? 'approved' : null,
                default => null,
            };
            if ($event) {
                $this->dispatch($request, $event);
            }
        } elseif ($request->status === 'pending' && $request->wasChanged('approval_stage') && $request->approval_stage > $request->getOriginal('approval_stage')) {
            $this->dispatch($request, 'advanced');
        }
    }

    private function dispatch(Model $request, string $event): void
    {
        $ownerId = (int) $request->user_id;
        if (! CompanySetting::withoutGlobalScopes()->where('user_id', $ownerId)->value('approval_email_notifications_enabled')) {
            return;
        }
        $employee = Employee::withoutGlobalScopes()->where('user_id', $ownerId)->find($request->employee_id);
        if (! $employee) {
            return;
        }

        $email = trim((string) ($employee->email ?? ''));
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL) || str_ends_with(strtolower($email), '@local.portal')) {
            return;
        }

        SendApprovalStatusEmail::dispatch(
            ownerId: $ownerId,
            email: $email,
            employeeName: $employee->full_name,
            requestType: self::TYPES[$request::class],
            requestId: (int) $request->id,
            event: $event,
            stage: (int) ($request->approval_stage ?? 0),
            reason: $event === 'rejected' ? ($request instanceof OvertimeRequest ? $request->notes : $request->rejection_reason) : null,
        )->afterCommit();
    }
}
