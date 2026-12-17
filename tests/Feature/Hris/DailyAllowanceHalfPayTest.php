<?php

namespace Tests\Feature\Hris;

use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\EmployeeAllowance;
use App\Models\EmployeeAttendance;
use App\Models\User;
use App\Services\PayrollGenerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DailyAllowanceHalfPayTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_selected_daily_allowances_receive_half_pay_above_threshold_once_per_day(): void
    {
        $owner = User::factory()->create();
        $employee = Employee::factory()->create(['user_id' => $owner->id, 'hire_date' => '2025-01-01']);
        foreach (['Tunjangan Makan' => 'daily', 'Tunjangan Transport' => 'daily', 'Tunjangan Lain' => 'daily', 'Jabatan' => 'monthly'] as $name => $type) {
            EmployeeAllowance::query()->create(['user_id' => $owner->id, 'employee_id' => $employee->id, 'name' => $name, 'calculation_type' => $type, 'amount' => 20000, 'is_active' => true]);
        }
        foreach (['2026-12-01' => [120, 120], '2026-12-02' => [121, 0], '2026-12-03' => [0, 121], '2026-12-04' => [121, 121]] as $date => [$late, $early]) {
            $row = EmployeeAttendance::query()->create(['user_id' => $owner->id, 'employee_id' => $employee->id, 'attendance_date' => $date, 'status' => 'present']);
            $row->updateQuietly(['late_minutes' => $late, 'early_leave_minutes' => $early]);
        }
        $setting = new CompanySetting(['daily_allowance_half_pay_enabled' => true, 'daily_allowance_late_hours' => 2, 'daily_allowance_early_hours' => 2]);
        $method = new \ReflectionMethod(PayrollGenerationService::class, 'resolveAllowanceBreakdown');
        $dates = array_fill_keys(['2026-12-01', '2026-12-02', '2026-12-03', '2026-12-04'], true);
        $result = $method->invoke(app(PayrollGenerationService::class), $employee->load('allowances'), Carbon::parse('2026-12-01'), Carbon::parse('2026-12-31'), 1, $setting, $dates);
        $this->assertEquals(50000, $result['breakdown']['Tunjangan Makan']);
        $this->assertEquals(50000, $result['breakdown']['Tunjangan Transport']);
        $this->assertEquals(80000, $result['breakdown']['Tunjangan Lain']);
        $this->assertEquals(20000, $result['breakdown']['Jabatan']);
        $this->assertCount(3, $result['daily_details']['Tunjangan Makan']['half_pay_dates']);
        $setting->daily_allowance_half_pay_enabled = false;
        $result = $method->invoke(app(PayrollGenerationService::class), $employee, Carbon::parse('2026-12-01'), Carbon::parse('2026-12-31'), 1, $setting, $dates);
        $this->assertEquals(80000, $result['breakdown']['Tunjangan Makan']);
    }
}
