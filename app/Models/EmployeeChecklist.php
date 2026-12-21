<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmployeeChecklist extends Model
{
    use BelongsToAccount;

    protected $fillable = [
        'user_id',
        'employee_id',
        'template_id',
        'type',
        'status',
        'started_at',
        'completed_at',
        'employee_submitted_at', 'employee_submitted_by', 'employee_submission_notes',
        'hr_verified_at', 'hr_verified_by', 'hr_review_notes', 'review_log',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'employee_submitted_at' => 'datetime', 'hr_verified_at' => 'datetime', 'review_log' => 'array',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(ChecklistTemplate::class, 'template_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(EmployeeChecklistItem::class)->orderBy('sort_order')->orderBy('id');
    }
}
