<?php

namespace App\Services;

use App\Models\ApprovalDelegation;
use App\Models\ApprovalSetting;
use App\Models\AttendanceCorrectionRequest;
use App\Models\Employee;
use App\Models\LeavePolicy;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\ShiftChangeRequest;
use App\Models\User;
use Carbon\CarbonInterface;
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
        $delegatedFrom = $this->ensureActor($actor, $expectedId ? (int) $expectedId : null, $this->typeFor($request));

        if ((int) $request->approval_levels === 2 && $stage === 0) {
            $request->update([
                'approval_stage' => 1,
                'first_approved_by' => $actor->id,
                'first_approved_at' => now(),
                'rejection_reason' => null,
                'escalated_at' => null,
                'delegated_from_employee_id' => $delegatedFrom,
            ]);

            return self::ADVANCED;
        }

        if ($delegatedFrom !== null) {
            $request->update(['delegated_from_employee_id' => $delegatedFrom]);
        }

        return self::FINAL;
    }

    public function reject(Model $request, User $actor, string $reason): void
    {
        if ($request->status !== 'pending') {
            throw ValidationException::withMessages(['approval' => 'Request sudah diproses.']);
        }
        $expectedId = (int) $request->approval_stage === 0 ? $request->first_approver_employee_id : $request->second_approver_employee_id;
        $delegatedFrom = $this->ensureActor($actor, $expectedId ? (int) $expectedId : null, $this->typeFor($request));
        $request->update([
            'status' => 'rejected',
            'approved_by' => $actor->id,
            'approved_at' => now(),
            ($request instanceof OvertimeRequest ? 'notes' : 'rejection_reason') => $reason,
            'rejection_stage' => (int) $request->approval_stage + 1,
            'delegated_from_employee_id' => $delegatedFrom,
        ]);
    }

    /**
     * Return active delegator employee IDs for which the given delegate can act on the request type.
     *
     * @return list<int>
     */
    public function activeDelegatorIdsFor(Employee $delegate, string $requestType, ?CarbonInterface $asOf = null): array
    {
        return ApprovalDelegation::forAccount((int) $delegate->user_id)
            ->where('delegate_employee_id', $delegate->id)
            ->activeOn($asOf)
            ->get(['delegator_employee_id', 'request_types'])
            ->filter(fn (ApprovalDelegation $delegation): bool => $delegation->appliesTo($requestType))
            ->pluck('delegator_employee_id')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Returns delegator employee ID if acting via active delegation, or null if direct/admin.
     */
    private function ensureActor(User $actor, ?int $expectedEmployeeId, string $requestType): ?int
    {
        if ($actor->role !== 'user') {
            return null;
        }

        $employee = $this->resolveActorEmployee($actor);
        if (! $employee || ! $expectedEmployeeId) {
            throw ValidationException::withMessages(['approval' => 'Anda bukan approver untuk tahap ini.']);
        }

        if ($employee->id === $expectedEmployeeId) {
            return null;
        }

        $delegatorIds = $this->activeDelegatorIdsFor($employee, $requestType);
        if (in_array($expectedEmployeeId, $delegatorIds, true)) {
            return $expectedEmployeeId;
        }

        throw ValidationException::withMessages(['approval' => 'Anda bukan approver untuk tahap ini.']);
    }

    private function resolveActorEmployee(User $actor): ?Employee
    {
        $ownerId = $actor->accountOwnerId();
        $employee = $actor->employee_id
            ? Employee::forAccount($ownerId)->withoutGlobalScope('sub_user_sub_company_records')->find($actor->employee_id)
            : null;

        return $employee ?? Employee::forAccount($ownerId)
            ->withoutGlobalScope('sub_user_sub_company_records')
            ->where(function ($query) use ($actor): void {
                $actor->email ? $query->where('email', $actor->email) : $query->whereRaw('1 = 0');
                if ($actor->phone) {
                    $query->orWhere('phone', $actor->phone);
                }
            })
            ->first();
    }

    private function defaultFirst(Employee $requester, ?Collection $companyEmployees = null): ?int
    {
        if (! $requester->manager_id || (int) $requester->manager_id === (int) $requester->id) {
            return null;
        }

        if ($companyEmployees !== null) {
            $manager = $companyEmployees->get($requester->manager_id);

            return $manager && $manager->is_active && (int) $manager->user_id === (int) $requester->user_id
                ? (int) $manager->id : null;
        }

        $managerId = Employee::query()
            ->where('user_id', $requester->user_id)
            ->whereKey($requester->manager_id)
            ->where('is_active', true)
            ->value('id');

        return $managerId !== null ? (int) $managerId : null;
    }

    private function defaultSecond(int $ownerId, ?Collection $companyEmployees = null): ?int
    {
        if ($companyEmployees !== null) {
            return $companyEmployees->first(fn ($employee) => $employee->is_active && (string) $employee->position?->level === '0')?->id;
        }

        return Employee::query()->where('user_id', $ownerId)->where('is_active', true)->whereHas('position', fn ($query) => $query->where('level', '0'))->value('id');
    }

    public function typeFor(Model $request): string
    {
        return match ($request::class) {
            AttendanceCorrectionRequest::class => 'attendance',
            LeaveRequest::class => 'leave',
            OvertimeRequest::class => 'overtime',
            ShiftChangeRequest::class => 'shift_change',
            \App\Models\BusinessTrip::class => 'business_trip',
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
                    ->orWhere('second_approver_employee_id', $employee->id)
                    ->orWhere('escalation_approver_employee_id', $employee->id);
            })
            ->exists();

        if ($isConfiguredInSettings) {
            return true;
        }

        $isActiveDelegate = ApprovalDelegation::forAccount((int) $employee->user_id)
            ->where('delegate_employee_id', $employee->id)
            ->activeOn()
            ->exists();

        if ($isActiveDelegate) {
            return true;
        }

        $union = null;
        foreach ([AttendanceCorrectionRequest::class, LeaveRequest::class, OvertimeRequest::class, ShiftChangeRequest::class, \App\Models\BusinessTrip::class] as $model) {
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
