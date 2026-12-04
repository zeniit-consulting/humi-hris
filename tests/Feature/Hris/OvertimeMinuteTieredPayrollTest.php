<?php

namespace Tests\Feature\Hris;

use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\OvertimeRequest;
use App\Models\PayrollRun;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OvertimeMinuteTieredPayrollTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_configure_minute_tiered_overtime_and_payroll_computes_tiers(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($owner)
            ->patch(route('settings.payroll.update'), [
                'active_working_days' => 22,
                'auto_deduct_leave_for_missing_checkout' => false,
                'overtime_calculation_mode' => 'minute_tiered',
                'overtime_rate_type' => 'formula',
                'overtime_minute_tiers' => [
                    ['from_minute' => 60, 'to_minute' => 90, 'nominal' => 75_000, 'description' => '60-90 menit'],
                    ['from_minute' => 10, 'to_minute' => 30, 'nominal' => 20_000, 'description' => '10-30 menit'],
                    ['from_minute' => 31, 'to_minute' => 59, 'nominal' => 45_000, 'description' => '31-59 menit'],
                ],
            ])
            ->assertRedirect(route('settings.payroll.edit'))
            ->assertSessionHasNoErrors();

        $setting = CompanySetting::query()->where('user_id', $owner->id)->firstOrFail();
        $this->assertSame('minute_tiered', $setting->overtime_calculation_mode);
        $this->assertCount(3, $setting->overtime_minute_tiers);
        $this->assertSame(10, $setting->overtime_minute_tiers[0]['from_minute']);

        $employee = Employee::factory()->create([
            'user_id' => $owner->id,
            'hire_date' => '2026-01-01',
            'base_salary' => 4_000_000,
            'pph21_method' => 'none',
            'pph21_enabled' => false,
            'bpjs_kesehatan_enabled' => false,
            'bpjs_ketenagakerjaan_enabled' => false,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        // 20 min -> 20,000
        OvertimeRequest::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'work_date' => '2026-05-05',
            'start_time' => '17:00',
            'end_time' => '17:20',
            'break_minutes' => 0,
            'total_hours' => 0.33,
            'status' => 'approved',
            'is_event' => false,
        ]);

        // 45 min -> 45,000
        OvertimeRequest::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'work_date' => '2026-05-06',
            'start_time' => '17:00',
            'end_time' => '17:45',
            'break_minutes' => 0,
            'total_hours' => 0.75,
            'status' => 'approved',
            'is_event' => false,
        ]);

        // 75 min -> 75,000
        OvertimeRequest::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'work_date' => '2026-05-07',
            'start_time' => '17:00',
            'end_time' => '18:15',
            'break_minutes' => 0,
            'total_hours' => 1.25,
            'status' => 'approved',
            'is_event' => false,
        ]);

        // 5 min (< 10 min minimum tier) -> 0
        OvertimeRequest::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'work_date' => '2026-05-08',
            'start_time' => '17:00',
            'end_time' => '17:05',
            'break_minutes' => 0,
            'total_hours' => 0.08,
            'status' => 'approved',
            'is_event' => false,
        ]);

        $this->actingAs($owner)
            ->post(route('hris.payrolls.generate'), ['period' => '2026-05'])
            ->assertRedirect();

        $run = PayrollRun::query()->where('user_id', $owner->id)->where('period', '2026-05')->latest('id')->firstOrFail();
        $item = $run->items()->where('employee_id', $employee->id)->firstOrFail();

        $this->assertEquals(140_000.0, (float) $item->overtime_pay);
    }
}
