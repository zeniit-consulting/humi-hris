<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalEscalationLog extends Model
{
    use BelongsToAccount;

    protected $fillable = [
        'user_id',
        'request_type',
        'request_id',
        'stage',
        'from_employee_id',
        'to_employee_id',
        'sla_hours',
        'escalated_at',
    ];

    protected function casts(): array
    {
        return [
            'stage' => 'integer',
            'sla_hours' => 'integer',
            'escalated_at' => 'datetime',
        ];
    }

    public function fromEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'from_employee_id');
    }

    public function toEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'to_employee_id');
    }
}
