<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeDeduction extends Model
{
    /** @use HasFactory<\Database\Factories\EmployeeDeductionFactory> */
    use HasFactory, BelongsToAccount;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'employee_id',
        'type',
        'status',
        'amount',
        'deduction_date',
        'notes',
        'approved_by',
        'approved_at',
        'rejection_reason',
        'installment_group_id',
        'installment_number',
        'installment_count',
        'total_amount',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'deduction_date' => 'date',
            'approved_at' => 'datetime',
            'installment_number' => 'integer',
            'installment_count' => 'integer',
            'total_amount' => 'decimal:2',
        ];
    }

    /**
     * Get employee that owns this deduction.
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
