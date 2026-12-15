<?php

namespace Tests\Feature\Hris;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollBulkCompensationTest extends TestCase
{
    use RefreshDatabase;

    public function test_payroll_bulk_assigns_daily_allowances_to_selected_employees(): void
    {
        $owner = User::factory()->create(['role' => 'admin']);
        $employees = Employee::factory()->count(2)->create(['user_id' => $owner->id]);
        $this->actingAs($owner)->from('/hris/payrolls')->post('/hris/payrolls/bulk-compensation', [
            'employee_ids' => $employees->modelKeys(), 'component_type' => 'allowance',
            'name' => 'Tunjangan Makan', 'amount' => 26000, 'calculation_type' => 'daily',
        ])->assertRedirect('/hris/payrolls')->assertSessionHasNoErrors();
        foreach ($employees as $employee) {
            $this->assertDatabaseHas('employee_allowances', [
                'employee_id' => $employee->id, 'user_id' => $owner->id,
                'name' => 'Tunjangan Makan', 'amount' => 26000, 'calculation_type' => 'daily',
            ]);
        }
    }

    public function test_payroll_bulk_keeps_deductions_negative(): void
    {
        $owner = User::factory()->create(['role' => 'admin']);
        $employee = Employee::factory()->create(['user_id' => $owner->id]);
        $this->actingAs($owner)->post('/hris/payrolls/bulk-compensation', [
            'employee_ids' => [$employee->id], 'component_type' => 'deduction',
            'name' => 'Tabungan', 'amount' => 100000, 'calculation_type' => 'monthly',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('employee_allowances', ['employee_id' => $employee->id, 'amount' => -100000]);
    }

    public function test_cross_account_selection_is_rejected_without_partial_writes(): void
    {
        $owner = User::factory()->create(['role' => 'admin']);
        $employee = Employee::factory()->create(['user_id' => $owner->id]);
        $other = Employee::factory()->create();
        $this->actingAs($owner)->post('/hris/payrolls/bulk-compensation', [
            'employee_ids' => [$employee->id, $other->id], 'component_type' => 'allowance',
            'name' => 'Makan', 'amount' => 26000, 'calculation_type' => 'daily',
        ])->assertSessionHasErrors('employee_ids.1');
        $this->assertDatabaseCount('employee_allowances', 0);
    }

    public function test_employee_cannot_assign_bulk_compensation(): void
    {
        $employee = User::factory()->create(['role' => 'user']);
        $this->actingAs($employee)->post('/hris/payrolls/bulk-compensation', [])->assertRedirect();
        $this->assertDatabaseCount('employee_allowances', 0);
    }

    public function test_old_employee_endpoint_is_removed(): void
    {
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('hris.employees.bulk-compensation'));
        $this->assertTrue(\Illuminate\Support\Facades\Route::has('hris.payrolls.bulk-compensation'));
    }
}
