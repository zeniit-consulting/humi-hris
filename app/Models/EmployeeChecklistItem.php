<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeChecklistItem extends Model
{
    protected $fillable = [
        'employee_checklist_id',
        'template_item_id',
        'title',
        'category',
        'assigned_role',
        'auto_check_key',
        'is_required',
        'is_completed',
        'is_auto_completed',
        'completed_by_user_id',
        'completed_at',
        'notes',
        'sort_order',
        'employee_action_required', 'phase', 'employee_is_completed', 'employee_notes',
    ];

    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'is_completed' => 'boolean',
            'is_auto_completed' => 'boolean',
            'completed_at' => 'datetime',
            'sort_order' => 'integer',
            'employee_action_required' => 'boolean', 'employee_is_completed' => 'boolean',
        ];
    }

    public function checklist(): BelongsTo
    {
        return $this->belongsTo(EmployeeChecklist::class, 'employee_checklist_id');
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by_user_id');
    }
}
