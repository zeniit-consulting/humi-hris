<?php

namespace App\Http\Requests\Hris;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAttendanceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $user = $this->user();
        if (! $user || $user->role !== 'user' || ! $user->employee_id || empty($this->input('check_in_at'))) {
            return;
        }

        $employee = \App\Models\Employee::query()->find($user->employee_id);
        if (! $employee) {
            return;
        }

        $timezone = (string) $this->input('timezone', $this->header('X-Timezone', $employee->timezone ?: config('app.timezone')));
        if (! in_array($timezone, timezone_identifiers_list(), true)) {
            $timezone = $employee->timezone ?: config('app.timezone');
        }

        $rawCheckIn = (string) $this->input('check_in_at');
        $hasOffset = preg_match('/(?:Z|[+-]\d{2}:?\d{2})$/i', $rawCheckIn) === 1;
        try {
            $referenceTime = $hasOffset
                ? \Illuminate\Support\Carbon::parse($rawCheckIn)->setTimezone($timezone)
                : \Illuminate\Support\Carbon::parse($rawCheckIn, $timezone);
        } catch (\Throwable) {
            return;
        }

        $statusService = app(\App\Services\AttendanceStatusService::class);
        $hasActiveOpenAttendance = \App\Models\EmployeeAttendance::query()
            ->with('shift:id,code,name,start_time,end_time,is_day_off')
            ->where('employee_id', $employee->id)
            ->whereNull('check_out_at')
            ->whereDate('attendance_date', '>=', $referenceTime->copy()->subDay()->toDateString())
            ->orderByDesc('attendance_date')
            ->orderByDesc('id')
            ->get()
            ->contains(fn (\App\Models\EmployeeAttendance $attendance): bool => $statusService->isOpenAttendanceActive($attendance, $referenceTime, $timezone));

        if ($hasActiveOpenAttendance) {
            return;
        }

        $upcomingMidnight = $statusService->resolveUpcomingMidnightShift(
            $employee,
            $referenceTime,
            $user->accountOwnerId(),
            $timezone,
        );

        if ($upcomingMidnight !== null) {
            $this->merge([
                'attendance_date' => $upcomingMidnight['attendance_date'],
                'shift_id' => $this->input('shift_id') ?? $upcomingMidnight['shift']?->id,
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $ownerId = $this->user()->accountOwnerId();

        return [
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'id')->where('user_id', $ownerId)],
            'shift_id' => ['nullable', 'integer', Rule::exists('work_shifts', 'id')->where('user_id', $ownerId)],
            'attendance_date' => [
                'required',
                'date',
                Rule::unique('employee_attendances', 'attendance_date')
                    ->where(fn ($query) => $query
                        ->where('employee_id', $this->integer('employee_id'))
                        ->where('user_id', $ownerId))
                    ->withoutTrashed(),
            ],
            'status' => ['required', Rule::in(['present', 'late', 'on_leave', 'absent'])],
            'check_in_at' => ['nullable', 'date'],
            'check_in_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'check_in_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'check_in_photo' => ['nullable', 'string'],
            'break_start_at' => ['nullable', 'date'],
            'break_end_at' => ['nullable', 'date', 'after_or_equal:break_start_at'],
            'check_out_at' => ['nullable', 'date', 'after_or_equal:check_in_at'],
            'check_out_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'check_out_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'check_out_photo' => ['nullable', 'string'],
            'face_similarity_score' => ['nullable', 'numeric', 'between:0,1'],
            'face_descriptor' => ['nullable', 'array', 'size:128'],
            'face_descriptor.*' => ['required', 'numeric'],
            'liveness_token' => ['nullable', 'string', 'max:128'],
            'liveness_blinks' => ['nullable', 'integer', 'min:0', 'max:20'],
            'liveness_duration_ms' => ['nullable', 'integer', 'min:0', 'max:120000'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }
}
