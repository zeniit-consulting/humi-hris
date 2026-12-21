<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessTrip extends Model
{
    use BelongsToAccount;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date', 'rate_snapshot' => 'array', 'expenses' => 'array',
            'days' => 'integer', 'actual_days' => 'integer', 'escalated_at' => 'datetime', 'allowance_total' => 'decimal:2', 'estimated_expenses' => 'decimal:2',
            'advance_requested' => 'decimal:2', 'advance_paid' => 'decimal:2', 'advance_paid_at' => 'datetime',
            'approval_levels' => 'integer', 'approval_stage' => 'integer', 'first_approved_at' => 'datetime', 'approved_at' => 'datetime',
            'actual_expenses' => 'decimal:2', 'actual_total' => 'decimal:2', 'refund_due' => 'decimal:2', 'additional_due' => 'decimal:2',
            'refund_received' => 'decimal:2', 'additional_paid' => 'decimal:2', 'settlement_submitted_at' => 'datetime',
            'settlement_approved_at' => 'datetime', 'closed_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $trip) => app(\App\Services\ApprovalWorkflowService::class)->snapshot($trip));
        static::created(fn (self $trip) => $trip->forceFill(['number' => 'SPPD-'.str_replace('-', '', $trip->start_date->toDateString()).'-'.str_pad((string) $trip->id, 6, '0', STR_PAD_LEFT)])->saveQuietly());
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
