<?php

namespace App\Services;

use App\Models\ApprovalSetting;
use App\Models\AttendanceCorrectionRequest;
use App\Models\Employee;
use App\Models\LeavePolicy;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\ShiftChangeRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class PendingApproverSyncService
{
    public const TYPES = ['attendance' => AttendanceCorrectionRequest::class, 'leave' => LeaveRequest::class, 'overtime' => OvertimeRequest::class, 'shift_change' => ShiftChangeRequest::class, 'business_trip' => \App\Models\BusinessTrip::class];

    public function candidates(int $ownerId, string $type): Builder
    {
        $model = self::TYPES[$type] ?? throw new \InvalidArgumentException('Jenis pengajuan tidak valid.');

        return $model::query()->where('user_id', $ownerId)->where('status', 'pending')
            ->where(fn ($query) => $query->where('approval_stage', 0)->orWhereNull('approval_stage'))
            ->whereNull('first_approved_by')->whereNull('first_approved_at')->whereNull('approved_by')->whereNull('approved_at')
            ->where(fn ($query) => $query->whereNull('rejection_stage')->orWhere('rejection_stage', 0));
    }

    public function sync(int $ownerId, string $type): array
    {
        $query = $this->candidates($ownerId, $type);
        $result = ['checked' => 0, 'updated' => 0, 'unchanged' => 0, 'skipped' => 0];
        $maxId = (clone $query)->max('id');
        if ($maxId === null) {
            return $result;
        }
        $employees = Employee::query()->where('user_id', $ownerId)->with('position:id,level,parent_position_id')->orderBy('id')->get(['id', 'user_id', 'manager_id', 'division_id', 'position_id', 'is_active'])->keyBy('id');
        $setting = ApprovalSetting::query()->where('user_id', $ownerId)->where('request_type', $type)->first();
        $legacyLevels = $setting === null && $type === 'leave' ? LeavePolicy::query()->where('user_id', $ownerId)->where('is_active', true)->pluck('approval_levels', 'leave_type')->all() : [];
        $workflow = app(ApprovalWorkflowService::class);
        $query->where('id', '<=', $maxId)->select('id')->chunkById(100, function ($rows) use ($ownerId, $type, $employees, $setting, $legacyLevels, $workflow, &$result): void {
            foreach ($rows as $row) {
                $result['checked']++;
                $outcome = DB::transaction(function () use ($row, $ownerId, $type, $employees, $setting, $legacyLevels, $workflow): string {
                    // Recheck eligibility while locked: an approval may have finished after the initial scan.
                    $request = $this->candidates($ownerId, $type)->whereKey($row->id)->lockForUpdate()->first();
                    if (! $request || ! $employees->has($request->employee_id)) {
                        return 'skipped';
                    }
                    $candidate = clone $request;
                    $workflow->snapshot($candidate, $employees, $setting, $legacyLevels);
                    $first = $employees->get($candidate->first_approver_employee_id);
                    $second = $employees->get($candidate->second_approver_employee_id);
                    if (! $first?->is_active || ($candidate->approval_levels === 2 && ! $second?->is_active)) {
                        return 'skipped';
                    }
                    $changes = array_intersect_key($candidate->getDirty(), array_flip(['approval_levels', 'approval_stage', 'first_approver_employee_id', 'second_approver_employee_id']));
                    if ($changes === []) {
                        return 'unchanged';
                    }
                    $request->fill($changes)->saveQuietly();

                    return 'updated';
                });
                $result[$outcome]++;
            }
        });

        return $result;
    }
}
