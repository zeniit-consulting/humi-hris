<?php

namespace Tests\Feature\Hris;

use App\Models\CompanySavingAdjustment;
use App\Models\Employee;
use App\Models\PayrollRun;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CompanySavingAdjustmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_balance_adjustment_keeps_initial_and_payroll_and_appears_in_history(): void
    {
        $owner = User::factory()->create(['role' => 'admin']);
        $employee = Employee::factory()->create(['user_id' => $owner->id, 'company_saving_initial_balance' => 100000]);
        $run = PayrollRun::factory()->released()->create(['user_id' => $owner->id]);
        $run->items()->create(['user_id' => $owner->id, 'employee_id' => $employee->id, 'base_salary' => 0, 'allowances_total' => 0, 'net_salary' => 0, 'deductions_total' => 0, 'company_saving_deduction' => 25000, 'company_saving_benefit' => 25000]);
        $this->actingAs($owner)->post('/hris/company-savings/'.$employee->id.'/adjust', [
            'expected_balance' => 150000, 'balance' => 200000, 'reason' => 'Koreksi catatan lama',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertEquals(100000, $employee->fresh()->company_saving_initial_balance);
        $this->assertDatabaseHas('company_saving_adjustments', ['employee_id' => $employee->id, 'amount' => 50000, 'balance_before' => 150000, 'balance_after' => 200000, 'created_by' => $owner->id]);
        $this->get('/hris/company-savings')->assertInertia(fn (Assert $page) => $page->where('rows.0.current_balance', 200000)->where('rows.0.total_adjustments', 50000));
        $this->get('/hris/company-savings/history?employee_id='.$employee->id)->assertOk()->assertInertia(fn (Assert $page) => $page->component('hris/company-savings/history')->has('entries.data', 3));
        $this->post('/hris/company-savings/'.$employee->id.'/adjust', ['expected_balance' => 200000, 'balance' => 100000, 'reason' => 'Koreksi turun'])->assertSessionHasNoErrors();
        $this->assertEquals(-50000, CompanySavingAdjustment::query()->sum('amount'));
    }

    public function test_stale_balance_and_invalid_amount_do_not_create_adjustments(): void
    {
        $owner = User::factory()->create(['role' => 'admin']);
        $employee = Employee::factory()->create(['user_id' => $owner->id, 'company_saving_initial_balance' => 100000]);
        $this->actingAs($owner)->post('/hris/company-savings/'.$employee->id.'/adjust', ['expected_balance' => 0, 'balance' => 50000, 'reason' => 'Koreksi'])->assertSessionHasErrors('balance');
        $this->post('/hris/company-savings/'.$employee->id.'/adjust', ['expected_balance' => 100000, 'balance' => -1, 'reason' => ''])->assertSessionHasErrors(['balance', 'reason']);
        $this->assertDatabaseCount('company_saving_adjustments', 0);
    }

    public function test_other_account_cannot_adjust_or_filter_foreign_employee(): void
    {
        $owner = User::factory()->create(['role' => 'admin']);
        $employee = Employee::factory()->create();
        $this->actingAs($owner)->post('/hris/company-savings/'.$employee->id.'/adjust', ['expected_balance' => 0, 'balance' => 1000, 'reason' => 'Test'])->assertNotFound();
        $this->get('/hris/company-savings/history?employee_id='.$employee->id)->assertSessionHasErrors('employee_id');
        $this->assertDatabaseCount('company_saving_adjustments', 0);
    }
}
