<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Model;

class TravelAllowanceRate extends Model
{
    use BelongsToAccount;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['daily_amount' => 'decimal:2', 'pocket_amount' => 'decimal:2', 'is_active' => 'boolean'];
    }
}
