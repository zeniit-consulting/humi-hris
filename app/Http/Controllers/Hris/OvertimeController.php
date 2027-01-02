<?php

namespace App\Http\Controllers\Hris;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hris\StoreOvertimeRequest;
use App\Http\Requests\Hris\UpdateOvertimeRequest;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\EmployeeSchedule;
use App\Models\OvertimeRequest;
use App\Models\WorkShift;
use App\Services\ApprovalWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Inertia\Inertia;
use Inertia\Response;

class OvertimeController extends Controller
{
    /**
     * Display overtime management page.
     */
    public function index(Request $request): Response
    {
        $ownerId = $request->user()->accountOwnerId();

        $validated = $request->validate([
            'status' => ['nullable', 'string'],
            'employee_id' => ['nullable', 'integer', Rule::exists('employees', 'id')->where('user_id', $ownerId)],
            'date' => ['nullable', 'date'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'sort_dir' => ['nullable', 'in:asc,desc'],
            'per_page' => ['nullable', 'in:10,25,50'],
        ]);

        $perPage = in_array((int) ($validated['per_page'] ?? $request->input('per_page')), [10, 25, 50], true)
            ? (int) ($validated['per_page'] ?? $request->input('per_page'))
            : 10;

        $startDate = $validated['start_date'] ?? $validated['date'] ?? null;
        $endDate = $validated['end_date'] ?? $validated['date'] ?? $startDate;

        $filters = [
            'status' => $validated['status'] ?? '',
            'employee_id' => isset($validated['employee_id']) ? (string) $validated['employee_id'] : '',
            'date' => $startDate ?? '',
            'start_date' => $startDate ?? '',
            'end_date' => $endDate ?? '',
            'sort_dir' => $validated['sort_dir'] ?? 'desc',
            'per_page' => $perPage,
        ];

        $overtimesPaginator = OvertimeRequest::query()
            ->with('employee:id,employee_code,first_name,last_name')
            ->when($filters['status'] !== '', fn ($query) => $query->where('status', $filters['status']))
            ->when($filters['employee_id'] !== '', fn ($query) => $query->where('employee_id', $filters['employee_id']))
            ->when($filters['start_date'] !== '' && $filters['end_date'] !== '', function ($query) use ($filters) {
                $query->whereBetween('work_date', [$filters['start_date'], $filters['end_date']]);
            })
            ->orderBy('work_date', $filters['sort_dir'])
            ->orderBy('id', $filters['sort_dir'])
            ->paginate($perPage)
            ->withQueryString();

        $shiftMeta = $this->resolveShiftMetadataForOvertimes($ownerId, collect($overtimesPaginator->items()));

        $overtimes = $overtimesPaginator->through(function (OvertimeRequest $overtime) use ($shiftMeta): array {
            $meta = $shiftMeta[$overtime->id] ?? ['shift_name' => null, 'reason' => $overtime->reason];

            return [
                'id' => $overtime->id,
                'employee_id' => $overtime->employee_id,
                'employee_label' => $overtime->employee
                    ? $overtime->employee->employee_code.' - '.$overtime->employee->full_name
                    : '-',
                'work_date' => $overtime->work_date->format('Y-m-d'),
                'shift_name' => $meta['shift_name'],
                'is_event' => $overtime->is_event,
                'event_name' => $overtime->event_name,
                'event_nominal' => $overtime->event_nominal,
                'start_time' => $this->normalizeTime($overtime->start_time),
                'end_time' => $this->normalizeTime($overtime->end_time),
                'break_minutes' => $overtime->break_minutes,
                'total_hours' => $overtime->total_hours,
                'reason' => $meta['reason'],
                'status' => $overtime->status,
                'notes' => $overtime->notes,
            ];
        });

        $employees = Employee::query()
            ->with('position:id,code,name')
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get(['id', 'employee_code', 'first_name', 'last_name', 'position_id']);

        $setting = \App\Models\CompanySetting::query()->where('user_id', $ownerId)->first();
        $overtimeEvents = $setting->overtime_events ?? [];

        return Inertia::render('hris/overtimes/index', [
            'overtimes' => $overtimes,
            'employees' => $employees->map(fn (Employee $employee) => [
                'id' => $employee->id,
                'label' => $employee->employee_code.' - '.$employee->full_name.($employee->position ? ' ('.$employee->position->name.')' : ''),
                'position_id' => $employee->position_id,
            ]),
            'filters' => $filters,
            'statusOptions' => ['pending', 'approved', 'rejected'],
            'stats' => [
                'pending' => OvertimeRequest::query()->where('status', 'pending')->count(),
                'approved' => OvertimeRequest::query()->where('status', 'approved')->count(),
            ],
            'overtimeEvents' => $overtimeEvents,
        ]);
    }

    public function approvals(Request $request): Response
    {
        $ownerId = $request->user()->accountOwnerId();

        $validated = $request->validate([
            'status' => ['nullable', Rule::in(['pending', 'approved', 'rejected'])],
            'employee_id' => ['nullable', 'integer', Rule::exists('employees', 'id')->where('user_id', $ownerId)],
            'date' => ['nullable', 'date'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $status = 'pending';
        if ($request->has('status')) {
            $rawStatus = (string) $request->input('status', '');
            $status = in_array($rawStatus, ['pending', 'approved', 'rejected'], true) ? $rawStatus : '';
        }

        $startDate = $validated['start_date'] ?? $validated['date'] ?? null;
        $endDate = $validated['end_date'] ?? $validated['date'] ?? $startDate;

        $filters = [
            'status' => $status,
            'employee_id' => isset($validated['employee_id']) ? (string) $validated['employee_id'] : '',
            'date' => $startDate ?? '',
            'start_date' => $startDate ?? '',
            'end_date' => $endDate ?? '',
        ];

        $overtimesPaginator = OvertimeRequest::query()
            ->with(['employee:id,employee_code,first_name,last_name,division_id,position_id', 'employee.division:id,name', 'employee.position:id,name', 'approver:id,name'])
            ->where('user_id', $ownerId)
            ->when($filters['status'] !== '', fn ($query) => $query->where('status', $filters['status']))
            ->when($filters['employee_id'] !== '', fn ($query) => $query->where('employee_id', $filters['employee_id']))
            ->when($filters['start_date'] !== '' && $filters['end_date'] !== '', function ($query) use ($filters) {
                $query->whereBetween('work_date', [$filters['start_date'], $filters['end_date']]);
            })
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('work_date')
            ->paginate(15)
            ->withQueryString();

        $shiftMeta = $this->resolveShiftMetadataForOvertimes($ownerId, collect($overtimesPaginator->items()));

        $overtimes = $overtimesPaginator->through(function (OvertimeRequest $overtime) use ($shiftMeta): array {
            $meta = $shiftMeta[$overtime->id] ?? ['shift_name' => null, 'reason' => $overtime->reason];

            return [
                'id' => $overtime->id,
                'employee_id' => $overtime->employee_id,
                'employee_label' => $overtime->employee ? $overtime->employee->employee_code.' - '.$overtime->employee->full_name : '-',
                'division_name' => $overtime->employee?->division?->name,
                'position_name' => $overtime->employee?->position?->name,
                'work_date' => $overtime->work_date->format('Y-m-d'),
                'shift_name' => $meta['shift_name'],
                'start_time' => $this->normalizeTime($overtime->start_time),
                'end_time' => $this->normalizeTime($overtime->end_time),
                'break_minutes' => $overtime->break_minutes,
                'total_hours' => $overtime->total_hours,
                'reason' => $meta['reason'],
                'status' => $overtime->status,
                'approved_by' => $overtime->approver?->name,
                'approved_at' => $overtime->approved_at?->toIso8601String(),
                'notes' => $overtime->notes,
                'created_at' => $overtime->created_at?->toIso8601String(),
            ];
        });

        $employees = Employee::query()
            ->where('user_id', $ownerId)
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get(['id', 'employee_code', 'first_name', 'last_name']);

        $stats = OvertimeRequest::query()
            ->where('user_id', $ownerId)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return Inertia::render('hris/overtime-approvals/index', [
            'overtimes' => $overtimes,
            'employees' => $employees->map(fn (Employee $employee) => [
                'id' => $employee->id,
                'label' => $employee->employee_code.' - '.$employee->full_name,
            ]),
            'filters' => $filters,
            'statusOptions' => ['pending', 'approved', 'rejected'],
            'stats' => [
                'pending' => (int) ($stats['pending'] ?? 0),
                'approved' => (int) ($stats['approved'] ?? 0),
                'rejected' => (int) ($stats['rejected'] ?? 0),
            ],
        ]);
    }

    public function approve(Request $request, OvertimeRequest $overtime): RedirectResponse
    {
        abort_unless((int) $overtime->user_id === $request->user()->accountOwnerId(), 404);

        if (app(ApprovalWorkflowService::class)->approve($overtime, $request->user()) === ApprovalWorkflowService::ADVANCED) return back()->with('success', 'Approval tahap 1 berhasil. Menunggu tahap 2.');

        $overtime->update([
            'status' => 'approved',
            'approved_at' => now(),
            'approved_by' => $request->user()->id,
            'notes' => null,
        ]);

        $overtime->loadMissing('employee');
        app(\App\Services\WhatsAppNotificationService::class)->notifyOvertimeStatus($overtime);

        return back()->with('success', 'Pengajuan lembur disetujui.');
    }

    public function reject(Request $request, OvertimeRequest $overtime): RedirectResponse
    {
        abort_unless((int) $overtime->user_id === $request->user()->accountOwnerId(), 404);

        $validated = $request->validate([
            'notes' => ['required', 'string', 'max:255'],
        ]);

        app(ApprovalWorkflowService::class)->reject($overtime, $request->user(), $validated['notes']);

        $overtime->loadMissing('employee');
        app(\App\Services\WhatsAppNotificationService::class)->notifyOvertimeStatus($overtime);

        return back()->with('success', 'Pengajuan lembur ditolak.');
    }

    public function bulkApprove(Request $request): RedirectResponse
    {
        $ownerId = $request->user()->accountOwnerId();
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer'],
        ]);

        $requests = OvertimeRequest::query()
            ->where('user_id', $ownerId)
            ->whereIn('id', $validated['ids'])
            ->where('status', 'pending')
            ->get();

        $approvedCount = 0;
        foreach ($requests as $item) {
            try {
                if (app(ApprovalWorkflowService::class)->approve($item, $request->user()) === ApprovalWorkflowService::ADVANCED) {
                    $approvedCount++;
                    continue;
                }

                $item->update([
                    'status' => 'approved',
                    'approved_at' => now(),
                    'approved_by' => $request->user()->id,
                    'notes' => null,
                ]);

                $item->loadMissing('employee');
                app(\App\Services\WhatsAppNotificationService::class)->notifyOvertimeStatus($item);
                $approvedCount++;
            } catch (\Throwable $e) {
                continue;
            }
        }

        return back()->with('success', "{$approvedCount} pengajuan lembur berhasil disetujui.");
    }

    public function bulkReject(Request $request): RedirectResponse
    {
        $ownerId = $request->user()->accountOwnerId();
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer'],
            'notes' => ['required', 'string', 'max:255'],
        ]);

        $requests = OvertimeRequest::query()
            ->where('user_id', $ownerId)
            ->whereIn('id', $validated['ids'])
            ->where('status', 'pending')
            ->get();

        $rejectedCount = 0;
        foreach ($requests as $item) {
            try {
                app(ApprovalWorkflowService::class)->reject($item, $request->user(), $validated['notes']);
                $item->loadMissing('employee');
                app(\App\Services\WhatsAppNotificationService::class)->notifyOvertimeStatus($item);
                $rejectedCount++;
            } catch (\Throwable $e) {
                continue;
            }
        }

        return back()->with('success', "{$rejectedCount} pengajuan lembur berhasil ditolak.");
    }

