<?php

namespace App\Http\Controllers\Api\Mobile\V1;

use App\Http\Controllers\Api\Concerns\InteractsWithMobileApiResponse;
use App\Http\Controllers\Api\Mobile\V1\Concerns\InteractsWithSelfService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Hris\StoreAttendanceRequest;
use App\Http\Requests\Hris\UpdateAttendanceRequest;
use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\EmployeeSchedule;
use App\Models\SubCompanyAttendanceLocation;
use App\Models\User;
use App\Models\WorkShift;
use App\Services\AttendanceStatusService;
use App\Services\AutoOvertimeService;
use App\Support\AttendancePhoto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AttendanceController extends Controller
{
    use InteractsWithMobileApiResponse, InteractsWithSelfService;

    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $ownerId = $request->user()->accountOwnerId();
        $timezone = $this->deviceTimezone($request);

        $validated = $request->validate([
            'date' => ['nullable', 'date'],
            'period' => ['nullable', 'date_format:Y-m'],
            'status' => ['nullable', Rule::in(['present', 'late', 'on_leave', 'absent'])],
            'employee_id' => ['nullable', 'integer', Rule::exists('employees', 'id')->where('user_id', $ownerId)],
            'sort_by' => ['nullable', 'in:employee,check_in_at,check_out_at,attendance_date'],
            'sort_dir' => ['nullable', 'in:asc,desc'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = EmployeeAttendance::query()
            ->with(['employee:id,employee_code,first_name,last_name', 'shift:id,code,name,start_time,end_time,is_day_off,late_tolerance_minutes'])
            ->when(($validated['status'] ?? '') !== '', fn ($builder) => $builder->where('status', $validated['status']))
            ->when(isset($validated['employee_id']), fn ($builder) => $builder->where('employee_id', $validated['employee_id']));

        if ($this->isSelfServiceUser($user)) {
            $employee = $this->resolveRequiredSelfServiceEmployee($user);
            $query->where('employee_id', $employee->id);
        }

        $start = isset($validated['date'])
            ? Carbon::parse($validated['date'])->startOfDay()
            : (isset($validated['period']) ? Carbon::parse($validated['period'].'-01')->startOfMonth() : Carbon::today($timezone));
        $endExclusive = isset($validated['period']) && ! isset($validated['date'])
            ? $start->copy()->addMonth()->startOfMonth() : $start->copy()->addDay();
        $query->where('attendance_date', '>=', $start->toDateString())
            ->where('attendance_date', '<', $endExclusive->toDateString());

        $summary = (clone $query)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $sortBy = $validated['sort_by'] ?? 'attendance_date';
        $sortDir = $validated['sort_dir'] ?? 'desc';

        if ($sortBy === 'check_in_at') {
            $query->orderByRaw('check_in_at IS NULL')->orderBy('check_in_at', $sortDir);
        } elseif ($sortBy === 'check_out_at') {
            $query->orderByRaw('check_out_at IS NULL')->orderBy('check_out_at', $sortDir);
        } elseif ($sortBy === 'employee') {
            $query->orderBy('employee_id', $sortDir);
        } else {
            $query->orderBy('attendance_date', $sortDir)->orderByDesc('id');
        }

        $paginator = $query
            ->paginate((int) ($validated['per_page'] ?? 20))
            ->withQueryString();

        $companySetting = CompanySetting::query()->where('user_id', $ownerId)->first();
        $halfPayEnabled = (bool) ($companySetting?->daily_allowance_half_pay_enabled ?? false);
        $halfPayLateMinutes = (float) ($companySetting?->daily_allowance_late_hours ?? 2) * 60;
        $halfPayEarlyMinutes = (float) ($companySetting?->daily_allowance_early_hours ?? 2) * 60;
        $normalizeAllowanceName = fn (string $name): string => (string) preg_replace('/^(tunjangan|uang)\s+/iu', '', mb_strtolower(trim($name)));
        $halfPayNames = array_map(
            fn ($name) => $normalizeAllowanceName((string) $name),
            $companySetting?->daily_allowance_half_pay_names ?? ['Tunjangan Makan', 'Tunjangan Transport'],
        );
        $pageItems = collect($paginator->items());
        $pageEmployeeIds = $pageItems->pluck('employee_id')->unique()->values();
        $halfPayAllowancesByEmployee = ($halfPayEnabled && $pageEmployeeIds->isNotEmpty())
            ? \App\Models\EmployeeAllowance::query()
                ->where('user_id', $ownerId)
                ->whereIn('employee_id', $pageEmployeeIds)
                ->where('is_active', true)
                ->get(['employee_id', 'name', 'calculation_type', 'amount', 'effective_start_date', 'effective_end_date'])
                ->filter(fn ($allowance) => \App\Models\EmployeeAllowance::normalizeCalculationType($allowance->calculation_type) === 'daily'
                    && (float) $allowance->amount > 0
                    && in_array($normalizeAllowanceName((string) $allowance->name), $halfPayNames, true))
                ->groupBy('employee_id')
            : collect();

        $itemsPayload = $pageItems->map(function (EmployeeAttendance $attendance) use (
            $timezone,
            $halfPayEnabled,
            $halfPayLateMinutes,
            $halfPayEarlyMinutes,
            $halfPayAllowancesByEmployee,
        ): array {
            $item = $this->payload($attendance, $timezone);
            $dateStr = $attendance->attendance_date?->format('Y-m-d') ?? '';
            $lateMinutes = (int) ($attendance->late_minutes ?? 0);
            $latePenalty = round((float) ($attendance->late_penalty ?? 0), 2);
            $earlyMinutes = (int) ($attendance->early_leave_minutes ?? 0);
            $earlyPenalty = round((float) ($attendance->early_leave_penalty ?? 0), 2);
            $isHalfDay = (bool) ($attendance->is_half_day ?? false);

            $breakdown = [];
            if ($latePenalty > 0) {
                $breakdown[] = [
                    'label' => $isHalfDay ? '1/2 hari dari gapok' : 'Denda keterlambatan',
                    'amount' => $latePenalty,
                ];
            }
            if ($earlyPenalty > 0) {
                $breakdown[] = [
                    'label' => 'Denda pulang awal',
                    'amount' => $earlyPenalty,
                ];
            }
            if ($halfPayEnabled && ! (bool) ($attendance->is_backup ?? false) && ($lateMinutes > $halfPayLateMinutes || $earlyMinutes > $halfPayEarlyMinutes)) {
                foreach ($halfPayAllowancesByEmployee->get($attendance->employee_id, collect()) as $allowance) {
                    $effStart = $allowance->effective_start_date?->toDateString();
                    $effEnd = $allowance->effective_end_date?->toDateString();
                    if (($effStart && $dateStr < $effStart) || ($effEnd && $dateStr > $effEnd)) {
                        continue;
                    }
                    $shortName = (string) preg_replace('/^Tunjangan\s+/iu', 'Uang ', trim((string) $allowance->name));
                    $halfAmount = round((float) $allowance->amount * 0.5, 2);
                    if ($halfAmount > 0) {
                        $breakdown[] = [
                            'label' => 'Pot. 50% '.$shortName,
                            'amount' => $halfAmount,
                        ];
                    }
                }
            }

            $item['total_penalty'] = round(collect($breakdown)->sum('amount'), 2);
            $item['penalty_breakdown'] = $breakdown;

            return $item;
        })->values();

        return $this->success([
            'summary' => [
                'present' => (int) ($summary['present'] ?? 0),
                'late' => (int) ($summary['late'] ?? 0),
                'on_leave' => (int) ($summary['on_leave'] ?? 0),
                'absent' => (int) ($summary['absent'] ?? 0),
            ],
            'items' => $itemsPayload,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function attendancePolicy(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $employee = $this->resolveRequiredSelfServiceEmployee($user);

        return $this->success(
            $this->attendancePolicyPayload($user, $employee),
            'Kebijakan lokasi absensi berhasil diambil.',
        );
    }

    public function issueLivenessChallenge(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $employee = $this->resolveRequiredSelfServiceEmployee($user);

        $token = Str::random(40);
        $targetBlinks = random_int(1, 3);
        $ttlSeconds = 90;

        Cache::put($this->livenessCacheKey($user->id, $token), [
            'employee_id' => $employee->id,
            'target_blinks' => $targetBlinks,
            'issued_at' => now()->timestamp,
        ], $ttlSeconds);

        return $this->success([
            'token' => $token,
            'target_blinks' => $targetBlinks,
            'expires_in_seconds' => $ttlSeconds,
        ], 'Challenge liveness berhasil dibuat.');
    }

    public function checkLocation(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $employee = $this->resolveRequiredSelfServiceEmployee($user);
        $latitude = (float) $validated['latitude'];
        $longitude = (float) $validated['longitude'];
        $policy = $this->attendancePolicyPayload($user, $employee);

        if ($policy['mode'] === 'wfa') {
            return $this->success([
                'mode' => 'wfa',
                'device_location' => [
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                ],
                'is_within_radius' => true,
                'nearest_location' => null,
                'locations' => [],
            ], 'Lokasi valid untuk karyawan WFA.');
        }

        $locations = collect($policy['locations'])
            ->map(function (array $location) use ($latitude, $longitude): array {
                $distance = $this->calculateDistanceMeters(
                    $latitude,
                    $longitude,
                    (float) $location['latitude'],
                    (float) $location['longitude'],
                );

                return [
                    ...$location,
                    'distance_meters' => (int) round($distance),
                    'is_within_radius' => $distance <= (int) $location['radius_meters'],
                ];
            })
            ->sortBy('distance_meters')
            ->values();
        $nearestLocation = $locations->first();

        return $this->success([
            'mode' => 'onsite',
            'device_location' => [
                'latitude' => $latitude,
                'longitude' => $longitude,
            ],
            'is_within_radius' => $locations->contains('is_within_radius', true),
            'nearest_location' => $nearestLocation,
            'locations' => $locations,
        ], 'Lokasi absensi berhasil diperiksa.');
    }

    public function store(StoreAttendanceRequest $request, AttendanceStatusService $statusService): JsonResponse
    {
        $validated = $request->validated();
        /** @var User $user */
        $user = $request->user();
        $employee = $this->isSelfServiceUser($user)
            ? $this->resolveRequiredSelfServiceEmployee($user)
            : Employee::query()->findOrFail($validated['employee_id']);
        $timezone = $this->deviceTimezone($request, $employee->timezone);
        $this->normalizeAttendanceTimestamps($validated, $timezone);

        if ($this->isSelfServiceUser($user)) {
            $validated['employee_id'] = $employee->id;
            $validated['status'] = 'present';
            $this->ensureWithinAttendanceRadius(
                $user,
                $employee,
                $validated['check_in_latitude'] ?? null,
                $validated['check_in_longitude'] ?? null,
            );
        }

        $openAttendance = EmployeeAttendance::query()
            ->with('shift:id,code,name,start_time,end_time,is_day_off')
            ->where('employee_id', $validated['employee_id'])
            ->whereNull('check_out_at')
            ->whereDate('attendance_date', '>=', Carbon::parse($validated['attendance_date'])->subDay()->toDateString())
            ->orderByDesc('attendance_date')
            ->orderByDesc('id')
            ->get()
            ->first(fn (EmployeeAttendance $attendance): bool => $this->isCurrentOpenAttendance(
                $attendance,
                $this->attendanceReferenceTime($validated, $timezone),
                $timezone,
            ));

        if ($openAttendance) {
            return $this->error('Masih ada absensi yang belum clock out.');
        }

        if ($this->isSelfServiceUser($user)) {
            $upcomingMidnight = $statusService->resolveUpcomingMidnightShift(
                $employee,
                $this->attendanceReferenceTime($validated, $timezone),
                $user->accountOwnerId(),
                $timezone,
            );

            if ($upcomingMidnight !== null) {
                $validated['attendance_date'] = $upcomingMidnight['attendance_date'];
                $validated['shift_id'] = $upcomingMidnight['shift']?->id ?? ($validated['shift_id'] ?? null);
            }
        }

        $lockKey = "att_store_{$validated['employee_id']}_{$validated['attendance_date']}";

        return Cache::lock($lockKey, 10)->block(5, function () use ($validated, $user, $employee, $timezone, $statusService): JsonResponse {
            $existingAttendance = EmployeeAttendance::query()
                ->where('employee_id', $validated['employee_id'])
                ->whereDate('attendance_date', $validated['attendance_date'])
                ->where('is_backup', false)
                ->first();

            if ($existingAttendance) {
                return $this->error('Absensi untuk tanggal ini sudah ada.', 422);
            }

            $photoResult = null;
            if ($errorResponse = $this->validateFaceAndLivenessPolicy($user, $employee, $validated, 'check_in_photo', $photoResult)) {
                return $errorResponse;
            }

            $validated['shift_id'] ??= $this->resolveAttendanceShiftId(
                $validated['employee_id'],
                $validated['attendance_date'],
                $validated['check_in_at'] ?? null,
                $user->accountOwnerId(),
                $timezone,
            );

            $checkInPhotoUrl = null;
            if (! empty($validated['check_in_photo'])) {
                $photoResult ??= AttendancePhoto::validate($validated['check_in_photo']);
                if (! $photoResult['valid']) {
                    return $this->error($photoResult['error'] ?? 'Foto presensi tidak valid atau blank.', 422);
                }
                $checkInPhotoUrl = AttendancePhoto::storePhoto(
                    $this->labelAttendancePhoto($user, $employee, $validated, 'check_in', $photoResult, $timezone),
                    'in',
                    (int) $validated['employee_id'],
                    $photoResult['ext'] ?? 'jpg'
                );
            }

            $payload = [
                'employee_id' => $validated['employee_id'],
                'shift_id' => $validated['shift_id'] ?? null,
                'attendance_date' => $validated['attendance_date'],
                'timezone' => $timezone,
                'status' => $validated['status'],
                'check_in_at' => $validated['check_in_at'] ?? null,
                'check_in_latitude' => $validated['check_in_latitude'] ?? null,
                'check_in_longitude' => $validated['check_in_longitude'] ?? null,
                'check_in_photo_url' => $checkInPhotoUrl,
                'check_out_at' => $validated['check_out_at'] ?? null,
                'check_out_latitude' => $validated['check_out_latitude'] ?? null,
                'check_out_longitude' => $validated['check_out_longitude'] ?? null,
                'face_similarity_score' => $validated['face_similarity_score'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ];

            $payload = array_merge($payload, $statusService->resolveStatusAttributes($payload, $user->accountOwnerId(), $timezone));

            try {
                $attendance = EmployeeAttendance::query()->create($payload);
            } catch (\Illuminate\Database\QueryException $e) {
                if ($e->getCode() === '23000' || ($e->errorInfo[1] ?? null) === 1062) {
                    return $this->error('Absensi untuk tanggal ini sudah ada.', 422);
                }
                throw $e;
            }

            app(AutoOvertimeService::class)->syncFromAttendance($attendance, $user->accountOwnerId(), $timezone);

            $attendance->load(['employee:id,employee_code,first_name,last_name', 'shift:id,code,name,start_time,end_time,is_day_off,late_tolerance_minutes']);

            return $this->success($this->payload($attendance, $timezone), 'Absensi berhasil disimpan.', 201);
        });
    }

    public function update(UpdateAttendanceRequest $request, EmployeeAttendance $employeeAttendance, AttendanceStatusService $statusService): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->guardSelfServiceRecordOwnership($user, (int) $employeeAttendance->employee_id);

        $validated = $request->validated();
        $employee = $this->isSelfServiceUser($user)
            ? $this->resolveRequiredSelfServiceEmployee($user)
            : $employeeAttendance->employee()->firstOrFail();
        $timezone = $this->deviceTimezone($request, $employee->timezone);
        $this->normalizeAttendanceTimestamps($validated, $timezone);

        if ($this->isSelfServiceUser($user)) {
            $validated['employee_id'] = $employee->id;
            $validated['status'] = $employeeAttendance->status ?: 'present';

            if (($validated['check_out_at'] ?? null) !== null) {
                $this->ensureWithinAttendanceRadius(
                    $user,
                    $employee,
                    $validated['check_out_latitude'] ?? null,
                    $validated['check_out_longitude'] ?? null,
                );
            }
        }

        if (
            $employeeAttendance->check_out_at !== null
            && ! $request->boolean('force', false)
        ) {
            return $this->error('Absensi ini sudah clock out.');
        }

        if ($employeeAttendance->attendance_date->lt(Carbon::today($timezone)->subDays(3))) {
            return $this->error('Clock out hanya bisa dilakukan maksimal 3 hari dari tanggal absensi.');
        }

        $photoResult = null;
        if (($validated['check_out_at'] ?? null) !== null) {
            if ($errorResponse = $this->validateFaceAndLivenessPolicy($user, $employee, $validated, 'check_out_photo', $photoResult)) {
                return $errorResponse;
            }
        }

        if (! empty($validated['check_out_photo'])) {
            $photoResult ??= AttendancePhoto::validate($validated['check_out_photo']);
            if (! $photoResult['valid']) {
                return $this->error($photoResult['error'] ?? 'Foto presensi pulang tidak valid atau blank.', 422);
            }
            $validated['check_out_photo_url'] = AttendancePhoto::storePhoto(
                $this->labelAttendancePhoto($user, $employee, $validated, 'check_out', $photoResult, $timezone),
                'out',
                (int) $employee->id,
                $photoResult['ext'] ?? 'jpg'
            );
        }
        unset(
            $validated['check_out_photo'],
            $validated['check_in_photo'],
            $validated['face_descriptor'],
            $validated['liveness_token'],
            $validated['liveness_blinks'],
            $validated['liveness_duration_ms'],
        );

        $effectiveTimezone = $employeeAttendance->timezone ?: $timezone;
        $statusInput = array_merge([
            'employee_id' => $employeeAttendance->employee_id,
            'shift_id' => $employeeAttendance->shift_id,
            'attendance_date' => $employeeAttendance->attendance_date?->toDateString(),
            'status' => $employeeAttendance->status ?: 'present',
            'check_in_at' => $employeeAttendance->check_in_at?->toIso8601String(),
            'check_out_at' => $employeeAttendance->check_out_at?->toIso8601String(),
        ], $validated);
        $validated = array_merge($validated, $statusService->resolveStatusAttributes($statusInput, $user->accountOwnerId(), $effectiveTimezone));
        $validated['timezone'] = $effectiveTimezone;

        $effectiveBreakStart = array_key_exists('break_start_at', $validated)
            ? $validated['break_start_at']
            : $employeeAttendance->break_start_at;
        $effectiveBreakEnd = array_key_exists('break_end_at', $validated)
            ? $validated['break_end_at']
            : $employeeAttendance->break_end_at;

        if ($effectiveBreakStart !== null && $effectiveBreakEnd === null && ! empty($validated['check_out_at'])) {
            $checkOutInstant = Carbon::parse((string) $validated['check_out_at']);
            $breakStartInstant = $effectiveBreakStart instanceof \DateTimeInterface
                ? Carbon::instance($effectiveBreakStart)
                : Carbon::parse((string) $effectiveBreakStart);
            $effectiveBreakEnd = $checkOutInstant->lt($breakStartInstant) ? $breakStartInstant : $checkOutInstant;
            $validated['break_end_at'] = $effectiveBreakEnd;
        }

        if ($effectiveBreakStart !== null && $effectiveBreakEnd !== null) {
            $validated['break_duration_minutes'] = EmployeeAttendance::resolveBreakDurationMinutes(
                $effectiveBreakStart,
                $effectiveBreakEnd,
            );
        } elseif ($effectiveBreakStart === null) {
            $validated['break_end_at'] = null;
            $validated['break_duration_minutes'] = null;
        }

        $employeeAttendance->update($validated);

        app(AutoOvertimeService::class)->syncFromAttendance($employeeAttendance, $user->accountOwnerId(), $effectiveTimezone);

        $employeeAttendance->refresh()->load(['employee:id,employee_code,first_name,last_name', 'shift:id,code,name,start_time,end_time,is_day_off,late_tolerance_minutes']);

        return $this->success([
            ...$this->payload($employeeAttendance, $effectiveTimezone),
            'overtime_detection' => $this->isSelfServiceUser($user)
                ? app(AutoOvertimeService::class)->detectOvertime($employeeAttendance, $user->accountOwnerId(), $effectiveTimezone)
                : null,
        ], 'Absensi berhasil diperbarui.');
    }

    public function destroy(Request $request, EmployeeAttendance $employeeAttendance): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->guardSelfServiceRecordOwnership($user, (int) $employeeAttendance->employee_id);

        $employeeAttendance->delete();

        return $this->success(null, 'Absensi berhasil dihapus.');
    }

    public function breakStart(Request $request, EmployeeAttendance $employeeAttendance): JsonResponse
    {
        return $this->recordBreakTransition($request, $employeeAttendance, 'start');
    }

    public function breakEnd(Request $request, EmployeeAttendance $employeeAttendance): JsonResponse
    {
        return $this->recordBreakTransition($request, $employeeAttendance, 'end');
    }

    private function recordBreakTransition(Request $request, EmployeeAttendance $employeeAttendance, string $phase): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->guardSelfServiceRecordOwnership($user, (int) $employeeAttendance->employee_id);

        $setting = CompanySetting::query()
            ->where('user_id', $user->accountOwnerId())
            ->first();

        if (! (bool) ($setting?->break_tracking_enabled ?? false)) {
            return $this->error('Fitur catat istirahat belum diaktifkan di pengaturan absensi.', 422);
        }

        if ($employeeAttendance->check_in_at === null) {
            return $this->error('Silakan absen masuk terlebih dahulu sebelum mencatat istirahat.', 422);
        }

        if ($employeeAttendance->check_out_at !== null) {
            return $this->error('Absensi ini sudah selesai clock-out.', 422);
        }

        $employee = $employeeAttendance->employee()->first();
        $timezone = $this->deviceTimezone($request, $employee?->timezone);
        $now = now();

        if ($phase === 'start') {
            if ($employeeAttendance->break_start_at !== null) {
                return $this->error('Waktu mulai istirahat sudah dicatat.', 422);
            }

            $employeeAttendance->update([
                'break_start_at' => $now,
                'break_end_at' => null,
                'break_duration_minutes' => null,
            ]);
            $message = 'Mulai istirahat berhasil dicatat.';
        } else {
            if ($employeeAttendance->break_start_at === null) {
                return $this->error('Anda belum mencatat waktu mulai istirahat.', 422);
            }

            if ($employeeAttendance->break_end_at !== null) {
                return $this->error('Waktu selesai istirahat sudah dicatat.', 422);
            }

            $duration = EmployeeAttendance::resolveBreakDurationMinutes($employeeAttendance->break_start_at, $now);
            $employeeAttendance->update([
                'break_end_at' => $now,
                'break_duration_minutes' => $duration,
            ]);
            $message = 'Selesai istirahat berhasil dicatat.';
        }

        $employeeAttendance->refresh()->load([
            'employee:id,employee_code,first_name,last_name',
            'shift:id,code,name,start_time,end_time,is_day_off,late_tolerance_minutes',
        ]);

        return $this->success($this->payload($employeeAttendance, $timezone), $message);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(EmployeeAttendance $attendance, ?string $timezone = null): array
    {
        $timezone ??= config('app.timezone');
        $sourceTimezone = is_string($attendance->timezone)
            && in_array($attendance->timezone, timezone_identifiers_list(), true)
                ? $attendance->timezone
                : $timezone;

        return [
            'id' => $attendance->id,
            'employee_id' => $attendance->employee_id,
            'employee_label' => $attendance->employee
                ? $attendance->employee->employee_code.' - '.$attendance->employee->full_name
                : '-',
            'attendance_date' => $attendance->attendance_date?->format('Y-m-d'),
            'timezone' => $attendance->timezone,
            'status' => $attendance->status,
            'late_minutes' => $attendance->late_minutes,
            'late_level' => $attendance->late_level,
            'late_penalty' => (float) ($attendance->late_penalty ?? 0),
            'early_leave_minutes' => $attendance->early_leave_minutes,
            'early_leave_penalty' => (float) ($attendance->early_leave_penalty ?? 0),
            'is_half_day' => (bool) ($attendance->is_half_day ?? false),
            'shift' => $attendance->shift ? [
                'id' => $attendance->shift->id,
                'code' => $attendance->shift->code,
                'name' => $attendance->shift->name,
                'start_time' => $attendance->shift->start_time,
                'end_time' => $attendance->shift->end_time,
                'is_day_off' => $attendance->shift->is_day_off,
                'late_tolerance_minutes' => $attendance->shift->late_tolerance_minutes,
            ] : null,
            'check_in_at' => $this->localTimestamp($attendance->check_in_at, $sourceTimezone),
            'check_in_latitude' => $attendance->check_in_latitude,
            'check_in_longitude' => $attendance->check_in_longitude,
            'check_in_photo_url' => $attendance->check_in_photo_url,
            'break_start_at' => $this->localTimestamp($attendance->break_start_at, $sourceTimezone),
            'break_end_at' => $this->localTimestamp($attendance->break_end_at, $sourceTimezone),
            'break_duration_minutes' => $attendance->break_duration_minutes,
            'check_out_at' => $this->localTimestamp($attendance->check_out_at, $sourceTimezone),
            'check_out_latitude' => $attendance->check_out_latitude,
            'check_out_longitude' => $attendance->check_out_longitude,
            'check_out_photo_url' => $attendance->check_out_photo_url,
            'face_similarity_score' => $attendance->face_similarity_score,
            'notes' => $attendance->notes,
        ];
    }

    private function deviceTimezone(Request $request, ?string $fallback = null): string
    {
        $timezone = (string) $request->header('X-Timezone', '');

        if (in_array($timezone, timezone_identifiers_list(), true)) {
            return $timezone;
        }

        return $fallback !== null && in_array($fallback, timezone_identifiers_list(), true)
            ? $fallback
            : config('app.timezone');
    }

    /**
     * Normalize incoming device-local attendance times to one persisted instant.
     *
     * @param  array<string, mixed>  $validated
     */
    private function normalizeAttendanceTimestamps(array &$validated, string $timezone): void
    {
        foreach (['check_in_at', 'check_out_at', 'break_start_at', 'break_end_at'] as $key) {
            if (! array_key_exists($key, $validated) || $validated[$key] === null || $validated[$key] === '') {
                continue;
            }

            $validated[$key] = $this->deviceLocalDateTime((string) $validated[$key], $timezone);
        }
    }

    private function resolveAttendanceShiftId(
        int $employeeId,
        string $attendanceDate,
        mixed $checkInAt,
        int $ownerId,
        string $timezone,
    ): ?int {
        $scheduledShiftCode = EmployeeSchedule::query()
            ->where('user_id', $ownerId)
            ->where('employee_id', $employeeId)
            ->whereDate('work_date', Carbon::parse($attendanceDate)->toDateString())
            ->value('shift_code');

        if ($scheduledShiftCode) {
            $normalizedShiftCode = mb_strtolower(trim((string) $scheduledShiftCode));

            return WorkShift::query()
                ->where('user_id', $ownerId)
                ->where(function ($query) use ($normalizedShiftCode): void {
                    $query->whereRaw('LOWER(TRIM(code)) = ?', [$normalizedShiftCode])
                        ->orWhereRaw('LOWER(TRIM(name)) = ?', [$normalizedShiftCode]);
                })
                ->value('id');
        }

        if ($checkInAt === null || $checkInAt === '') {
            return null;
        }

        $checkIn = Carbon::parse((string) $checkInAt, config('app.timezone'))->setTimezone($timezone);
        $checkInMinute = ((int) $checkIn->format('H')) * 60 + (int) $checkIn->format('i');

        return WorkShift::query()
            ->where('user_id', $ownerId)
            ->where('is_day_off', false)
            ->whereNotNull('start_time')
            ->whereNotNull('end_time')
            ->get(['id', 'start_time', 'end_time'])
            ->map(function (WorkShift $shift) use ($checkInMinute): array {
                $startMinute = $this->timeToMinute((string) $shift->start_time);
                $endMinute = $this->timeToMinute((string) $shift->end_time);
                $withinShift = $this->minuteFallsWithinShift($checkInMinute, $startMinute, $endMinute);

                return [
                    'id' => (int) $shift->id,
                    'within_shift' => $withinShift,
                    'distance' => $this->minuteDistance($checkInMinute, $startMinute),
                ];
            })
            ->sortBy([
                ['within_shift', 'desc'],
                ['distance', 'asc'],
                ['id', 'asc'],
            ])
            ->first()['id'] ?? null;
    }

    private function timeToMinute(string $time): int
    {
        [$hour, $minute] = array_map('intval', explode(':', substr($time, 0, 5)));

        return ($hour * 60) + $minute;
    }

    private function minuteFallsWithinShift(int $minute, int $startMinute, int $endMinute): bool
    {
        if ($startMinute === $endMinute) {
            return false;
        }

        if ($startMinute < $endMinute) {
            return $minute >= $startMinute && $minute <= $endMinute;
        }

        return $minute >= $startMinute || $minute <= $endMinute;
    }

    private function minuteDistance(int $left, int $right): int
    {
        $distance = abs($left - $right);

        return min($distance, 1440 - $distance);
    }

    private function deviceLocalDateTime(string $value, string $timezone): string
    {
        $hasTimezone = (bool) preg_match('/(?:Z|[+-]\d{2}:?\d{2})$/i', $value);
        $date = $hasTimezone
            ? Carbon::parse($value)
            : Carbon::parse($value, $timezone);

        return $date->utc()->format('Y-m-d H:i:s');
    }

    private function localTimestamp(mixed $value, string $timezone): ?string
    {
        if ($value === null) {
            return null;
        }

        return Carbon::parse($value, config('app.timezone'))->setTimezone($timezone)->toIso8601String();
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function attendanceReferenceTime(array $validated, string $timezone): Carbon
    {
        if (! empty($validated['check_in_at'])) {
            return Carbon::parse((string) $validated['check_in_at'], config('app.timezone'))->setTimezone($timezone);
        }

        return Carbon::now($timezone);
    }

    private function isCurrentOpenAttendance(EmployeeAttendance $attendance, Carbon $referenceTime, string $timezone): bool
    {
        return app(AttendanceStatusService::class)->isOpenAttendanceActive($attendance, $referenceTime, $timezone);
    }

    private function isWfaForDate(Employee $employee, ?string $date = null): bool
    {
        if ((bool) $employee->is_wfa) {
            return true;
        }

        $date ??= now($employee->timezone ?? config('app.timezone'))->toDateString();
        $schedule = EmployeeSchedule::query()
            ->where('employee_id', $employee->id)
            ->whereDate('work_date', $date)
            ->first();

        return (bool) ($schedule?->is_wfa ?? false);
    }

    private function ensureWithinAttendanceRadius(User $user, Employee $employee, mixed $latitude, mixed $longitude): void
    {
        if ($this->isWfaForDate($employee)) {
            return;
        }

        if ($latitude === null || $longitude === null) {
            if ($this->attendanceLocationsForEmployee($user, $employee)->isNotEmpty()) {
                abort(422, 'Koordinat perangkat wajib dikirim untuk absensi onsite.');
            }

            return;
        }

        $locations = collect();

        if ($employee->sub_company_id !== null) {
            $locations = SubCompanyAttendanceLocation::query()
                ->where('user_id', $user->accountOwnerId())
                ->where('sub_company_id', $employee->sub_company_id)
                ->where('is_active', true)
                ->get()
                ->map(fn (SubCompanyAttendanceLocation $location) => [
                    'latitude' => (float) $location->latitude,
                    'longitude' => (float) $location->longitude,
                    'radius_meters' => $location->radius_meters,
                ]);

            if ($locations->isEmpty()) {
                abort(422, 'Lokasi absensi sub-company belum dikonfigurasi.');
            }
        }

        $setting = CompanySetting::query()
            ->where('user_id', $user->accountOwnerId())
            ->first();

        if (! $setting && $locations->isEmpty()) {
            return;
        }

        if ($locations->isEmpty() && $setting && ! empty($employee->attendance_location_ids)) {
            $locations = collect($setting->attendance_locations ?? [])
                ->whereIn('id', $employee->attendance_location_ids)
                ->map(fn (array $location) => [
                    'latitude' => $location['latitude'] ?? null,
                    'longitude' => $location['longitude'] ?? null,
                    'radius_meters' => (int) ($location['radius_meters'] ?? ($setting->attendance_radius_meters ?? 100)),
                ])
                ->filter(fn (array $location) => $location['latitude'] !== null && $location['longitude'] !== null)
                ->values();
        }

        if ($locations->isEmpty() && $setting?->location_latitude !== null && $setting?->location_longitude !== null) {
            $locations = collect([[
                'latitude' => (float) $setting->location_latitude,
                'longitude' => (float) $setting->location_longitude,
                'radius_meters' => (int) ($setting->attendance_radius_meters ?? 100),
            ]]);
        }

        if ($locations->isEmpty()) {
            return;
        }

        $isInsideAnyLocation = $locations->contains(function (array $location) use ($latitude, $longitude): bool {
            $distance = $this->calculateDistanceMeters(
                (float) $latitude,
                (float) $longitude,
                (float) $location['latitude'],
                (float) $location['longitude'],
            );

            return $distance <= (int) $location['radius_meters'];
        });

        if (! $isInsideAnyLocation) {
            abort(422, 'Lokasi Anda berada di luar radius absensi yang diizinkan.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function attendancePolicyPayload(User $user, Employee $employee): array
    {
        $isWfa = $this->isWfaForDate($employee);
        $locations = $this->attendanceLocationsForEmployee($user, $employee);

        $setting = CompanySetting::query()
            ->where('user_id', $user->accountOwnerId())
            ->first();

        return [
            'mode' => $isWfa ? 'wfa' : 'onsite',
            'require_attendance_photo' => (bool) ($setting?->require_attendance_photo ?? false),
            'require_face_recognition' => (bool) ($setting?->require_face_recognition ?? false),
            'break_tracking_enabled' => (bool) ($setting?->break_tracking_enabled ?? false),
            'employee' => [
                'id' => $employee->id,
                'employee_code' => $employee->employee_code,
                'timezone' => $employee->timezone,
            ],
            'locations' => $locations->values(),
        ];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function attendanceLocationsForEmployee(User $user, Employee $employee): Collection
    {
        if ($this->isWfaForDate($employee)) {
            return collect();
        }

        if ($employee->sub_company_id !== null) {
            return SubCompanyAttendanceLocation::query()
                ->where('user_id', $user->accountOwnerId())
                ->where('sub_company_id', $employee->sub_company_id)
                ->where('is_active', true)
                ->orderBy('name')
                ->get()
                ->map(fn (SubCompanyAttendanceLocation $location): array => [
                    'id' => (string) $location->id,
                    'name' => $location->name,
                    'address' => $location->address,
                    'latitude' => (float) $location->latitude,
                    'longitude' => (float) $location->longitude,
                    'radius_meters' => (int) $location->radius_meters,
                ])
                ->values();
        }

        $setting = CompanySetting::query()
            ->where('user_id', $user->accountOwnerId())
            ->first();

        if (! $setting) {
            return collect();
        }

        if (! empty($employee->attendance_location_ids)) {
            $locations = collect($setting->attendance_locations ?? [])
                ->whereIn('id', $employee->attendance_location_ids)
                ->map(fn (array $location): array => [
                    'id' => (string) ($location['id'] ?? ''),
                    'name' => $location['name'] ?? 'Lokasi absensi',
                    'address' => $location['address'] ?? null,
                    'latitude' => isset($location['latitude']) ? (float) $location['latitude'] : null,
                    'longitude' => isset($location['longitude']) ? (float) $location['longitude'] : null,
                    'radius_meters' => (int) ($location['radius_meters'] ?? ($setting->attendance_radius_meters ?? 100)),
                ])
                ->filter(fn (array $location): bool => $location['latitude'] !== null && $location['longitude'] !== null)
                ->values();

            if ($locations->isNotEmpty()) {
                return $locations;
            }
        }

        if ($setting->location_latitude === null || $setting->location_longitude === null) {
            return collect();
        }

        return collect([[
            'id' => 'primary',
            'name' => $setting->location_name ?: 'Lokasi utama',
            'address' => $setting->location_address,
            'latitude' => (float) $setting->location_latitude,
            'longitude' => (float) $setting->location_longitude,
            'radius_meters' => (int) ($setting->attendance_radius_meters ?? 100),
        ]]);
    }

    private function calculateDistanceMeters(
        float $latitudeA,
        float $longitudeA,
        float $latitudeB,
        float $longitudeB,
    ): float {
        $earthRadius = 6371000;
        $latitudeDelta = deg2rad($latitudeB - $latitudeA);
        $longitudeDelta = deg2rad($longitudeB - $longitudeA);

        $a = sin($latitudeDelta / 2) ** 2
            + cos(deg2rad($latitudeA))
            * cos(deg2rad($latitudeB))
            * sin($longitudeDelta / 2) ** 2;

        return 2 * $earthRadius * asin(min(1, sqrt($a)));
    }

    private function requiresFaceRecognition(User $user): bool
    {
        return (bool) CompanySetting::query()
            ->where('user_id', $user->accountOwnerId())
            ->value('require_face_recognition');
    }

    private function requiresAttendancePhoto(User $user): bool
    {
        return (bool) CompanySetting::query()
            ->where('user_id', $user->accountOwnerId())
            ->value('require_attendance_photo');
    }

    private function labelAttendancePhoto(User $user, Employee $employee, array $validated, string $prefix, array &$photo, string $timezone): string
    {
        if (! $this->isSelfServiceUser($user) || ! $this->requiresAttendancePhoto($user)) {
            return $photo['binary'];
        }

        $latitude = (float) $validated[$prefix.'_latitude'];
        $longitude = (float) $validated[$prefix.'_longitude'];
        $location = $this->attendanceLocationsForEmployee($user, $employee)
            ->filter(fn (array $location): bool => $this->calculateDistanceMeters(
                $latitude, $longitude, (float) $location['latitude'], (float) $location['longitude'],
            ) <= (int) $location['radius_meters'])
            ->sortBy(fn (array $location): float => $this->calculateDistanceMeters(
                $latitude, $longitude, (float) $location['latitude'], (float) $location['longitude'],
            ))->first();
        $photo['ext'] = 'jpg';

        return AttendancePhoto::withLabel($photo['binary'], [
            ($prefix === 'check_in' ? 'Absen masuk' : 'Absen pulang').' | '.now($timezone)->format('Y-m-d H:i:s').' '.$timezone,
            'Lokasi: '.($location['name'] ?? 'WFA'),
            sprintf('GPS: %.6f, %.6f', $latitude, $longitude),
        ]);
    }

    private function livenessCacheKey(int $userId, string $token): string
    {
        return "att_liveness:{$userId}:{$token}";
    }

    /**
     * @param  array<string, mixed>  $validated
     * @param  array<string, mixed>|null  $photoResult
     */
    private function validateFaceAndLivenessPolicy(
        User $user,
        Employee $employee,
        array &$validated,
        string $photoField,
        ?array &$photoResult = null,
    ): ?JsonResponse {
        if (! $this->isSelfServiceUser($user)) {
            return null;
        }

        if ($this->requiresAttendancePhoto($user)) {
            if (empty($validated[$photoField])) {
                return $this->error('Foto wajib diambil dari kamera untuk absensi.', 422);
            }
            $prefix = str_replace('_photo', '', $photoField);
            if (! isset($validated[$prefix.'_latitude'], $validated[$prefix.'_longitude'])) {
                return $this->error('Lokasi GPS wajib terdeteksi sebelum mengambil foto absensi.', 422);
            }
        }

        if (! $this->requiresFaceRecognition($user)) {
            return null;
        }

        if (empty($validated[$photoField])) {
            return $this->error('Foto wajah wajib diambil untuk absensi.', 422);
        }

        $photoResult = AttendancePhoto::validate((string) $validated[$photoField]);
        if (! $photoResult['valid']) {
            return $this->error($photoResult['error'] ?? 'Foto presensi tidak valid atau blank.', 422);
        }

        $token = isset($validated['liveness_token']) ? trim((string) $validated['liveness_token']) : '';
        if ($token === '') {
            return $this->error('Verifikasi kedipan (liveness) wajib diselesaikan sebelum absensi.', 422);
        }

        $challenge = Cache::pull($this->livenessCacheKey($user->id, $token));
        if (! is_array($challenge) || (int) ($challenge['employee_id'] ?? 0) !== (int) $employee->id) {
            return $this->error('Sesi verifikasi kedipan tidak valid atau sudah kedaluwarsa. Silakan ulangi pemindaian wajah.', 422);
        }

        $targetBlinks = (int) ($challenge['target_blinks'] ?? 1);
        $blinks = (int) ($validated['liveness_blinks'] ?? 0);
        $durationMs = (int) ($validated['liveness_duration_ms'] ?? 0);

        if ($blinks < $targetBlinks || $durationMs < ($targetBlinks * 60) || $durationMs > 90000) {
            return $this->error('Hasil verifikasi kedipan tidak memenuhi syarat. Silakan ulangi pemindaian wajah.', 422);
        }

        if (! empty($employee->face_embedding) && is_array($employee->face_embedding)) {
            $master = array_map('floatval', $employee->face_embedding);

            if (! empty($validated['face_descriptor']) && is_array($validated['face_descriptor'])) {
                $live = array_map('floatval', $validated['face_descriptor']);
                $distance = $this->euclideanDistance($master, $live);
                if ($distance === null || $distance > 0.52) {
                    return $this->error('Wajah tidak sesuai dengan data wajah terdaftar.', 422);
                }

                $validated['face_similarity_score'] = max(0, min(100, (int) round((1 - $distance) * 100))) / 100;
            } else {
                $score = $validated['face_similarity_score'] ?? null;
                if ($score === null || (float) $score < 0.48) {
                    return $this->error('Wajah tidak sesuai dengan data wajah terdaftar.', 422);
                }
            }
        }

        return null;
    }

    /**
     * @param  list<float>  $a
     * @param  list<float>  $b
     */
    private function euclideanDistance(array $a, array $b): ?float
    {
        $count = count($a);
        if ($count === 0 || $count !== count($b)) {
            return null;
        }

        $sum = 0.0;
        for ($i = 0; $i < $count; $i++) {
            $diff = $a[$i] - $b[$i];
            $sum += $diff * $diff;
        }

        return sqrt($sum);
    }
}
