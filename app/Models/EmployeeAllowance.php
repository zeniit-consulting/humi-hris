<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeAllowance extends Model
{
    /** @use HasFactory<\Database\Factories\EmployeeAllowanceFactory> */
    use HasFactory, BelongsToAccount;

    public const CALCULATION_TYPES = ['monthly', 'daily'];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'employee_id',
        'name',
        'amount',
        'calculation_type',
        'is_active',
        'effective_start_date',
        'effective_end_date',
        'notes',
    ];

    /**
     * Normalize calculation type with safe monthly fallback.
     */
    public static function normalizeCalculationType(?string $value): string
    {
        return in_array($value, self::CALCULATION_TYPES, true) ? $value : 'monthly';
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'is_active' => 'boolean',
            'effective_start_date' => 'date',
            'effective_end_date' => 'date',
        ];
    }

    /**
     * Get employee that owns this allowance.
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