    /**
     * Store overtime request.
     */
    public function store(StoreOvertimeRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $eventNominal = null;
        $totalHours = $this->calculateTotalHours(
            $validated['start_time'] ?? null,
            $validated['end_time'] ?? null,
            (int) ($validated['break_minutes'] ?? 0)
        );

        if (($validated['is_event'] ?? false) && ! empty($validated['event_name'])) {
            $setting = \App\Models\CompanySetting::query()->where('user_id', $request->user()->accountOwnerId())->first();
            $events = $setting->overtime_events ?? [];
            foreach ($events as $event) {
                if (($event['name'] ?? '') === $validated['event_name']) {
                    $baseRate = (float) ($event['nominal'] ?? 0);
                    $unit = $event['unit'] ?? 'kegiatan';
                    if ($unit === 'jam') {
                        $eventNominal = round($baseRate * (float) $totalHours, 2);
                    } else {
                        $eventNominal = $baseRate;
                    }
                    break;
                }
            }
        }

        $overtime = OvertimeRequest::create([
            ...$validated,
            'event_nominal' => $eventNominal,
            'break_minutes' => (int) ($validated['break_minutes'] ?? 0),
            'total_hours' => $totalHours,
            'approved_at' => $validated['status'] === 'approved' ? now() : null,
            'approved_by' => $validated['status'] === 'approved' ? $request->user()?->id : null,
        ]);

        // Send WhatsApp notification if status is approved or rejected
        if (in_array($validated['status'], ['approved', 'rejected'], true)) {
            $overtime->loadMissing('employee');
            app(\App\Services\WhatsAppNotificationService::class)->notifyOvertimeStatus($overtime);
        }

        return back();
    }

