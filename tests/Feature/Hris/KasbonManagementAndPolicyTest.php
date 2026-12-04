<?php

namespace Tests\Feature\Hris;

use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\EmployeeDeduction;
use App\Models\PayrollRun;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class KasbonManagementAndPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_configure_kasbon_salary_limit_and_max_installments(): void
    {
        $this->withoutVite();

        $owner = User::factory()->create(['email_verified_at' => now()]);
        Employee::factory()->create([
            'user_id' => $owner->id,
            'base_salary' => 6_000_000,
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->patch(route('hris.kasbons.settings.update'), [
                'kasbon_max_salary_percentage' => 30,
                'kasbon_max_installments' => 4,
                'period' => '2026-06',
            ])
            ->assertRedirect(route('hris.kasbons.index', ['period' => '2026-06']))
            ->assertSessionHasNoErrors();

        $setting = CompanySetting::query()->where('user_id', $owner->id)->firstOrFail();
        $this->assertEquals(30.0, (float) $setting->kasbon_max_salary_percentage);
        $this->assertSame(4, (int) $setting->kasbon_max_installments);

        $this->actingAs($owner)
            ->get(route('hris.kasbons.index', ['period' => '2026-06']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('hris/kasbons/index')
                ->where('kasbonSettings.max_salary_percentage', 30)
                ->where('kasbonSettings.max_installments', 4)
                ->where('employeeOptions.0.max_amount', 1800000)
            );
    }

    public function test_kasbon_validates_salary_cap_and_splits_installments_across_payrolls(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        CompanySetting::query()->create([
            'user_id' => $owner->id,
            'name' => 'PT Kasbon Sejahtera',
            'kasbon_max_salary_percentage' => 30,
            'kasbon_max_installments' => 4,
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $owner->id,
            'hire_date' => '2026-01-01',
            'base_salary' => 5_000_000, // 30% max = 1,500,000
            'pph21_method' => 'none',
            'pph21_enabled' => false,
            'bpjs_kesehatan_enabled' => false,
            'bpjs_ketenagakerjaan_enabled' => false,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        // Over salary cap (2,000,000 > 1,500,000)
        $this->actingAs($owner)
            ->post(route('hris.kasbons.store'), [
                'employee_id' => $employee->id,
                'amount' => 2_000_000,
                'installments' => 2,
                'deduction_date' => '2026-06-10',
                'notes' => 'Melebihi batas',
            ])
            ->assertSessionHasErrors('amount');

        // Over max installments (5 > 4)
        $this->actingAs($owner)
            ->post(route('hris.kasbons.store'), [
                'employee_id' => $employee->id,
                'amount' => 1_000_000,
                'installments' => 5,
                'deduction_date' => '2026-06-10',
                'notes' => 'Terlalu panjang',
            ])
            ->assertSessionHasErrors('installments');

        // Valid kasbon: 1,000,000 split into 3 monthly installments starting 2026-06-10
        $this->actingAs($owner)
            ->post(route('hris.kasbons.store'), [
                'employee_id' => $employee->id,
                'amount' => 1_000_000,
                'installments' => 3,
                'deduction_date' => '2026-06-10',
                'notes' => 'Pinjaman Darurat',
                'period' => '2026-06',
            ])
            ->assertRedirect(route('hris.kasbons.index', ['period' => '2026-06']))
            ->assertSessionHasNoErrors();

        $rows = EmployeeDeduction::query()
            ->where('employee_id', $employee->id)
            ->where('type', 'kasbon')
            ->orderBy('deduction_date')
            ->get();

        $this->assertCount(3, $rows);
        $this->assertSame('2026-06-10', $rows[0]->deduction_date->toDateString());
        $this->assertSame('2026-07-10', $rows[1]->deduction_date->toDateString());
        $this->assertSame('2026-08-10', $rows[2]->deduction_date->toDateString());
        $this->assertEquals(333_333.33, (float) $rows[0]->amount);
        $this->assertEquals(333_333.33, (float) $rows[1]->amount);
        $this->assertEquals(333_333.34, (float) $rows[2]->amount);
        $this->assertEquals(1_000_000.0, round((float) $rows->sum('amount'), 2));
        $this->assertSame(3, $rows[0]->installment_count);
        $this->assertSame(1, $rows[0]->installment_number);

        // June 2026 payroll deducts only June's installment (333,333.33)
        $this->actingAs($owner)
            ->post(route('hris.payrolls.generate'), ['period' => '2026-06'])
            ->assertRedirect();

        $run = PayrollRun::query()->where('user_id', $owner->id)->where('period', '2026-06')->latest('id')->firstOrFail();
        $item = $run->items()->where('employee_id', $employee->id)->firstOrFail();
        $this->assertEquals(333_333.33, (float) $item->kasbon_deduction);
    }
}
