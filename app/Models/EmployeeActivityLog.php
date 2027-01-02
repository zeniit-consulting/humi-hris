<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeActivityLog extends Model
{
    use BelongsToAccount, HasFactory;

    public const array CATEGORIES = [
        'pekerjaan',
        'rapat',
        'kunjungan',
        'kendala',
        'lainnya',
    ];

    protected $fillable = [
        'user_id',
        'employee_id',
        'activity_date',
        'title',
        'description',
        'category',
        'start_time',
        'end_time',
    ];

    protected function casts(): array
    {
        return [
            'activity_date' => 'date',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
