<?php

namespace App\Http\Requests\Hris;

use App\Models\WorkShift;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreScheduleRosterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $ownerId = $this->user()?->accountOwnerId();
        $codeByName = [];
        $codeByCode = [];

        if ($ownerId) {
            WorkShift::query()
                ->where('user_id', $ownerId)
                ->get(['code', 'name'])
                ->each(function (WorkShift $shift) use (&$codeByName, &$codeByCode): void {
                    $code = (string) $shift->code;
                    $codeKey = mb_strtolower(trim($code));
                    if ($codeKey !== '') {
                        $codeByCode[$codeKey] = $code;
                    }

                    $nameKey = mb_strtolower(trim((string) $shift->name));
                    if ($nameKey !== '') {
                        $codeByName[$nameKey] = $code;
                    }
                });
        }

        $resolveShiftCode = static function (mixed $item) use ($codeByName, $codeByCode): mixed {
            if (! is_string($item)) {
                return $item;
            }

            $trimmed = trim($item);
            if ($trimmed === '') {
                return '';
            }

            $lower = mb_strtolower($trimmed);

            return $codeByName[$lower] ?? $codeByCode[$lower] ?? strtoupper($trimmed);
        };

        $payload = [];

        if ($this->has('pattern') && is_array($this->input('pattern'))) {
            $payload['pattern'] = array_values(array_filter(array_map(
                $resolveShiftCode,
                $this->input('pattern')
            ), fn ($item) => $item !== '' && $item !== null));
        }

        if ($this->has('weekly_pattern') && is_array($this->input('weekly_pattern'))) {
            $payload['weekly_pattern'] = collect($this->input('weekly_pattern'))
                ->mapWithKeys(fn ($code, $day) => [
                    (string) $day => $resolveShiftCode($code),
                ])
                ->filter(fn ($code) => $code !== '' && $code !== null)
                ->all();
        }

        if ($payload !== []) {
            $this->merge($payload);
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
        $scope = $this->input('apply_scope') ?? 'single';
        $patternMode = $this->input('pattern_mode') ?? 'sequence';

        return [
            'apply_scope' => ['nullable', 'string', Rule::in(['single', 'selected', 'all'])],
            'pattern_mode' => ['nullable', 'string', Rule::in(['sequence', 'weekly'])],
            'employee_id' => [
                Rule::excludeIf($scope !== 'single'),
                'required',
                'integer',
                Rule::exists('employees', 'id')->where('user_id', $ownerId),
            ],
            'target_employee_ids' => [
                Rule::excludeIf($scope !== 'selected'),
                'required',
                'array',
                'min:1',
            ],
            'target_employee_ids.*' => [
                Rule::excludeIf($scope !== 'selected'),
                'integer',
                Rule::exists('employees', 'id')->where('user_id', $ownerId),
            ],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'pattern' => [
                Rule::excludeIf($patternMode === 'weekly'),
                'required',
                'array',
                'min:1',
            ],
            'pattern.*' => [
                Rule::excludeIf($patternMode === 'weekly'),
                'required',
                'string',
                Rule::exists('work_shifts', 'code')->where('user_id', $ownerId),
            ],
            'weekly_pattern' => [
                Rule::excludeIf($patternMode !== 'weekly'),
                'required',
                'array',
                'min:1',
            ],
            'weekly_pattern.*' => [
                Rule::excludeIf($patternMode !== 'weekly'),
                'required',
                'string',
                Rule::exists('work_shifts', 'code')->where('user_id', $ownerId),
            ],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'employee_id.required' => 'Pilih karyawan yang akan diterapkan jadwal roster.',
            'employee_id.exists' => 'Karyawan yang dipilih tidak valid.',
            'target_employee_ids.required' => 'Pilih minimal satu karyawan tujuan.',
            'target_employee_ids.min' => 'Pilih minimal satu karyawan tujuan.',
            'target_employee_ids.*.exists' => 'Karyawan tujuan tidak valid.',
            'start_date.required' => 'Tanggal mulai wajib diisi.',
            'start_date.date' => 'Format tanggal mulai tidak valid.',
            'end_date.required' => 'Tanggal selesai wajib diisi.',
            'end_date.date' => 'Format tanggal selesai tidak valid.',
            'end_date.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'pattern.required' => 'Pola shift wajib diisi.',
            'pattern.min' => 'Pola shift minimal harus memiliki 1 shift.',
            'pattern.*.required' => 'Shift wajib diisi.',
            'pattern.*.exists' => 'Shift :input tidak valid atau tidak ditemukan.',
            'weekly_pattern.required' => 'Pilih jadwal shift mingguan terlebih dahulu.',
            'weekly_pattern.*.required' => 'Setiap hari pada pola mingguan wajib memiliki shift.',
            'weekly_pattern.*.exists' => 'Shift :input pada pola mingguan tidak valid.',
        ];
    }
}
