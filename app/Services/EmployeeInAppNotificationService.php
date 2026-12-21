<?php

namespace App\Services;

use App\Models\EmployeeInAppNotification;
use App\Models\PayrollRun;
use Illuminate\Support\Carbon;

class EmployeeInAppNotificationService
{
    public const REQUEST_TYPES = [
        \App\Models\BusinessTrip::class => ['key' => 'business_trip', 'label' => 'Perjalanan Dinas', 'url' => '/portal/business-trips', 'date' => 'start_date'],
        \App\Models\LeaveRequest::class => ['key' => 'leave', 'label' => 'Cuti/Izin', 'url' => '/portal/leaves', 'date' => 'start_date'],
        \App\Models\OvertimeRequest::class => ['key' => 'overtime', 'label' => 'Lembur', 'url' => '/portal/overtimes', 'date' => 'work_date'],
        \App\Models\AttendanceCorrectionRequest::class => ['key' => 'attendance', 'label' => 'Lupa Absen', 'url' => '/portal/attendance-request', 'date' => 'attendance_date'],
        \App\Models\ShiftChangeRequest::class => ['key' => 'shift', 'label' => 'Ubah Jadwal', 'url' => '/portal/shift-change', 'date' => 'requested_date'],
    ];

    public function archivePreviousDecision(\Illuminate\Database\Eloquent\Model $request, string $previousStatus): void
    {
        $type = self::REQUEST_TYPES[$request::class] ?? null;
        if (! $type || ! in_array($previousStatus, ['approved', 'rejected'], true)) {
            return;
        }
        $key = 'decision:'.$type['key'].':'.$request->id.':'.$previousStatus;
        $notification = EmployeeInAppNotification::query()->where('user_id', $request->user_id)
            ->where('employee_id', $request->employee_id)->where('source_key', $key)->first(['id', 'source_key']);
        if ($notification) {
            // Retain the old notice while allowing a new decision after resubmission.
            $notification->update(['source_key' => $key.':history:'.$notification->id]);
        }
    }

    public function requestDecided(\Illuminate\Database\Eloquent\Model $request): void
    {
        $type = self::REQUEST_TYPES[$request::class] ?? null;
        if ($request instanceof \App\Models\AttendanceCorrectionRequest && $request->request_type === QuotaEarlyLeaveService::TYPE) {
            $type['label'] = 'Pulang Mendahului';
            $type['url'] = '/portal';
        }
        if (! $type || ! in_array($request->status, ['approved', 'rejected'], true) || ! $request->employee_id || ! $request->user_id) {
            return;
        }
        if (! \App\Models\Employee::withoutGlobalScopes()->where('user_id', $request->user_id)->whereKey($request->employee_id)->exists()) {
            return;
        }
        $decision = $request->status === 'approved' ? 'disetujui' : 'ditolak';
        $date = Carbon::parse($request->{$type['date']})->toDateString();
        if ($request instanceof \App\Models\LeaveRequest && $request->end_date) {
            $date .= ' sampai '.$request->end_date->toDateString();
        }
        $message = 'Pengajuan '.$type['label'].' tanggal '.$date.' telah '.$decision.'.';
        if ($request->status === 'rejected') {
            $reason = trim((string) ($request instanceof \App\Models\OvertimeRequest ? $request->notes : $request->rejection_reason));
            if ($reason !== '') {
                $message .= ' Alasan: '.$reason;
            }
        }
        $this->insert([$this->row(
            (int) $request->user_id, (int) $request->employee_id,
            'decision:'.$type['key'].':'.$request->id.':'.$request->status,
            'request_'.$request->status, 'Pengajuan '.$type['label'].' '.$decision, $message, $type['url'],
        )]);
    }

    public function inbox(int $ownerId, int $employeeId): array
    {
        $query = EmployeeInAppNotification::query()->where('user_id', $ownerId)->where('employee_id', $employeeId);

        return [
            'items' => (clone $query)->orderByRaw('read_at IS NOT NULL')->latest('id')->limit(20)->get(['id', 'type', 'title', 'message', 'url', 'read_at', 'created_at']),
            'unread_count' => (clone $query)->whereNull('read_at')->count(),
        ];
    }

    public function payrollReleased(PayrollRun $run): void
    {
        if (! $run->isReleased()) {
            return;
        }
        $rows = [];
        foreach ($run->items()->pluck('employee_id')->unique() as $id) {
            $rows[] = $this->row((int) $run->user_id, (int) $id, 'payroll:'.$run->id, 'payroll_released', 'Payroll sudah dirilis', 'Payroll periode '.$run->period.' sudah dirilis. Buka halaman payroll untuk melihat rinciannya.', '/portal/payroll');
        }
        $this->insert($rows);
    }

    public function schedulesCreated(int $ownerId, array $schedules): void
    {
        $rows = [];
        foreach (collect($schedules)->groupBy('employee_id') as $employeeId => $entries) {
            $content = $entries->map(fn ($row) => [
                'date' => Carbon::parse($row['work_date'])->toDateString(), 'shift' => $row['shift_code'],
                'start' => empty($row['start_time']) ? null : Carbon::parse($row['start_time'])->format('H:i:s'), 'end' => empty($row['end_time']) ? null : Carbon::parse($row['end_time'])->format('H:i:s'),
                'off' => (bool) ($row['is_day_off'] ?? false), 'wfa' => (bool) ($row['is_wfa'] ?? false),
            ])->sortBy('date')->values();
            $from = $content->first()['date'];
            $to = $content->last()['date'];
            $rows[] = $this->row($ownerId, (int) $employeeId, 'schedule:'.hash('sha256', $content->toJson()), 'schedule_created', 'Jadwal kerja sudah tersedia', 'Jadwal kerja tanggal '.$from.' sampai '.$to.' sudah disimpan. Silakan periksa jadwal Anda.', '/portal/attendance');
        }
        $this->insert($rows);
    }

    private function row(int $ownerId, int $employeeId, string $key, string $type, string $title, string $message, string $url): array
    {
        return ['user_id' => $ownerId, 'employee_id' => $employeeId, 'source_key' => $key, 'type' => $type, 'title' => $title, 'message' => $message, 'url' => $url, 'read_at' => null, 'created_at' => now(), 'updated_at' => now()];
    }

    private function insert(array $rows): void
    {
        foreach (array_chunk($rows, 300) as $chunk) {
            EmployeeInAppNotification::query()->insertOrIgnore($chunk);
        }
    }
}
