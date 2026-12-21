<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalDelegation extends Model
{
    use BelongsToAccount;

    protected $fillable = [
        'user_id',
        'delegator_employee_id',
        'delegate_employee_id',
        'request_types',
        'start_date',
        'end_date',
        'is_active',
        'reason',
        'created_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'request_types' => 'array',
            'start_date' => 'date',
            'end_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function delegator(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'delegator_employee_id');
    }

    public function delegate(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'delegate_employee_id');
    }

    public function scopeActiveOn(Builder $query, CarbonInterface|string|null $date = null): Builder
    {
        $target = $date instanceof CarbonInterface
            ? $date->toDateString()
            : ($date ?: today()->toDateString());

        return $query
            ->where('is_active', true)
            ->whereDate('start_date', '<=', $target)
            ->whereDate('end_date', '>=', $target);
    }

    public function appliesTo(string $requestType): bool
    {
        $types = $this->request_types;
        if (! is_array($types) || $types === []) {
            return true;
        }

        return in_array($requestType, $types, true);
    }
}
