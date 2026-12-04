<?php

namespace App\Http\Requests\Hris;

use App\Models\EmployeeAllowance;
use App\Support\FixedAllowanceAmount;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEmployeeAllowanceRequest extends FormRequest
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
        $payload = [
            'calculation_type' => EmployeeAllowance::normalizeCalculationType(
                $this->input('calculation_type') !== null ? (string) $this->input('calculation_type') : null
            ),
        ];

        if ($this->has('amount')) {
            $payload['amount'] = FixedAllowanceAmount::normalize($this->input('amount'));
        }

        $this->merge($payload);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'min:0', 'max:'.FixedAllowanceAmount::MAX],
            'calculation_type' => ['required', Rule::in(EmployeeAllowance::CALCULATION_TYPES)],
            'is_active' => ['sometimes', 'boolean'],
            'effective_start_date' => ['nullable', 'date'],
            'effective_end_date' => ['nullable', 'date', 'after_or_equal:effective_start_date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }
}
