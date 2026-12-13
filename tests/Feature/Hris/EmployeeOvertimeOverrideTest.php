<?php

namespace Tests\Feature\Hris;

use App\Models\CompanySetting;
use App\Models\Division;
use App\Models\Employee;
use App\Models\OvertimeRequest;
use App\Models\PayrollRun;
use App\Models\Position;
use App\Models\User;
use App\Services\PayrollGenerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeOvertimeOverrideTest extends TestCase
{
    use RefreshDatabase;

    public function test_payroll_uses_each_employees_regular_overtime_rules_and_keeps_company_and_event_rules(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $setting = CompanySetting::query()->updateOrCreate(['user_id' => $owner->id], [
            'name' => 'Custom overtime', 'working_days_type' => 'fixed', 'active_working_days' => 22,
            'overtime_calculation_mode' => 'hourly', 'overtime_rate_type' => 'formula',
            'overtime_hour_divisor' => 173, 'overtime_multiplier_hour1' => 1.5, 'overtime_multiplier_subsequent' => 2,
        ]);
        $cases = [
            [false, ['overtime_rate_type' => 'fixed', 'overtime_fixed_rate_per_hour' => 99999], 15000],
            [true, ['overtime_rate_type' => 'fixed', 'overtime_fixed_rate_per_hour' => 25000], 25000],
            [true, ['overtime_rate_type' => 'formula', 'overtime_hour_divisor' => 100, 'overtime_multiplier_hour1' => 2], 34600],
            [true, ['overtime_calculation_mode' => 'minute_tiered', 'overtime_minute_tiers' => [['from_minute' => 1, 'to_minute' => 60, 'nominal' => 45000]]], 45000],
            [true, ['overtime_rate_type' => 'fixed', 'overtime_fixed_rate_per_hour' => 0], 0],
            [true, ['overtime_rate_type' => 'fixed', 'overtime_fixed_rate_per_hour' => 25000], 22000, 0.88],
            [false, [], 13200, 0.88],
            [true, ['overtime_calculation_mode' => 'threshold_daily', 'overtime_threshold_hours' => 1, 'overtime_rate_type' => 'fixed', 'overtime_fixed_rate_per_hour' => 25000], 200000],
        ];
        $employees = [];
        foreach ($cases as $case) {
            [$override, $rules, $expected] = $case;
            $hours = $case[3] ?? 1;
            $employee = Employee::factory()->create([
                'user_id' => $owner->id, 'hire_date' => '2026-01-01', 'base_salary' => 1730000,
                'employment_type' => 'PKWTT', 'employment_status' => 'active', 'is_active' => true,
                'pph21_method' => 'none', 'pph21_enabled' => false, 'bpjs_kesehatan_enabled' => false, 'bpjs_ketenagakerjaan_enabled' => false,
                'override_overtime' => $override, 'overtime_settings' => $rules,
            ]);
            OvertimeRequest::query()->create([
                'user_id' => $owner->id, 'employee_id' => $employee->id, 'work_date' => '2026-05-05',
                'start_time' => '17:00', 'end_time' => $hours < 1 ? '17:53' : '18:00', 'total_hours' => $hours, 'status' => 'approved', 'is_event' => false,
            ]);
            $employees[] = [$employee, $expected];
        }
        OvertimeRequest::query()->create([
            'user_id' => $owner->id, 'employee_id' => $employees[1][0]->id, 'work_date' => '2026-05-06',
            'start_time' => '17:00', 'end_time' => '18:00', 'total_hours' => 1, 'status' => 'approved',
            'is_event' => true, 'event_name' => 'Event', 'event_nominal' => 9000,
        ]);
        $this->actingAs($owner)->post(route('hris.payrolls.generate'), ['period' => '2026-05'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $run = PayrollRun::query()->where('user_id', $owner->id)->where('period', '2026-05')->firstOrFail();
        foreach ($employees as $index => [$employee, $expected]) {
            $this->assertEquals($expected + ($index === 1 ? 9000 : 0), $run->items()->where('employee_id', $employee->id)->value('overtime_pay'));
        }
        $this->assertSame('formula', $setting->fresh()->overtime_rate_type);
        $employees[1][0]->update(['override_overtime' => false, 'overtime_settings' => null]);
        app(PayrollGenerationService::class)->recalculateRun($run);
        $this->assertEquals(24000, $run->items()->where('employee_id', $employees[1][0]->id)->value('overtime_pay'));
    }

    public function test_admin_can_store_clear_and_validate_custom_overtime_settings(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $division = Division::factory()->create(['user_id' => $owner->id]);
        $position = Position::factory()->create(['user_id' => $owner->id, 'division_id' => $division->id]);
        $payload = [
            'employee_code' => 'EMP-OT', 'full_name' => 'Custom Overtime', 'hire_date' => '2026-01-01',
            'employment_status' => 'active', 'employment_type' => 'PKWTT', 'is_active' => true,
            'division_id' => $division->id, 'position_id' => $position->id, 'base_salary' => 1730000,
            'pph21_enabled' => false, 'pph21_method' => 'none',
            'override_overtime' => true,
            'overtime_settings' => ['overtime_calculation_mode' => 'hourly', 'overtime_rate_type' => 'fixed', 'overtime_fixed_rate_per_hour' => 30000],
        ];
        $this->actingAs($owner)->post(route('hris.employees.store'), $payload)->assertRedirect()->assertSessionHasNoErrors();
        $employee = Employee::query()->where('employee_code', 'EMP-OT')->firstOrFail();
        $this->assertTrue($employee->override_overtime);
        $this->assertEquals(30000, $employee->overtime_settings['overtime_fixed_rate_per_hour']);
        $this->get(route('hris.employees.index'))->assertOk()->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
            ->where('employees.data.0.override_overtime', true)
            ->where('employees.data.0.overtime_settings.overtime_fixed_rate_per_hour', 30000)
            ->has('defaultOvertimeSettings.overtime_hour_divisor'));
        $baseUpdate = $payload;
        unset($baseUpdate['override_overtime'], $baseUpdate['overtime_settings']);
        $this->put(route('hris.employees.update', $employee), $baseUpdate)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertTrue($employee->fresh()->override_overtime);
        $this->assertEquals(30000, $employee->fresh()->overtime_settings['overtime_fixed_rate_per_hour']);

        $this->put(route('hris.employees.update', $employee), array_replace($payload, [
            'overtime_settings' => ['overtime_hour_divisor' => 0],
        ]))->assertSessionHasErrors('overtime_settings.overtime_hour_divisor');
        $this->put(route('hris.employees.update', $employee), array_replace($payload, [
            'overtime_settings' => ['overtime_rate_type' => 'fixed', 'overtime_fixed_rate_per_hour' => null],
        ]))->assertSessionHasErrors('overtime_settings.overtime_fixed_rate_per_hour');
        $this->put(route('hris.employees.update', $employee), array_replace($payload, [
            'overtime_settings' => ['overtime_calculation_mode' => 'minute_tiered', 'overtime_minute_tiers' => [
                ['from_minute' => 60, 'to_minute' => 30, 'nominal' => 10000],
            ]],
        ]))->assertSessionHasErrors('overtime_settings.overtime_minute_tiers.0.to_minute');
        $this->put(route('hris.employees.update', $employee), array_replace($payload, ['override_overtime' => false, 'overtime_settings' => ['overtime_hour_divisor' => 0]]))
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertFalse($employee->fresh()->override_overtime);
        $this->assertNull($employee->fresh()->overtime_settings);
    }
}
