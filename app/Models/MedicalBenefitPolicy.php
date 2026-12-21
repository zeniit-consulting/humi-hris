<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Model;

class MedicalBenefitPolicy extends Model
{
    use BelongsToAccount;

    public const CATEGORIES = ['outpatient' => 'Rawat Jalan', 'inpatient' => 'Rawat Inap', 'eyeglasses' => 'Kacamata', 'maternity' => 'Persalinan'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['annual_limit' => 'decimal:2', 'covers_dependents' => 'boolean', 'is_active' => 'boolean', 'min_dependents' => 'integer', 'max_dependents' => 'integer'];
    }
}
