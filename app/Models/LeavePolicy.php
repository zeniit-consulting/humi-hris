<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Model;

class LeavePolicy extends Model
{
    use BelongsToAccount;

    protected $fillable = [
        'user_id',
        'leave_type',
        'policy_type',
        'policy_type_by_employment_type',
        'yearly_days',
        'pkwtt_conversion_bonus_days',
        'waiting_period_months',
        'max_days_per_request',
        'min_notice_days',
        'approval_levels',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'policy_type_by_employment_type' => 'array',
            'yearly_days' => 'integer',
            'pkwtt_conversion_bonus_days' => 'float',
            'waiting_period_months' => 'integer',
            'max_days_per_request' => 'integer',
            'min_notice_days' => 'integer',
            'approval_levels' => 'integer',
        ];
    }

    public function isLumpSum(): bool
    {
        return in_array($this->policy_type, ['annual', 'prorated', 'anniversary'], true);
    }

    public function isAccrual(): bool
    {
        return $this->policy_type === 'monthly_accrual';
    }

    public function hasAccrualMethod(): bool
    {
        if ($this->isAccrual()) {
            return true;
        }

        $overrides = is_array($this->policy_type_by_employment_type)
            ? $this->policy_type_by_employment_type
            : [];

        return in_array('monthly_accrual', $overrides, true);
    }

    /**
     * Return a policy instance with policy_type overridden for the employee's employment_type if configured.
     */
    public function effectivePolicyFor(Employee $employee): self
    {
        $overrides = is_array($this->policy_type_by_employment_type)
            ? $this->policy_type_by_employment_type
            : [];

        $empType = strtoupper(trim((string) ($employee->employment_type ?? '')));
        if ($empType === '') {
            return $this;
        }

        foreach ($overrides as $key => $method) {
            if (strtoupper(trim((string) $key)) === $empType && in_array($method, ['annual', 'prorated', 'monthly_accrual', 'anniversary'], true)) {
                $effective = clone $this;
                $effective->policy_type = $method;

                return $effective;
            }
        }

        return $this;
    }
}
