<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\AttendanceSettingUpdateRequest;
use App\Models\CompanySetting;
use App\Models\Employee;
use App\Services\AttendanceStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceSettingController extends Controller
{
    public function edit(Request $request): Response
    {
        $setting = $this->settingFor($request);

        $cutoffDay = (string) ($setting->payroll_cutoff_day ?? $setting->attendance_revision_cutoff_day ?? 'end_of_month');

        $employees = Employee::query()
            ->withoutGlobalScopes()
            ->where('user_id', $request->user()->accountOwnerId())
            ->where('is_active', true)
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get(['id', 'employee_code', 'first_name', 'last_name'])
            ->map(fn ($emp) => [
                'id' => $emp->id,
                'label' => trim("{$emp->employee_code} - {$emp->first_name} {$emp->last_name}"),
            ]);

        return Inertia::render('settings/attendance', [
            'employees' => $employees,
            'settings' => [
                'missing_clock_out_request_days' => $setting->missing_clock_out_request_days ?? 2,
                'require_face_recognition' => (bool) ($setting->require_face_recognition ?? false),
                'require_attendance_photo' => (bool) ($setting->require_attendance_photo ?? false),
                'allowed_leave_types' => $setting->allowed_leave_types ?? \App\Models\CompanySetting::DEFAULT_LEAVE_TYPES,
                'backup_attendance_enabled' => (bool) ($setting->backup_attendance_enabled ?? false),
                'break_tracking_enabled' => (bool) ($setting->break_tracking_enabled ?? false),
                'attendance_revision_cutoff_day' => $cutoffDay,
                'payroll_cutoff_day' => $cutoffDay,
                'payroll_cutoff_anchor_date' => $setting->payroll_cutoff_anchor_date?->toDateString(),
                'payroll_cutoff_working_days' => (int) ($setting->payroll_cutoff_working_days ?? $setting->active_working_days ?? 22),
                'payroll_cutoff_workweek' => (string) ($setting->payroll_cutoff_workweek ?? ($setting->working_days_type === '6_days' ? '6_days' : '5_days')),
                'payroll_cutoff_skip_holidays' => (bool) ($setting->payroll_cutoff_skip_holidays ?? true),
                'late_penalty_enabled' => (bool) ($setting->late_penalty_enabled ?? false),
                'late_tolerance_minutes' => (int) ($setting->late_tolerance_minutes ?? 15),
                'late_penalty_type' => $setting->late_penalty_type ?? 'tiered',
                'late_penalty_tiers' => $setting->late_penalty_tiers ?? [
                    ['from_minute' => 1, 'to_minute' => 15, 'penalty_amount' => 0, 'description' => 'Toleransi'],
                    ['from_minute' => 16, 'to_minute' => 30, 'penalty_amount' => 20000, 'description' => 'Terlambat 16-30 menit'],
                    ['from_minute' => 31, 'to_minute' => 60, 'penalty_amount' => 50000, 'description' => 'Terlambat 31-60 menit'],
                ],
                'late_base_penalty_minutes' => (int) ($setting->late_base_penalty_minutes ?? 15),
                'late_base_penalty_amount' => (float) ($setting->late_base_penalty_amount ?? 0),
                'late_incremental_penalty_amount' => (float) ($setting->late_incremental_penalty_amount ?? 0),
                'late_incremental_unit_minutes' => (int) ($setting->late_incremental_unit_minutes ?? 1),
                'early_leave_penalty_enabled' => (bool) ($setting->early_leave_penalty_enabled ?? false),
                'early_leave_tolerance_minutes' => (int) ($setting->early_leave_tolerance_minutes ?? 0),
                'early_leave_penalty_type' => $setting->early_leave_penalty_type ?? 'tiered',
                'early_leave_penalty_tiers' => $setting->early_leave_penalty_tiers ?? [
                    ['from_minute' => 1, 'to_minute' => 30, 'penalty_amount' => 15000, 'description' => 'Pulang awal 1-30 menit'],
                    ['from_minute' => 31, 'to_minute' => 60, 'penalty_amount' => 30000, 'description' => 'Pulang awal 31-60 menit'],
                    ['from_minute' => 61, 'to_minute' => 120, 'penalty_amount' => 50000, 'description' => 'Pulang awal 61-120 menit'],
                ],
                'early_leave_base_penalty_minutes' => (int) ($setting->early_leave_base_penalty_minutes ?? 30),
                'early_leave_base_penalty_amount' => (float) ($setting->early_leave_base_penalty_amount ?? 25000),
                'early_leave_incremental_penalty_amount' => (float) ($setting->early_leave_incremental_penalty_amount ?? 15000),
                'early_leave_incremental_unit_minutes' => (int) ($setting->early_leave_incremental_unit_minutes ?? 30),
                'late_half_day_enabled' => (bool) ($setting->late_half_day_enabled ?? false),
                'late_half_day_cutoff_minutes' => (int) ($setting->late_half_day_cutoff_minutes ?? 60),
                'late_half_day_penalty_amount' => (float) ($setting->late_half_day_penalty_amount ?? 0),
                'late_half_day_penalty_type' => $setting->late_half_day_penalty_type ?? 'prorate_half_day',
                'late_half_day_deduct_leave' => (bool) ($setting->late_half_day_deduct_leave ?? false),
                'unrecorded_cutoff_penalty_enabled' => (bool) ($setting->unrecorded_cutoff_penalty_enabled ?? false),
                'active_working_days' => (int) ($setting->active_working_days ?? 22),
                'work_hour_quota_enabled' => (bool) ($setting->work_hour_quota_enabled ?? true),
                'weekly_work_hour_quota' => (float) ($setting->weekly_work_hour_quota ?? 40),
                'work_hour_quota_rounding' => (string) ($setting->work_hour_quota_rounding ?? '30_minutes'),
            ],
        ]);
    }

    public function update(AttendanceSettingUpdateRequest $request, AttendanceStatusService $statusService): RedirectResponse
    {
        $validated = $request->validated();
        if (isset($validated['attendance_revision_cutoff_day'])) {
            $validated['payroll_cutoff_day'] = $validated['attendance_revision_cutoff_day'];
        }

        if ($request->has('backup_attendance_enabled')) {
            $validated['backup_attendance_enabled'] = $request->boolean('backup_attendance_enabled');
        }

        if ($request->has('break_tracking_enabled')) {
            $validated['break_tracking_enabled'] = $request->boolean('break_tracking_enabled');
        }

        if ($request->has('work_hour_quota_enabled')) {
            $validated['work_hour_quota_enabled'] = $request->boolean('work_hour_quota_enabled');
        }

        if ($request->has('early_leave_penalty_enabled')) {
            $validated['early_leave_penalty_enabled'] = $request->boolean('early_leave_penalty_enabled');
        }

        if (isset($validated['late_penalty_tiers']) && is_array($validated['late_penalty_tiers'])) {
            $validated['late_penalty_tiers'] = $this->sanitizePenaltyTiers($validated['late_penalty_tiers']);
        }

        if (isset($validated['early_leave_penalty_tiers']) && is_array($validated['early_leave_penalty_tiers'])) {
            $validated['early_leave_penalty_tiers'] = $this->sanitizePenaltyTiers($validated['early_leave_penalty_tiers']);
        }

        $ownerId = $request->user()->accountOwnerId();
        $this->settingFor($request)->update($validated);

        if (isset($validated['late_tolerance_minutes'])) {
            \App\Models\WorkShift::query()
                ->where('user_id', $ownerId)
                ->update(['late_tolerance_minutes' => (int) $validated['late_tolerance_minutes']]);
        }

        // Auto-sync lateness for existing attendances of current month
        $statusService->syncLateness(
            $ownerId,
            now()->startOfMonth()->toDateString(),
            now()->endOfMonth()->toDateString()
        );

        return to_route('settings.attendance.edit')
            ->with('success', 'Pengaturan absensi berhasil diperbarui.');
    }

    public function syncLateness(Request $request, AttendanceStatusService $statusService): RedirectResponse
    {
        $ownerId = $request->user()->accountOwnerId();

        $validated = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'date' => ['nullable', 'date'],
            'employee_id' => ['nullable', 'integer', Rule::exists('employees', 'id')->where('user_id', $ownerId)],
            'all' => ['nullable', 'boolean'],
        ]);

        $startDate = $validated['start_date'] ?? $validated['date'] ?? null;
        $endDate = $validated['end_date'] ?? $validated['date'] ?? $startDate;

        if (! empty($validated['all'])) {
            $startDate = null;
            $endDate = null;
        }

        $employeeId = ! empty($validated['employee_id']) ? (int) $validated['employee_id'] : null;

        $result = $statusService->syncLateness($ownerId, $startDate, $endDate, $employeeId);

        $rangeInfo = $startDate && $endDate
            ? ($startDate === $endDate ? "tanggal {$startDate}" : "rentang {$startDate} s/d {$endDate}")
            : ($startDate ? "tanggal {$startDate}" : 'seluruh data presensi');

        $detailParts = ["{$result['total']} data diperiksa", "{$result['updated']} diperbarui", "{$result['late']} terlambat", "{$result['on_time']} tepat waktu", "{$result['penalty_updated']} nominal denda keterlambatan diperbarui"];
        if ($result['leave_deducted'] > 0) {
            $detailParts[] = "{$result['leave_deducted']} saldo cuti dipotong (setengah hari)";
        }

        return to_route('settings.attendance.edit')
            ->with('success', "Sinkronisasi keterlambatan selesai ({$rangeInfo}): ".implode(', ', $detailParts).'.');
    }

    /**
     * Clean and sort tiered penalty definitions by starting minute.
     *
     * @param  array<int, array<string, mixed>>  $tiers
     * @return array<int, array{from_minute: int, to_minute: int|null, penalty_amount: float, description: string|null}>
     */
    private function sanitizePenaltyTiers(array $tiers): array
    {
        $cleaned = [];
        foreach ($tiers as $tier) {
            if (! isset($tier['from_minute']) || $tier['from_minute'] === '') {
                continue;
            }
            $cleaned[] = [
                'from_minute' => (int) $tier['from_minute'],
                'to_minute' => isset($tier['to_minute']) && $tier['to_minute'] !== '' && $tier['to_minute'] !== null
                    ? (int) $tier['to_minute']
                    : null,
                'penalty_amount' => isset($tier['penalty_amount']) ? (float) $tier['penalty_amount'] : 0.0,
                'description' => isset($tier['description']) ? trim((string) $tier['description']) : null,
            ];
        }

        usort($cleaned, fn ($a, $b) => $a['from_minute'] <=> $b['from_minute']);

        return $cleaned;
    }

    private function settingFor(Request $request): CompanySetting
    {
        return CompanySetting::query()->firstOrCreate(
            ['user_id' => $request->user()->accountOwnerId()],
            ['name' => 'Perusahaan'],
        );
    }
}
