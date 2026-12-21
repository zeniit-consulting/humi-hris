<?php

namespace Tests\Feature\Hris;

use App\Models\CompanySavingAdjustment;
use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\PayrollRun;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Models\User;
use App\Services\CompanySavingService;
use App\Services\EmployeeOffboardingService;
use App\Services\SubscriptionService;
use Carbon\Carbon;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CompanySavingRulesAndCorporatePlanTest extends TestCase
{
    use RefreshDatabase;

    public function test_offboarding_disburses_saving_respecting_configured_resign_amount_and_idempotency(): void
    {
        $owner = User::factory()->create(['role' => 'admin']);
        CompanySetting::query()->create([
            'user_id' => $owner->id,
            'company_saving_enabled' => true,
            'company_saving_resign_amount' => 150000,
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $owner->id,
            'company_saving_initial_balance' => 100000,
            'employment_status' => 'active',
            'is_active' => true,
        ]);

        $run = PayrollRun::factory()->released()->create(['user_id' => $owner->id]);
        $run->items()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'base_salary' => 0,
            'allowances_total' => 0,
            'net_salary' => 0,
            'deductions_total' => 0,
            'company_saving_deduction' => 100000,
            'company_saving_benefit' => 50000,
        ]);

        $offboarding = app(EmployeeOffboardingService::class);
        $offboarding->scheduleOrExecuteOffboard($employee, [
            'offboarded_at' => today()->toDateString(),
            'offboarding_reason' => 'resignation',
        ], $owner);

        $this->assertDatabaseHas('company_saving_adjustments', [
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'balance_before' => 250000,
            'balance_after' => 100000,
            'amount' => -150000,
        ]);

        // Calling disburseOnResign again must not double-disburse.
        $second = app(CompanySavingService::class)->disburseOnResign($employee->fresh(), $owner);
        $this->assertNull($second);
        $this->assertDatabaseCount('company_saving_adjustments', 1);
    }

    public function test_offboarding_disburses_full_balance_when_resign_amount_is_zero(): void
    {
        $owner = User::factory()->create(['role' => 'admin']);
        CompanySetting::query()->create([
            'user_id' => $owner->id,
            'company_saving_enabled' => true,
            'company_saving_resign_amount' => 0,
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $owner->id,
            'company_saving_initial_balance' => 120000,
            'employment_status' => 'active',
            'is_active' => true,
        ]);

        app(EmployeeOffboardingService::class)->scheduleOrExecuteOffboard($employee, [
            'offboarded_at' => today()->toDateString(),
            'offboarding_reason' => 'resignation',
        ], $owner);

        $this->assertDatabaseHas('company_saving_adjustments', [
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'balance_before' => 120000,
            'balance_after' => 0,
            'amount' => -120000,
        ]);
    }

    public function test_offboarding_skips_saving_disbursement_when_disabled(): void
    {
        $owner = User::factory()->create(['role' => 'admin']);
        CompanySetting::query()->create([
            'user_id' => $owner->id,
            'company_saving_enabled' => false,
            'company_saving_resign_amount' => 0,
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $owner->id,
            'company_saving_initial_balance' => 120000,
            'employment_status' => 'active',
            'is_active' => true,
        ]);

        app(EmployeeOffboardingService::class)->scheduleOrExecuteOffboard($employee, [
            'offboarded_at' => today()->toDateString(),
            'offboarding_reason' => 'resignation',
        ], $owner);

        $this->assertDatabaseCount('company_saving_adjustments', 0);
    }

    public function test_periodic_disbursement_respects_period_min_balance_and_idempotency(): void
    {
        $owner = User::factory()->create(['role' => 'admin']);
        $setting = CompanySetting::query()->create([
            'user_id' => $owner->id,
            'company_saving_enabled' => true,
            'company_saving_min_balance' => 50000,
            'company_saving_disbursement_period' => 'end_of_year',
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $owner->id,
            'company_saving_initial_balance' => 200000,
            'employment_status' => 'active',
            'is_active' => true,
        ]);

        $service = app(CompanySavingService::class);

        // June is not due for end_of_year.
        $juneResult = $service->disbursePeriodic($owner->id, Carbon::parse('2026-06-28'));
        $this->assertSame(0, $juneResult['disbursed_count']);
        $this->assertDatabaseCount('company_saving_adjustments', 0);

        // 6_months period IS due in June and retains min_balance (50,000).
        $setting->update(['company_saving_disbursement_period' => '6_months']);
        $this->artisan('company-savings:disburse', [
            '--owner' => $owner->id,
            '--date' => '2026-06-28',
        ])->assertSuccessful();

        $this->assertDatabaseHas('company_saving_adjustments', [
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'balance_before' => 200000,
            'balance_after' => 50000,
            'amount' => -150000,
        ]);

        // Running again for the same month is idempotent.
        $repeat = $service->disbursePeriodic($owner->id, Carbon::parse('2026-06-28'));
        $this->assertSame(0, $repeat['disbursed_count']);
        $this->assertDatabaseCount('company_saving_adjustments', 1);

        // Resign-only period never disburses periodically.
        $setting->update(['company_saving_disbursement_period' => 'resign']);
        $resignOnly = $service->disbursePeriodic($owner->id, Carbon::parse('2026-12-28'));
        $this->assertSame(0, $resignOnly['disbursed_count']);
        $this->assertDatabaseCount('company_saving_adjustments', 1);
    }

    public function test_corporate_plan_feature_gating_and_invoice_creation(): void
    {
        $this->seed(SubscriptionPlanSeeder::class);

        $subscriptionService = app(SubscriptionService::class);
        $adminCore = User::factory()->create(['role' => 'admin', 'phone_verified_at' => now()]);
        $adminPlus = User::factory()->create(['role' => 'admin', 'phone_verified_at' => now()]);
        $adminCorporate = User::factory()->create(['role' => 'admin', 'phone_verified_at' => now()]);

        Subscription::query()->create([
            'user_id' => $adminCore->id,
            'plan_slug' => 'core',
            'status' => 'active',
            'employee_count' => 5,
            'current_period_start' => today(),
            'current_period_end' => today()->addMonth(),
        ]);
        Subscription::query()->create([
            'user_id' => $adminPlus->id,
            'plan_slug' => 'plus',
            'status' => 'active',
            'employee_count' => 5,
            'current_period_start' => today(),
            'current_period_end' => today()->addMonth(),
        ]);
        Subscription::query()->create([
            'user_id' => $adminCorporate->id,
            'plan_slug' => 'corporate',
            'status' => 'active',
            'employee_count' => 5,
            'current_period_start' => today(),
            'current_period_end' => today()->addMonth(),
        ]);

        $this->assertFalse($subscriptionService->canUseFeature($adminCore, 'corporate_customization'));
        $this->assertFalse($subscriptionService->isCorporatePlan($adminCore));

        $this->assertFalse($subscriptionService->canUseFeature($adminPlus, 'corporate_customization'));
        $this->assertFalse($subscriptionService->isCorporatePlan($adminPlus));

        $this->assertTrue($subscriptionService->canUseFeature($adminCorporate, 'corporate_customization'));
        $this->assertTrue($subscriptionService->isCorporatePlan($adminCorporate));

        // Invoice creation for corporate plan uses 9,900 per active employee.
        config()->set('services.pakasir.project', 'depodomain');
        config()->set('services.pakasir.api_key', 'xxx123');
        config()->set('services.sumopod.api_key', null);

        Http::fake([
            'app.pakasir.com/api/transactioncreate/qris' => Http::response([
                'payment' => [
                    'project' => 'depodomain',
                    'order_id' => 'INV-CORP',
                    'amount' => 39600,
                    'fee' => 1000,
                    'total_payment' => 40600,
                    'payment_method' => 'qris',
                    'payment_number' => 'QRIS-CORP',
                    'expired_at' => now()->addDay()->toIso8601String(),
                ],
            ]),
        ]);

        Employee::factory()->count(4)->create([
            'user_id' => $adminPlus->id,
            'employment_status' => 'active',
        ]);

        $this->actingAs($adminPlus)
            ->post(route('billing.invoices.store'), [
                'plan_slug' => 'corporate',
                'employee_count' => 4,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $invoice = SubscriptionInvoice::query()->firstOrFail();
        $this->assertSame('corporate', $invoice->plan_slug);
        $this->assertSame(4, $invoice->employee_count);
        $this->assertSame(39600, $invoice->amount);
    }

    public function test_portal_company_savings_shows_only_authenticated_employees_data(): void
    {
        $owner = User::factory()->create(['role' => 'admin']);
        CompanySetting::query()->create([
            'user_id' => $owner->id,
            'company_saving_enabled' => true,
            'company_saving_label' => 'Dana Karyawan',
            'company_saving_min_balance' => 100000,
            'company_saving_disbursement_period' => '6_months',
            'company_saving_resign_amount' => 250000,
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $owner->id,
            'company_saving_initial_balance' => 50000,
        ]);
        $otherEmployee = Employee::factory()->create([
            'user_id' => $owner->id,
            'company_saving_initial_balance' => 999999,
        ]);

        $portalUser = User::factory()->create([
            'role' => 'user',
            'parent_user_id' => $owner->id,
            'employee_id' => $employee->id,
            'phone_verified_at' => now(),
        ]);

        $run = PayrollRun::factory()->released()->create(['user_id' => $owner->id]);
        $run->items()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'base_salary' => 0,
            'allowances_total' => 0,
            'net_salary' => 0,
            'deductions_total' => 0,
            'company_saving_deduction' => 40000,
            'company_saving_benefit' => 30000,
        ]);
        $run->items()->create([
            'user_id' => $owner->id,
            'employee_id' => $otherEmployee->id,
            'base_salary' => 0,
            'allowances_total' => 0,
            'net_salary' => 0,
            'deductions_total' => 0,
            'company_saving_deduction' => 500000,
            'company_saving_benefit' => 500000,
        ]);

        CompanySavingAdjustment::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'created_by' => $owner->id,
            'balance_before' => 120000,
            'balance_after' => 100000,
            'amount' => -20000,
            'reason' => 'Pencairan sebagian',
        ]);
        CompanySavingAdjustment::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $otherEmployee->id,
            'created_by' => $owner->id,
            'balance_before' => 1000000,
            'balance_after' => 0,
            'amount' => -1000000,
            'reason' => 'Rahasia karyawan lain',
        ]);

        $this->actingAs($portalUser)
            ->get('/portal/company-savings')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('portal/company-savings')
                ->where('label', 'Dana Karyawan')
                ->where('enabled', true)
                ->where('minBalance', 100000)
                ->where('disbursementPeriod', '6_months')
                ->where('resignAmount', 250000)
                ->where('balance.initial', 50000)
                ->where('balance.employee_deduction', 40000)
                ->where('balance.company_benefit', 30000)
                ->where('balance.adjustments', -20000)
                ->where('balance.current_balance', 100000)
                ->has('payrollHistory', 1)
                ->has('adjustments', 1)
                ->where('adjustments.0.reason', 'Pencairan sebagian')
            );
    }
}
