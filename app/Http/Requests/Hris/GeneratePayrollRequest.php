<?php

namespace App\Http\Requests\Hris;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class GeneratePayrollRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('service_fee_total')) {
            $cleaned = preg_replace('/[^0-9]/', '', (string) $this->input('service_fee_total'));
            $this->merge([
                'service_fee_total' => $cleaned === '' ? null : $cleaned,
            ]);
        }
    }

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
        $ownerId = $this->user()?->accountOwnerId();

        return [
            'period' => ['required', 'date_format:Y-m'],
            'period_start' => ['nullable', 'date'],
            'period_end' => ['nullable', 'date', 'after_or_equal:period_start'],
            'batch_purpose' => ['nullable', 'in:regular,additional'],
            'run_id' => ['nullable', 'integer', Rule::exists('payroll_runs', 'id')->where('user_id', $ownerId)->where('type', 'regular')],
            'selected_employee_ids' => ['nullable', 'array', 'min:1'],
            'selected_employee_ids.*' => ['integer', 'distinct', Rule::exists('employees', 'id')->where('user_id', $ownerId)],
            'employee_scope' => ['nullable', 'in:all,parent_only'],
            'excluded_employee_ids' => ['nullable', 'array'],
            'excluded_employee_ids.*' => [
                'integer',
                Rule::exists('employees', 'id')->where('user_id', $ownerId),
            ],
            'service_fee_total' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'period.required' => 'Periode payroll wajib diisi.',
            'period.date_format' => 'Format periode payroll tidak valid (gunakan YYYY-MM).',
            'period_start.date' => 'Tanggal mulai periode tidak valid.',
            'period_end.date' => 'Tanggal akhir periode tidak valid.',
            'period_end.after_or_equal' => 'Tanggal akhir periode tidak boleh sebelum tanggal mulai.',
            'batch_purpose.in' => 'Jenis batch payroll tidak valid.',
            'run_id.integer' => 'ID batch payroll tidak valid.',
            'run_id.exists' => 'Batch payroll tidak ditemukan atau bukan milik akun ini.',
            'selected_employee_ids.array' => 'Format pilihan karyawan tidak valid.',
            'selected_employee_ids.min' => 'Pilih minimal 1 karyawan untuk generate payroll.',
            'selected_employee_ids.*.integer' => 'ID karyawan yang dipilih tidak valid.',
            'selected_employee_ids.*.distinct' => 'Terdapat duplikasi karyawan yang dipilih.',
            'selected_employee_ids.*.exists' => 'Salah satu karyawan yang dipilih tidak ditemukan.',
            'employee_scope.in' => 'Cakupan karyawan tidak valid.',
            'service_fee_total.numeric' => 'Total service fee harus berupa angka.',
            'service_fee_total.min' => 'Total service fee tidak boleh bernilai negatif.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        Log::warning('Payroll generate request validation failed', [
            'owner_id' => $this->user()?->accountOwnerId(),
            'user_id' => $this->user()?->id,
            'period' => $this->input('period'),
            'period_start' => $this->input('period_start'),
            'period_end' => $this->input('period_end'),
            'batch_purpose' => $this->input('batch_purpose'),
            'run_id' => $this->input('run_id'),
            'selected_employee_ids_count' => is_array($this->input('selected_employee_ids'))
                ? count($this->input('selected_employee_ids'))
                : null,
            'service_fee_total' => $this->input('service_fee_total'),
            'errors' => $validator->errors()->toArray(),
        ]);

        parent::failedValidation($validator);
    }
}
