<?php

namespace App\Http\Requests\Hris;

use App\Models\EmployeeAttendance;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAttendanceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var EmployeeAttendance $attendance */
        $attendance = $this->route('employeeAttendance');
        $ownerId = $this->user()->accountOwnerId();

        $isDateUnchanged = $attendance && $this->filled('attendance_date') && (
            (is_string($attendance->attendance_date) && $attendance->attendance_date === (string) $this->input('attendance_date')) ||
            ($attendance->attendance_date instanceof \DateTimeInterface && $attendance->attendance_date->format('Y-m-d') === (string) $this->input('attendance_date'))
        );

        $attendanceDateRules = ['required', 'date'];
        if (! $isDateUnchanged) {
            $attendanceDateRules[] = Rule::unique('employee_attendances', 'attendance_date')
                ->where(fn ($query) => $query
                    ->where('employee_id', $this->integer('employee_id'))
                    ->where('user_id', $ownerId))
                ->ignore($attendance->id)
                ->withoutTrashed();
        }

        return [
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'id')->where('user_id', $ownerId)],
            'shift_id' => ['nullable', 'integer', Rule::exists('work_shifts', 'id')->where('user_id', $ownerId)],
            'attendance_date' => $attendanceDateRules,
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
