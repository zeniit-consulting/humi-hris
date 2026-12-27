<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ErrorAuditLog extends Model
{
    protected $fillable = [
        'level',
        'source',
        'exception_class',
        'message',
        'file',
        'line',
        'url',
        'http_method',
        'status_code',
        'user_id',
        'owner_id',
        'ip_address',
        'user_agent',
        'context',
        'stack_trace',
    ];

    protected function casts(): array
    {
        return [
            'line' => 'integer',
            'status_code' => 'integer',
            'context' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }
}
