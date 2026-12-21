<?php

namespace App\Services;

use App\Models\ApprovalEscalationLog;
use App\Models\ApprovalSetting;
use App\Models\AttendanceCorrectionRequest;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\NotificationAnnouncement;
use App\Models\OvertimeRequest;
use App\Models\ShiftChangeRequest;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ApprovalEscalationService
{
    private const MODEL_MAP = [
        'attendance' => AttendanceCorrectionRequest::class,
        'leave' => LeaveRequest::class,
        'overtime' => OvertimeRequest::class,
        'shift_change' => ShiftChangeRequest::class,
        'business_trip' => \App\Models\BusinessTrip::class,
    ];

    private const LABEL_MAP = [
        'attendance' => 'Koreksi Absensi',
        'leave' => 'Cuti/Izin',
        'overtime' => 'Lembur',
        'shift_change' => 'Perubahan Jadwal',
        'business_trip' => 'Perjalanan Dinas',
    ];

    /**
     * Escalate overdue pending approvals based on SLA hours configured in approval_settings.
     *
     * @return array{checked: int, escalated: int, skipped: int}
     */
    public function escalateOverdue(?int $ownerId = null, ?CarbonInterface $asOf = null): array
    {
        $now = $asOf ?? now();

        $settings = ApprovalSetting::query()
            ->withoutGlobalScope('account_owner')
            ->whereNotNull('sla_hours')
            ->where('sla_hours', '>', 0)
            ->when($ownerId !== null, fn ($query) => $query->where('user_id', $ownerId))
            ->get();

        $checked = 0;
        $escalated = 0;
        $skipped = 0;

        foreach ($settings as $setting) {
            $modelClass = self::MODEL_MAP[$setting->request_type] ?? null;
            if (! $modelClass) {
                continue;
            }

            $cutoff = $now->copy()->subHours((int) $setting->sla_hours);
            $settingOwnerId = (int) $setting->user_id;

            $requests = $modelClass::forAccount($settingOwnerId)
                ->where('status', 'pending')
                ->whereNull('escalated_at')
                ->get();

            $escalatedForOwner = 0;

            foreach ($requests as $request) {
                $stage = (int) ($request->approval_stage ?? 0);
                $stageStartedAt = $stage === 0
                    ? $request->created_at
                    : ($request->first_approved_at ?? $request->updated_at ?? $request->created_at);

                if (! $stageStartedAt || $stageStartedAt->greaterThan($cutoff)) {
                    continue;
                }

                $checked++;
                $currentApproverId = $stage === 0
                    ? ($request->first_approver_employee_id ? (int) $request->first_approver_employee_id : null)
                    : ($request->second_approver_employee_id ? (int) $request->second_approver_employee_id : null);

                $targetApproverId = $this->resolveTargetApproverId(
                    $settingOwnerId,
                    $setting,
                    $currentApproverId,
                    $request->employee_id ? (int) $request->employee_id : null,
                );

                if (! $targetApproverId) {
                    $skipped++;

                    continue;
                }

                $didEscalate = DB::transaction(function () use (
                    $modelClass,
                    $settingOwnerId,
                    $setting,
                    $request,
                    $stage,
                    $currentApproverId,
                    $targetApproverId,
                    $now
                ): bool {
                    /** @var Model|null $locked */
                    $locked = $modelClass::forAccount($settingOwnerId)
                        ->lockForUpdate()
                        ->find($request->id);

                    if (! $locked || $locked->status !== 'pending' || $locked->escalated_at !== null) {
                        return false;
                    }

                    $column = $stage === 0 ? 'first_approver_employee_id' : 'second_approver_employee_id';
                    $locked->update([
                        $column => $targetApproverId,
                        'escalated_at' => $now,
                    ]);

                    ApprovalEscalationLog::forAccount($settingOwnerId)->create([
                        'user_id' => $settingOwnerId,
                        'request_type' => $setting->request_type,
                        'request_id' => $locked->id,
                        'stage' => $stage + 1,
                        'from_employee_id' => $currentApproverId,
                        'to_employee_id' => $targetApproverId,
                        'sla_hours' => (int) $setting->sla_hours,
                        'escalated_at' => $now,
                    ]);

                    return true;
                });

                if ($didEscalate) {
                    $escalated++;
                    $escalatedForOwner++;
                } else {
                    $skipped++;
                }
            }

            if ($escalatedForOwner > 0) {
                $label = self::LABEL_MAP[$setting->request_type] ?? $setting->request_type;
                NotificationAnnouncement::query()->create([
                    'user_id' => $settingOwnerId,
                    'title' => 'Auto-Eskalasi Approval',
                    'message' => "{$escalatedForOwner} pengajuan {$label} telah melewati batas SLA {$setting->sla_hours} jam dan otomatis dieskalasi ke approver eskalasi.",
                    'audience' => 'all',
                    'channel' => 'portal',
                    'status' => 'published',
                    'publish_at' => $now,
                    'expires_at' => $now->copy()->addDays(2),
                ]);
            }
        }

        return [
            'checked' => $checked,
            'escalated' => $escalated,
            'skipped' => $skipped,
        ];
    }

    private function resolveTargetApproverId(
        int $ownerId,
        ApprovalSetting $setting,
        ?int $currentApproverId,
        ?int $requesterEmployeeId,
    ): ?int {
        $candidates = [];

        if ($setting->escalation_approver_employee_id) {
            $candidates[] = (int) $setting->escalation_approver_employee_id;
        }

        if ($currentApproverId) {
            $managerId = Employee::forAccount($ownerId)
                ->withoutGlobalScope('sub_user_sub_company_records')
                ->whereKey($currentApproverId)
                ->value('manager_id');
            if ($managerId) {
                $candidates[] = (int) $managerId;
            }
        }

        $directorId = Employee::forAccount($ownerId)
            ->withoutGlobalScope('sub_user_sub_company_records')
            ->where('is_active', true)
            ->whereHas('position', fn ($query) => $query->where('level', '0'))
            ->value('id');
        if ($directorId) {
            $candidates[] = (int) $directorId;
        }

        foreach (array_unique($candidates) as $candidateId) {
            if ($candidateId === $currentApproverId || $candidateId === $requesterEmployeeId) {
                continue;
            }

            $isActive = Employee::forAccount($ownerId)
                ->withoutGlobalScope('sub_user_sub_company_records')
                ->whereKey($candidateId)
                ->where('is_active', true)
                ->exists();

            if ($isActive) {
                return $candidateId;
            }
        }

        return null;
    }
}
