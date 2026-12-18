<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Model;

class CompanySavingAdjustment extends Model
{
    use BelongsToAccount;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['balance_before' => 'decimal:2', 'balance_after' => 'decimal:2', 'amount' => 'decimal:2'];
    }
}