    /**
     * Update overtime request.
     */
    public function update(UpdateOvertimeRequest $request, OvertimeRequest $overtime): RedirectResponse
    {
        $validated = $request->validated();
        $oldStatus = $overtime->status; // capture before update

        $totalHours = $this->calculateTotalHours(
            $validated['start_time'] ?? null,
            $validated['end_time'] ?? null,
            (int) ($validated['break_minutes'] ?? 0)
        );

        $eventNominal = null;
        if (($validated['is_event'] ?? false) && ! empty($validated['event_name'])) {
            $setting = \App\Models\CompanySetting::query()->where('user_id', $request->user()->accountOwnerId())->first();
            $events = $setting->overtime_events ?? [];
            foreach ($events as $event) {
                if (($event['name'] ?? '') === $validated['event_name']) {
                    $baseRate = (float) ($event['nominal'] ?? 0);
                    $unit = $event['unit'] ?? 'kegiatan';
                    if ($unit === 'jam') {
                        $eventNominal = round($baseRate * (float) $totalHours, 2);
                    } else {
                        $eventNominal = $baseRate;
                    }
                    break;
                }
            }
        }

        $overtime->update([
            ...$validated,
            'event_nominal' => $eventNominal,
            'break_minutes' => (int) ($validated['break_minutes'] ?? 0),
            'total_hours' => $totalHours,
            'approved_at' => $validated['status'] === 'approved' ? ($overtime->approved_at ?? now()) : null,
            'approved_by' => $validated['status'] === 'approved' ? ($overtime->approved_by ?? $request->user()?->id) : null,
        ]);

        // Send WhatsApp notification if status changed to approved or rejected
        if ($oldStatus !== $validated['status'] && in_array($validated['status'], ['approved', 'rejected'], true)) {
            $overtime->loadMissing('employee');
            app(\App\Services\WhatsAppNotificationService::class)->notifyOvertimeStatus($overtime);
        }

        return back();
    }

