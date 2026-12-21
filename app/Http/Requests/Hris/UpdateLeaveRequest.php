<?php

namespace App\Http\Requests\Hris;

use App\Http\Requests\Hris\Concerns\ValidatesAnnualLeavePolicy;
use App\Models\CompanySetting;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLeaveRequest extends FormRequest
{
    use ValidatesAnnualLeavePolicy;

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
        $ownerId = $this->user()->accountOwnerId();
        $configured = CompanySetting::forAccount($ownerId)->first()?->allowed_leave_types;
        $allowedLeaveTypes = is_array($configured) && $configured !== []
            ? array_values(array_intersect(array_unique($configured), CompanySetting::DEFAULT_LEAVE_TYPES))
            : CompanySetting::DEFAULT_LEAVE_TYPES;
        if ($allowedLeaveTypes === []) {
            $allowedLeaveTypes = CompanySetting::DEFAULT_LEAVE_TYPES;
        }
        $existingLeave = $this->route('leave');
        if ($existingLeave && isset($existingLeave->leave_type) && ! in_array($existingLeave->leave_type, $allowedLeaveTypes, true)) {
            $allowedLeaveTypes[] = $existingLeave->leave_type;
        }

        return [
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'id')->where('user_id', $ownerId)],
            'leave_type' => ['required', Rule::in($allowedLeaveTypes)],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['nullable', 'string', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf,webp', 'max:5120'],
            'status' => ['required', Rule::in(['pending', 'approved', 'rejected', 'cancelled'])],
            'rejection_reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
