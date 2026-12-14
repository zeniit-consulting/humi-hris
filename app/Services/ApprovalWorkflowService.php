<?php

namespace App\Services;

use App\Models\ApprovalSetting;
use App\Models\AttendanceCorrectionRequest;
use App\Models\Employee;
use App\Models\LeavePolicy;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\ShiftChangeRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ApprovalWorkflowService
{
    public const ADVANCED = 'advanced';

    public const FINAL = 'final';

    public function snapshot(Model $request, ?Collection $companyEmployees = null, ?ApprovalSetting $prefetchedSetting = null, ?array $legacyLevels = null): void
    {
        if (! $request->employee_id || ! $request->user_id) {
            return;
        }
        $employee = $companyEmployees !== null ? $companyEmployees->get($request->employee_id) : Employee::query()->with('position')->find($request->employee_id);
        if (! $employee) {
            return;
        }
        $setting = $companyEmployees !== null ? $prefetchedSetting : ApprovalSetting::query()->firstWhere([
            'user_id' => $request->user_id,
            'request_type' => $this->typeFor($request),
        ]);
        $first = $setting?->first_approver_employee_id ?: $this->defaultFirst($employee, $companyEmployees);
        $second = $setting?->second_approver_employee_id ?: $this->defaultSecond((int) $request->user_id, $companyEmployees);
        $request->approval_levels = $setting
            ? ($setting->two_line_enabled ? 2 : 1)
            : ($legacyLevels !== null ? ($request instanceof LeaveRequest ? ((int) ($legacyLevels[$request->leave_type] ?? 1) ?: 1) : 1) : $this->legacyApprovalLevels($request));
        $request->approval_stage = 0;
        $request->first_approver_employee_id = $first;
        $request->second_approver_employee_id = $request->approval_levels === 2 ? $second : null;
    }

    public function approve(Model $request, User $actor): string
    {
        if ($request->status !== 'pending') {
            throw ValidationException::withMessages(['approval' => 'Request sudah diproses.']);
        }
        $stage = (int) $request->approval_stage;
        if ((int) $request->approval_levels === 2 && $stage === 1 && (int) $request->first_approved_by === (int) $actor->id) {
            throw ValidationException::withMessages(['approval' => 'Approver tingkat 2 harus berbeda dari approver tingkat 1.']);
        }
        $expectedId = $stage === 0 ? $request->first_approver_employee_id : $request->second_approver_employee_id;
        $this->ensureActor($actor, $expectedId ? (int) $expectedId : null);
        if ((int) $request->approval_levels === 2 && $stage === 0) {
            $request->update(['approval_stage' => 1, 'first_approved_by' => $actor->id, 'first_approved_at' => now(), 'rejection_reason' => null]);

            return self::ADVANCED;
        }

        return self::FINAL;
    }

    public function reject(Model $request, User $actor, string $reason): void
    {
        if ($request->status !== 'pending') {
            throw ValidationException::withMessages(['approval' => 'Request sudah diproses.']);
        }
        $expectedId = (int) $request->approval_stage === 0 ? $request->first_approver_employee_id : $request->second_approver_employee_id;
        $this->ensureActor($actor, $expectedId ? (int) $expectedId : null);
        $request->update(['status' => 'rejected', 'approved_by' => $actor->id, 'approved_at' => now(), ($request instanceof OvertimeRequest ? 'notes' : 'rejection_reason') => $reason, 'rejection_stage' => (int) $request->approval_stage + 1]);
    }

    private function ensureActor(User $actor, ?int $expectedEmployeeId): void
    {
        if ($actor->role !== 'user') {
            return;
        }
        $employee = $actor->employee_id
            ? Employee::query()->where('user_id', $actor->accountOwnerId())->find($actor->employee_id)
            : null;
        $employee ??= Employee::query()->where('user_id', $actor->accountOwnerId())->where(function ($query) use ($actor): void {
            $actor->email ? $query->where('email', $actor->email) : $query->whereRaw('1 = 0');
            if ($actor->phone) {
                $query->orWhere('phone', $actor->phone);
            }
        })->first();
        if (! $employee || $employee->id !== $expectedEmployeeId) {
            throw ValidationException::withMessages(['approval' => 'Anda bukan approver untuk tahap ini.']);
        }
    }

    private function defaultFirst(Employee $requester, ?Collection $companyEmployees = null): ?int
    {
        if ($companyEmployees !== null) {
            $manager = $companyEmployees->get($requester->manager_id);
            if ($manager && $manager->is_active && (int) $manager->id !== (int) $requester->id) {
                return (int) $manager->id;
            }

            $parentPositionId = $requester->position?->parent_position_id;
            if ($parentPositionId !== null) {
                $parentPositionEmployee = $companyEmployees->first(
                    fn ($employee) => $employee->is_active
                        && (int) $employee->id !== (int) $requester->id
                        && (int) $employee->position_id === (int) $parentPositionId
                );
                if ($parentPositionEmployee) {
                    return (int) $parentPositionEmployee->id;
                }
            }

            return $companyEmployees->first(fn ($employee) => $employee->is_active && $employee->division_id === $requester->division_id && (string) $employee->position?->level === '1')?->id;
        }
        if ($requester->manager_id && (int) $requester->manager_id !== (int) $requester->id) {
            $managerId = Employee::query()->where('user_id', $requester->user_id)
                ->whereKey($requester->manager_id)->where('is_active', true)->value('id');
            if ($managerId !== null) {
                return (int) $managerId;
            }
        }

        $requester->loadMissing('position:id,level,parent_position_id');
        if ($requester->position?->parent_position_id !== null) {
            $parentPositionEmployeeId = Employee::query()
                ->where('user_id', $requester->user_id)
                ->where('position_id', $requester->position->parent_position_id)
                ->where('is_active', true)
                ->whereKeyNot($requester->id)
                ->value('id');
            if ($parentPositionEmployeeId !== null) {
                return (int) $parentPositionEmployeeId;
            }
        }

        return Employee::query()->where('user_id', $requester->user_id)->where('division_id', $requester->division_id)->where('is_active', true)
            ->whereHas('position', fn ($query) => $query->where('level', '1'))->value('id');
    }

    private function defaultSecond(int $ownerId, ?Collection $companyEmployees = null): ?int
    {
        if ($companyEmployees !== null) {
            return $companyEmployees->first(fn ($employee) => $employee->is_active && (string) $employee->position?->level === '0')?->id;
        }

        return Employee::query()->where('user_id', $ownerId)->where('is_active', true)->whereHas('position', fn ($query) => $query->where('level', '0'))->value('id');
    }

    private function typeFor(Model $request): string
    {
        return match ($request::class) {
            AttendanceCorrectionRequest::class => 'attendance', LeaveRequest::class => 'leave', OvertimeRequest::class => 'overtime', ShiftChangeRequest::class => 'shift_change'
        };
    }

    public function hasApprovalLine(?Employee $employee): bool
    {
        if (! $employee) {
            return false;
        }

        if ($employee->directReports()->exists()) {
            return true;
        }

        $employee->loadMissing('position');
        if ($employee->position && in_array((string) $employee->position->level, ['0', '1'], true)) {
            return true;
        }

        $isConfiguredInSettings = ApprovalSetting::query()
            ->where('user_id', $employee->user_id)
            ->where(function ($query) use ($employee) {
                $query->where('first_approver_employee_id', $employee->id)
                    ->orWhere('second_approver_employee_id', $employee->id);
            })
            ->exists();

        if ($isConfiguredInSettings) {
            return true;
        }

        $union = null;
        foreach ([AttendanceCorrectionRequest::class, LeaveRequest::class, OvertimeRequest::class, ShiftChangeRequest::class] as $model) {
            $query = $model::query()
                ->where('user_id', $employee->user_id)
                ->where(function ($query) use ($employee): void {
                    $query->where('first_approver_employee_id', $employee->id)
                        ->orWhere('second_approver_employee_id', $employee->id);
                })
                ->selectRaw('1 as matched')
                ->toBase();
            $union = $union === null ? $query : $union->unionAll($query);
        }

        return \Illuminate\Support\Facades\DB::query()->fromSub($union, 'portal_approval_lines')->exists();
    }

    private function legacyApprovalLevels(Model $request): int
    {
        if (! $request instanceof LeaveRequest) {
            return 1;
        }

        return (int) (LeavePolicy::query()
            ->where('user_id', $request->user_id)
            ->where('leave_type', $request->leave_type)
            ->where('is_active', true)
            ->value('approval_levels') ?: 1);
    }
}