    /**
     * Delete overtime request.
     */
    public function destroy(OvertimeRequest $overtime): RedirectResponse
    {
        $overtime->delete();

        return back();
    }

    /**
     * Export overtime requests to XLS-compatible file.
     */
    public function export(Request $request): StreamedResponse
    {
        $ownerId = $request->user()->accountOwnerId();

        $validated = $request->validate([
            'status' => ['nullable', 'string'],
            'employee_id' => ['nullable', 'integer', Rule::exists('employees', 'id')->where('user_id', $ownerId)],
            'date' => ['nullable', 'date'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $startDate = $validated['start_date'] ?? $validated['date'] ?? null;
        $endDate = $validated['end_date'] ?? $validated['date'] ?? $startDate;

        $filters = [
            'status' => $validated['status'] ?? '',
            'employee_id' => isset($validated['employee_id']) ? (string) $validated['employee_id'] : '',
            'date' => $startDate ?? '',
            'start_date' => $startDate ?? '',
            'end_date' => $endDate ?? '',
        ];

        $rows = OvertimeRequest::query()
            ->with('employee:id,employee_code,first_name,last_name')
            ->when($filters['status'] !== '', fn ($query) => $query->where('status', $filters['status']))
            ->when($filters['employee_id'] !== '', fn ($query) => $query->where('employee_id', $filters['employee_id']))
            ->when($filters['start_date'] !== '' && $filters['end_date'] !== '', function ($query) use ($filters) {
                $query->whereBetween('work_date', [$filters['start_date'], $filters['end_date']]);
            })
            ->orderBy('work_date', $request->input('sort_dir') === 'asc' ? 'asc' : 'desc')
            ->orderBy('id', $request->input('sort_dir') === 'asc' ? 'asc' : 'desc')
            ->get();

        $shiftMeta = $this->resolveShiftMetadataForOvertimes($ownerId, $rows);
        $company = \App\Models\CompanySetting::query()->where('user_id', $ownerId)->first();
        $companyName = $company?->name ?: 'Perusahaan';
        $dateRangeLabel = ($filters['start_date'] !== '' && $filters['end_date'] !== '')
            ? ($filters['start_date'] === $filters['end_date'] ? $filters['start_date'] : "{$filters['start_date']} s/d {$filters['end_date']}")
            : 'Semua Periode';

        $fileName = 'overtimes_'.now()->format('Ymd_His').'.xlsx';

        return response()->streamDownload(function () use ($rows, $shiftMeta, $companyName, $dateRangeLabel): void {
            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Laporan Lembur');

            $headers = ['Tanggal', 'Kode Pegawai', 'Nama Pegawai', 'Shift', 'Jam Mulai', 'Jam Selesai', 'Break (menit)', 'Total Jam', 'Status', 'Alasan'];
            $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));

            $sheet->setCellValue('A1', $companyName.' - Laporan Lembur');
            $sheet->setCellValue('A2', 'Periode: '.$dateRangeLabel);
            $sheet->mergeCells("A1:{$lastCol}1");
            $sheet->mergeCells("A2:{$lastCol}2");
            $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);

            $headerRow = 4;
            foreach ($headers as $colIndex => $heading) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
                $sheet->setCellValue($colLetter.$headerRow, $heading);
                $sheet->getColumnDimension($colLetter)->setAutoSize(true);
            }
            $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->getFont()->setBold(true);
            $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFE2E8F0');

            $rowNum = $headerRow + 1;
            foreach ($rows as $row) {
                $meta = $shiftMeta[$row->id] ?? ['shift_name' => null, 'reason' => $row->reason];
                $totalMinutes = (int) round((float) $row->total_hours * 60);
                $hrs = intdiv($totalMinutes, 60);
                $mins = $totalMinutes % 60;
                $durationLabel = $hrs > 0 && $mins > 0
                    ? "{$hrs} jam {$mins} menit"
                    : ($hrs > 0 ? "{$hrs} jam" : "{$mins} menit");
                $rowData = [
                    $row->work_date?->format('Y-m-d') ?? '-',
                    $row->employee?->employee_code ?? '-',
                    $row->employee?->full_name ?? '-',
                    $meta['shift_name'] ?? '-',
                    $row->start_time,
                    $row->end_time,
                    $row->break_minutes,
                    $durationLabel,
                    $row->status,
                    $meta['reason'] ?? '-',
                ];
                foreach ($rowData as $colIndex => $val) {
                    $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
                    $sheet->setCellValue($colLetter.$rowNum, $val);
                }
                $rowNum++;
            }

            if ($rowNum > $headerRow + 1) {
                $lastDataRow = $rowNum - 1;
                $sheet->getStyle("D{$headerRow}:I{$lastDataRow}")
                    ->getAlignment()
                    ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            }

            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function calculateTotalHours(?string $startTime, ?string $endTime, int $breakMinutes): float
    {
        if (! $startTime || ! $endTime) {
            return 0;
        }

        $start = Carbon::createFromFormat('H:i', $startTime);
        $end = Carbon::createFromFormat('H:i', $endTime);

        if ($end->lessThanOrEqualTo($start)) {
            throw ValidationException::withMessages([
                'end_time' => 'Jam selesai harus lebih besar dari jam mulai.',
            ]);
        }

        $minutes = $start->diffInMinutes($end) - $breakMinutes;

        if ($minutes < 0) {
            throw ValidationException::withMessages([
                'break_minutes' => 'Break melebihi durasi lembur.',
            ]);
        }

        return round($minutes / 60, 2);
    }

    /**
     * Normalize DB time string to HH:mm format.
     */
    private function normalizeTime(?string $time): ?string
    {
        if ($time === null || $time === '') {
            return null;
        }

        return Carbon::parse($time)->format('H:i');
    }

    /**
     * Resolve display shift names (WorkShift.name rather than code) and normalized reasons for overtime rows.
     *
     * @param  Collection<int, OvertimeRequest>  $overtimes
     * @return array<int, array{shift_name: ?string, reason: ?string}>
     */
    private function resolveShiftMetadataForOvertimes(int $ownerId, Collection $overtimes): array
    {
        if ($overtimes->isEmpty()) {
            return [];
        }

        $shifts = WorkShift::query()
            ->where('user_id', $ownerId)
            ->get(['id', 'code', 'name']);

        $shiftById = $shifts->keyBy('id');
        $shiftByCode = $shifts->keyBy('code');

        $employeeIds = $overtimes->pluck('employee_id')->filter()->unique()->values();
        $dates = $overtimes
            ->map(static fn (OvertimeRequest $row): ?string => $row->work_date?->format('Y-m-d'))
            ->filter()
            ->unique()
            ->values();

        $schedulesByKey = ($employeeIds->isEmpty() || $dates->isEmpty())
            ? collect()
            : EmployeeSchedule::query()
                ->where('user_id', $ownerId)
                ->whereIn('employee_id', $employeeIds)
                ->whereIn('work_date', $dates)
                ->get(['employee_id', 'work_date', 'shift_code'])
                ->keyBy(static fn (EmployeeSchedule $s): string => $s->employee_id.'_'.$s->work_date->toDateString());

        $attendancesByKey = ($employeeIds->isEmpty() || $dates->isEmpty())
            ? collect()
            : EmployeeAttendance::query()
                ->where('user_id', $ownerId)
                ->whereIn('employee_id', $employeeIds)
                ->whereIn('attendance_date', $dates)
                ->get(['employee_id', 'attendance_date', 'shift_id'])
                ->keyBy(static fn (EmployeeAttendance $a): string => $a->employee_id.'_'.$a->attendance_date->toDateString());

        $resolved = [];
        foreach ($overtimes as $overtime) {
            $dateStr = $overtime->work_date?->format('Y-m-d');
            $key = $dateStr ? $overtime->employee_id.'_'.$dateStr : null;

            $shiftName = null;
            if ($key !== null) {
                $schedule = $schedulesByKey->get($key);
                if ($schedule && ! empty($schedule->shift_code)) {
                    $shift = $shiftByCode->get($schedule->shift_code);
                    $shiftName = $shift ? ($shift->name ?: $shift->code) : $schedule->shift_code;
                } else {
                    $attendance = $attendancesByKey->get($key);
                    if ($attendance && ! empty($attendance->shift_id)) {
                        $shift = $shiftById->get($attendance->shift_id);
                        if ($shift) {
                            $shiftName = $shift->name ?: $shift->code;
                        }
                    }
                }
            }

            $reason = $overtime->reason;
            if (is_string($reason) && preg_match('/\(Shift:\s*([^)]+)\)/', $reason, $matches)) {
                $reasonToken = trim($matches[1]);
                $matchedShift = $shiftByCode->get($reasonToken);
                if ($matchedShift && ! empty($matchedShift->name)) {
                    $shiftName ??= $matchedShift->name;
                    $reason = preg_replace(
                        '/\(Shift:\s*[^)]+\)/',
                        '(Shift: '.$matchedShift->name.')',
                        $reason,
                        1,
                    );
                } elseif ($shiftName !== null) {
                    $reason = preg_replace(
                        '/\(Shift:\s*[^)]+\)/',
                        '(Shift: '.$shiftName.')',
                        $reason,
                        1,
                    );
                } else {
                    $shiftName = $reasonToken;
                }
            }

            $resolved[$overtime->id] = [
                'shift_name' => $shiftName,
                'reason' => $reason,
            ];
        }

        return $resolved;
    }
}
