<?php

namespace Tests\Feature\Hris;

use App\Models\Employee;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollPayslipDownloadTest extends TestCase
{
    use RefreshDatabase;

    private function payroll(User $owner): array
    {
        $employee = Employee::factory()->create(['user_id' => $owner->id]);
        $run = PayrollRun::factory()->released()->create(['user_id' => $owner->id]);
        $item = PayrollItem::query()->create([
            'user_id' => $owner->id, 'payroll_run_id' => $run->id, 'employee_id' => $employee->id,
            'base_salary' => 6000000, 'allowances_total' => 500000, 'deductions_total' => 0,
            'net_salary' => 6500000,
        ]);

        return [$run, $item];
    }

    private function url(PayrollRun $run, PayrollItem $item): string
    {
        return "/hris/payrolls/{$run->id}/items/{$item->id}/download-payslip";
    }

    public function test_admin_can_download_a_released_employee_payslip_as_pdf(): void
    {
        $owner = User::factory()->create(['role' => 'admin']);
        [$run, $item] = $this->payroll($owner);
        $response = $this->actingAs($owner)->get($this->url($run, $item));
        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('attachment;', $response->headers->get('content-disposition'));
        $this->assertStringContainsString($item->employee->employee_code, $response->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_draft_payroll_cannot_be_downloaded_even_via_direct_url(): void
    {
        $owner = User::factory()->create(['role' => 'admin']);
        [$run, $item] = $this->payroll($owner);
        $run->update(['status' => 'draft', 'is_saved' => false]);
        $this->actingAs($owner)->get($this->url($run, $item))->assertStatus(422);
    }

    public function test_admin_cannot_download_another_owners_payroll(): void
    {
        $owner = User::factory()->create(['role' => 'admin']);
        [$run, $item] = $this->payroll(User::factory()->create(['role' => 'admin']));
        $this->actingAs($owner)->get($this->url($run, $item))->assertNotFound();
    }

    public function test_payroll_item_must_belong_to_the_requested_run(): void
    {
        $owner = User::factory()->create(['role' => 'admin']);
        [$run] = $this->payroll($owner);
        [, $otherItem] = $this->payroll($owner);
        $this->actingAs($owner)->get($this->url($run, $otherItem))->assertNotFound();
    }

    public function test_employee_cannot_use_the_admin_download_endpoint(): void
    {
        $owner = User::factory()->create(['role' => 'admin']);
        [$run, $item] = $this->payroll($owner);
        $employee = User::factory()->create(['role' => 'user', 'parent_user_id' => $owner->id]);
        $this->actingAs($employee)->get($this->url($run, $item))->assertRedirect();
    }
}
