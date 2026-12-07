<?php

namespace App\Http\Requests\Hris\Concerns;

use App\Support\TieredMinuteCalculator;

trait HasPenaltyOverrideValidation
{
    /**
     * Normalize per-employee penalty override tier payloads before validation.
     *
     * @param  array<string, mixed>  $normalizedPayload
     */
    protected function preparePenaltyOverrideInputs(array &$normalizedPayload): void
    {
        foreach (['late', 'early_leave'] as $prefix) {
            $tiersKey = "{$prefix}_penalty_tiers";
            if ($this->has($tiersKey) && is_array($this->input($tiersKey))) {
                $normalizedPayload[$tiersKey] = TieredMinuteCalculator::sanitize(
                    $this->input($tiersKey),
                    'penalty_amount',
                );
            }
        }
    }

    /**
     * Validation rules for per-employee late and early-leave penalty overrides.
     *
     * @return array<string, array<int, string>>
     */
    protected function penaltyOverrideRules(): array
    {
        $rules = [];

        foreach (['late', 'early_leave'] as $prefix) {
            $rules["override_{$prefix}_penalty"] = ['sometimes', 'boolean'];
            $rules["{$prefix}_penalty_enabled"] = ['nullable', 'boolean'];
            $rules["{$prefix}_tolerance_minutes"] = ['nullable', 'integer', 'min:0', 'max:480'];
            $rules["{$prefix}_penalty_type"] = ['nullable', 'string', 'in:tiered,progressive'];
            $rules["{$prefix}_penalty_tiers"] = ['nullable', 'array', 'max:50'];
            $rules["{$prefix}_penalty_tiers.*.from_minute"] = ['nullable', 'integer', 'min:0'];
            $rules["{$prefix}_penalty_tiers.*.to_minute"] = ['nullable', 'integer', 'min:0'];
            $rules["{$prefix}_penalty_tiers.*.penalty_amount"] = ['nullable', 'numeric', 'min:0'];
            $rules["{$prefix}_penalty_tiers.*.description"] = ['nullable', 'string', 'max:100'];
            $rules["{$prefix}_base_penalty_minutes"] = ['nullable', 'integer', 'min:0', 'max:480'];
            $rules["{$prefix}_base_penalty_amount"] = ['nullable', 'numeric', 'min:0'];
            $rules["{$prefix}_incremental_penalty_amount"] = ['nullable', 'numeric', 'min:0'];
            $rules["{$prefix}_incremental_unit_minutes"] = ['nullable', 'integer', 'min:1', 'max:240'];
        }

        return $rules;
    }
}
