<?php

namespace App\Http\Controllers\Api\Mobile\V1\Concerns;

use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

trait GuardsDuplicateEmployeeRequests
{
    private function withEmployeeSubmissionLock(int $ownerId, int $employeeId, Closure $submit): JsonResponse
    {
        return DB::transaction(function () use ($ownerId, $employeeId, $submit): JsonResponse {
            Employee::query()->select('id')->where('user_id', $ownerId)->whereKey($employeeId)->lockForUpdate()->firstOrFail();

            return $submit();
        });
    }

    private function guardDuplicateLeave(int $ownerId, array $data, ?int $ignoreId = null): void
    {
        if (! in_array($data['status'], ['pending', 'approved'], true)) {
            return;
        }
        $start = Carbon::parse($data['start_date'])->toDateString();
        $endExclusive = Carbon::parse($data['end_date'])->addDay()->toDateString();
        $duplicate = LeaveRequest::query()->where('user_id', $ownerId)->where('employee_id', $data['employee_id'])
            ->whereIn('status', ['pending', 'approved'])
            ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->where('start_date', '<', $endExclusive)->where('end_date', '>=', $start)->exists();
        if ($duplicate) {
            throw ValidationException::withMessages(['start_date' => 'Sudah ada pengajuan cuti/izin pending atau disetujui pada rentang tanggal tersebut.']);
        }
    }

    private function guardDuplicateOvertime(int $ownerId, array $data, ?int $ignoreId = null): void
    {
        if (! in_array($data['status'], ['pending', 'approved'], true)) {
            return;
        }
        $date = Carbon::parse($data['work_date']);
        $query = OvertimeRequest::query()->where('user_id', $ownerId)->where('employee_id', $data['employee_id'])
            ->whereIn('status', ['pending', 'approved'])
            ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->where('work_date', '>=', $date->toDateString())->where('work_date', '<', $date->copy()->addDay()->toDateString())
            ->where('is_event', (bool) ($data['is_event'] ?? false));
        if ($data['is_event'] ?? false) {
            $query->where('event_name', $data['event_name'] ?? null);
        }
        foreach (['start_time', 'end_time'] as $field) {
            if (empty($data[$field])) {
                $query->where(fn ($query) => $query->whereNull($field)->orWhere($field, ''));
            } else {
                $time = Carbon::parse($data[$field]);
                $query->whereIn($field, [$time->format('H:i'), $time->format('H:i:s')]);
            }
        }
        if ($query->exists()) {
            throw ValidationException::withMessages(['work_date' => 'Pengajuan lembur dengan tanggal, jam, dan jenis/event yang sama sudah pending atau disetujui.']);
        }
    }
}
