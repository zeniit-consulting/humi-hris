<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveRequest extends Model
{
    /** @use HasFactory<\Database\Factories\LeaveRequestFactory> */
    use BelongsToAccount, HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'request_number',
        'employee_id',
        'leave_type',
        'start_date',
        'end_date',
        'total_days',
        'reason',
        'attachment',
        'attachment_name',
        'status',
        'approval_stage',
        'approval_levels', 'first_approver_employee_id', 'second_approver_employee_id', 'rejection_stage',
        'delegated_from_employee_id', 'escalated_at',
        'first_approved_by',
        'first_approved_at',
        'approved_by',
        'approved_at',
        'rejection_reason',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'request_number' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'total_days' => 'decimal:2',
            'approval_stage' => 'integer',
            'approval_levels' => 'integer', 'rejection_stage' => 'integer',
            'first_approved_at' => 'datetime',
            'approved_at' => 'datetime',
            'escalated_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $request): void {
            app(\App\Services\ApprovalWorkflowService::class)->snapshot($request);

            if ($request->request_number === null && $request->user_id) {
                $max = (int) self::withoutGlobalScopes()
                    ->where('user_id', $request->user_id)
                    ->lockForUpdate()
                    ->max('request_number');

                $request->request_number = $max + 1;
            }
        });
    }

    /**
     * Get employee for this leave request.
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * Get approver user.
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function firstApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'first_approved_by');
    }
}
