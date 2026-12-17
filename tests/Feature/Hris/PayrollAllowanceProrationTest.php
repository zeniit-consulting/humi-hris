<?php

namespace Tests\Feature\Hris;

use App\Models\Employee;
use App\Models\PayrollRun;
use App\Models\User;
use App\Services\PayrollAdjustmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollAllowanceProrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_edit_prorates_only_selected_allowances_and_preserves_savings(): void
    {
        $owner = User::factory()->create();
        $employee = Employee::factory()->create(['user_id' => $owner->id]);
        $run = PayrollRun::factory()->create(['user_id' => $owner->id, 'type' => 'regular', 'batch_purpose' => 'regular']);
        $item = $run->items()->create([
            'user_id' => $owner->id, 'employee_id' => $employee->id, 'base_salary' => 2200000,
            'allowances_total' => 880000, 'net_salary' => 2980000, 'deductions_total' => 100000,
            'pph21_method' => 'none', 'proration_working_days' => 22, 'proration_payable_days' => 22,
            'proration_factor' => 1, 'company_saving_deduction' => 100000, 'company_saving_benefit' => 150000,
            'allowance_breakdown' => ['Transport' => 440000, 'Jabatan' => 440000],
            'calculation_basis' => ['monthly' => true, 'base_salary' => 2200000, 'fixed_allowances' => ['Transport' => 440000, 'Jabatan' => 440000]],
        ]);
        $service = app(PayrollAdjustmentService::class);
        $service->update($item, ['proration_payable_days' => 11, 'fixed_allowances' => [
            ['name' => 'Transport', 'amount' => 440000, 'prorate' => true],
            ['name' => 'Jabatan', 'amount' => 440000, 'prorate' => false],
        ]]);
        $item->refresh();
        $this->assertEquals(['Transport' => 220000, 'Jabatan' => 440000], $item->allowance_breakdown);
        $this->assertEquals(100000, $item->company_saving_deduction);
        $this->assertEquals(150000, $item->company_saving_benefit);
        $this->assertFalse($item->calculation_basis['fixed_allowance_proration']['Jabatan']);
        $service->update($item, ['proration_payable_days' => 0]);
        $item->refresh();
        $this->assertEquals(['Transport' => 0, 'Jabatan' => 440000], $item->allowance_breakdown);
        $this->assertEquals(100000, $item->company_saving_deduction);
        $this->assertEquals(150000, $item->company_saving_benefit);
    }
}
