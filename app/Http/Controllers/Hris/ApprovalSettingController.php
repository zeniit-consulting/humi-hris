<?php

namespace App\Http\Controllers\Hris;

use App\Http\Controllers\Controller;
use App\Models\ApprovalDelegation;
use App\Models\ApprovalEscalationLog;
use App\Models\ApprovalSetting;
use App\Models\Employee;
use App\Services\ApprovalEscalationService;
use App\Services\PendingApproverSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ApprovalSettingController extends Controller
{
    public function index(Request $request): Response
    {
        $ownerId = $request->user()->accountOwnerId();
        $settings = collect(ApprovalSetting::TYPES)->map(function (string $type) use ($ownerId): array {
            $setting = ApprovalSetting::query()->firstOrCreate(['user_id' => $ownerId, 'request_type' => $type]);

            return [
                'request_type' => $type,
                'two_line_enabled' => $setting->two_line_enabled,
                'first_approver_employee_id' => $setting->first_approver_employee_id,
                'second_approver_employee_id' => $setting->second_approver_employee_id,
                'sla_hours' => $setting->sla_hours,
                'escalation_approver_employee_id' => $setting->escalation_approver_employee_id,
                'syncable_count' => app(PendingApproverSyncService::class)->candidates($ownerId, $type)->count(),
            ];
        });

        $delegations = ApprovalDelegation::forAccount($ownerId)
            ->with([
                'delegator:id,employee_code,first_name,last_name',
                'delegate:id,employee_code,first_name,last_name',
            ])
            ->orderByDesc('is_active')
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get()
            ->map(function (ApprovalDelegation $delegation): array {
                $today = today()->toDateString();
                $start = $delegation->start_date?->toDateString() ?? '';
                $end = $delegation->end_date?->toDateString() ?? '';
                $state = ! $delegation->is_active
                    ? 'inactive'
                    : ($today < $start ? 'scheduled' : ($today > $end ? 'expired' : 'active'));

                return [
                    'id' => $delegation->id,
                    'delegator_name' => $delegation->delegator ? "{$delegation->delegator->employee_code} - {$delegation->delegator->full_name}" : '-',
                    'delegate_name' => $delegation->delegate ? "{$delegation->delegate->employee_code} - {$delegation->delegate->full_name}" : '-',
                    'request_types' => $delegation->request_types ?? [],
                    'start_date' => $start,
                    'end_date' => $end,
                    'is_active' => (bool) $delegation->is_active,
                    'state' => $state,
                    'reason' => $delegation->reason,
                ];
            })
            ->values();

        $escalationLogs = ApprovalEscalationLog::forAccount($ownerId)
            ->with([
                'fromEmployee:id,employee_code,first_name,last_name',
                'toEmployee:id,employee_code,first_name,last_name',
            ])
            ->orderByDesc('escalated_at')
            ->orderByDesc('id')
            ->limit(20)
            ->get()
            ->map(fn (ApprovalEscalationLog $log): array => [
                'id' => $log->id,
                'request_type' => $log->request_type,
                'request_id' => $log->request_id,
                'stage' => $log->stage,
                'from_name' => $log->fromEmployee?->full_name ?? '-',
                'to_name' => $log->toEmployee?->full_name ?? '-',
                'sla_hours' => $log->sla_hours,
                'escalated_at' => $log->escalated_at?->format('d M Y H:i') ?? '-',
            ])
            ->values();

        return Inertia::render('hris/approval-settings/index', [
            'settings' => $settings,
            'delegations' => $delegations,
            'escalationLogs' => $escalationLogs,
            'employees' => Employee::query()
                ->where('user_id', $ownerId)
                ->where('is_active', true)
                ->with(['division:id,name', 'position:id,name,level'])
                ->orderBy('first_name')
                ->get()
                ->map(fn (Employee $employee) => [
                    'id' => $employee->id,
                    'label' => $employee->employee_code.' - '.$employee->full_name.' · '.($employee->position?->name ?? '-'),
                ]),
        ]);
    }

    public function update(Request $request, string $type): RedirectResponse
    {
        abort_unless(in_array($type, ApprovalSetting::TYPES, true), 404);
        $ownerId = $request->user()->accountOwnerId();
        $data = $request->validate([
            'two_line_enabled' => ['required', 'boolean'],
            'first_approver_employee_id' => ['nullable', 'integer', Rule::exists('employees', 'id')->where('user_id', $ownerId)->where('is_active', true)],
            'second_approver_employee_id' => ['nullable', 'integer', Rule::exists('employees', 'id')->where('user_id', $ownerId)->where('is_active', true)],
            'sla_hours' => ['nullable', 'integer', 'min:1', 'max:720'],
            'escalation_approver_employee_id' => ['nullable', 'integer', Rule::exists('employees', 'id')->where('user_id', $ownerId)->where('is_active', true)],
        ]);
        ApprovalSetting::query()->updateOrCreate(['user_id' => $ownerId, 'request_type' => $type], $data);

        return back()->with('success', 'Pengaturan approval diperbarui.');
    }

    public function sync(Request $request, string $type, PendingApproverSyncService $sync): RedirectResponse
    {
        abort_unless(in_array($type, ApprovalSetting::TYPES, true), 404);
        $module = ['attendance' => 'attendances', 'leave' => 'leaves', 'overtime' => 'overtimes', 'shift_change' => 'schedules', 'business_trip' => 'payrolls'][$type];
        abort_unless($request->user()->hasModulePermission($module), 403);
        $result = $sync->sync($request->user()->accountOwnerId(), $type);

        return to_route('hris.approval-settings.index')->with('success', sprintf('Sync approver selesai: %d pengajuan diperiksa, %d diperbarui, %d sudah sesuai, %d dilewati karena data berubah atau approver aktif belum lengkap. Pengajuan yang sudah diproses tidak diubah.', $result['checked'], $result['updated'], $result['unchanged'], $result['skipped']));
    }

    public function storeDelegation(Request $request): RedirectResponse
    {
        $ownerId = $request->user()->accountOwnerId();
        $data = $request->validate([
            'delegator_employee_id' => ['required', 'integer', Rule::exists('employees', 'id')->where('user_id', $ownerId)->where('is_active', true)],
            'delegate_employee_id' => ['required', 'integer', 'different:delegator_employee_id', Rule::exists('employees', 'id')->where('user_id', $ownerId)->where('is_active', true)],
            'request_types' => ['nullable', 'array'],
            'request_types.*' => ['string', Rule::in(ApprovalSetting::TYPES)],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        ApprovalDelegation::forAccount($ownerId)->create([
            'user_id' => $ownerId,
            'delegator_employee_id' => $data['delegator_employee_id'],
            'delegate_employee_id' => $data['delegate_employee_id'],
            'request_types' => empty($data['request_types']) ? null : array_values(array_unique($data['request_types'])),
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'is_active' => true,
            'reason' => isset($data['reason']) ? trim((string) $data['reason']) ?: null : null,
            'created_by_user_id' => $request->user()->id,
        ]);

        return back()->with('success', 'Delegasi approval berhasil ditambahkan.');
    }

    public function toggleDelegation(Request $request, ApprovalDelegation $delegation): RedirectResponse
    {
        $ownerId = $request->user()->accountOwnerId();
        abort_unless((int) $delegation->user_id === $ownerId, 404);

        $delegation->update(['is_active' => ! $delegation->is_active]);

        return back()->with('success', $delegation->is_active ? 'Delegasi approval diaktifkan.' : 'Delegasi approval dinonaktifkan.');
    }

    public function destroyDelegation(Request $request, ApprovalDelegation $delegation): RedirectResponse
    {
        $ownerId = $request->user()->accountOwnerId();
        abort_unless((int) $delegation->user_id === $ownerId, 404);

        $delegation->delete();

        return back()->with('success', 'Delegasi approval dihapus.');
    }

    public function escalateNow(Request $request, ApprovalEscalationService $service): RedirectResponse
    {
        $result = $service->escalateOverdue($request->user()->accountOwnerId());

        return back()->with(
            'success',
            "Auto-eskalasi selesai: {$result['checked']} diperiksa, {$result['escalated']} dieskalasi, {$result['skipped']} dilewati.",
        );
    }
}
