<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PublicHoliday extends Model
{
    /** @use HasFactory<\Database\Factories\PublicHolidayFactory> */
    use BelongsToAccount, HasFactory;

    protected $fillable = [
        'user_id',
        'date',
        'name',
        'holiday_type',
        'religion',
        'is_national_holiday',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'holiday_type' => 'string',
            'religion' => 'string',
            'is_national_holiday' => 'boolean',
        ];
    }

    /**
     * Determine whether this holiday is explicitly tagged for the employee's religion.
     */
    public function matchesEmployeeReligion(?Employee $employee): bool
    {
        $holidayReligion = trim((string) ($this->religion ?? ''));
        $employeeReligion = trim((string) ($employee?->religion ?? ''));

        if ($holidayReligion === '' || $employeeReligion === '') {
            return false;
        }

        return mb_strtolower($holidayReligion) === mb_strtolower($employeeReligion);
    }
}
