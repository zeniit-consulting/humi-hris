<?php

namespace Tests\Feature\Admin;

use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\SubCompany;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SubscriberManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_superadmin_can_view_subscriber_management_page(): void
    {
        $superAdmin = User::factory()->create([
            'role' => 'superadmin',
            'parent_user_id' => null,
        ]);

        $subscriber = User::factory()->create([
            'role' => 'admin',
            'parent_user_id' => null,
            'company_name' => 'PT Subscriber Test',
        ]);

        Subscription::query()->create([
            'user_id' => $subscriber->id,
            'plan_slug' => 'core',
            'status' => 'active',
            'employee_count' => 12,
            'current_period_start' => now()->toDateString(),
            'current_period_end' => now()->addMonth()->toDateString(),
            'trial_ends_at' => null,
        ]);

        $response = $this
            ->actingAs($superAdmin)
            ->get(route('admin.subscribers.index'));

        $response->assertOk();
        $response->assertSee('PT Subscriber Test');
    }

    public function test_regular_admin_cannot_view_subscriber_management_page(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'parent_user_id' => null,
        ]);

        $response = $this
            ->actingAs($admin)
            ->get(route('admin.subscribers.index'));

        $response->assertForbidden();
    }

    public function test_superadmin_can_update_subscriber_subscription(): void
    {
        $superAdmin = User::factory()->create([
            'role' => 'superadmin',
            'parent_user_id' => null,
        ]);

        $subscriber = User::factory()->create([
            'role' => 'admin',
            'parent_user_id' => null,
        ]);

        $response = $this
            ->actingAs($superAdmin)
            ->put(route('admin.subscribers.subscription.update', $subscriber), [
                'plan_slug' => 'plus',
                'status' => 'active',
                'employee_count' => 25,
                'current_period_start' => now()->toDateString(),
                'current_period_end' => now()->addMonth()->toDateString(),
                'trial_ends_at' => null,
            ]);

        $response->assertRedirect(route('admin.subscribers.index'));

        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $subscriber->id,
            'plan_slug' => 'plus',
            'status' => 'active',
            'employee_count' => 25,
        ]);

        $this->assertDatabaseHas('platform_audit_logs', [
            'actor_user_id' => $superAdmin->id,
            'target_user_id' => $subscriber->id,
            'action' => 'subscription.updated',
        ]);
    }

    public function test_superadmin_can_approve_pending_invoice(): void
    {
        $superAdmin = User::factory()->create([
            'role' => 'superadmin',
            'parent_user_id' => null,
        ]);

        $subscriber = User::factory()->create([
            'role' => 'admin',
            'parent_user_id' => null,
        ]);

        $invoice = SubscriptionInvoice::query()->create([
            'user_id' => $subscriber->id,
            'subscription_id' => null,
            'invoice_number' => 'INV-APPROVE-1',
            'amount' => 72500,
            'employee_count' => 25,
            'plan_slug' => 'plus',
            'status' => 'pending',
            'due_date' => now()->addDays(3)->toDateString(),
            'paid_at' => null,
            'payment_proof' => null,
            'notes' => null,
        ]);

        $response = $this
            ->actingAs($superAdmin)
            ->post(route('admin.subscribers.invoices.approve', $invoice));

        $response->assertRedirect(route('admin.subscribers.index'));

        $invoice->refresh();

        $this->assertSame('paid', $invoice->status);
        $this->assertNotNull($invoice->subscription_id);

        $this->assertDatabaseHas('platform_audit_logs', [
            'actor_user_id' => $superAdmin->id,
            'target_user_id' => $subscriber->id,
            'action' => 'invoice.approved',
        ]);
    }

    public function test_superadmin_can_view_all_invoices_page(): void
    {
        $superAdmin = User::factory()->create([
            'role' => 'superadmin',
            'parent_user_id' => null,
        ]);

        $subscriber = User::factory()->create([
            'role' => 'admin',
            'parent_user_id' => null,
            'company_name' => 'PT Invoice Test',
        ]);

        SubscriptionInvoice::query()->create([
            'user_id' => $subscriber->id,
            'subscription_id' => null,
            'invoice_number' => 'INV-ALL-1',
            'amount' => 29000,
            'employee_count' => 10,
            'plan_slug' => 'core',
            'status' => 'pending',
            'due_date' => now()->addDays(3)->toDateString(),
            'paid_at' => null,
            'payment_proof' => null,
            'notes' => null,
        ]);

        $response = $this
            ->actingAs($superAdmin)
            ->get(route('admin.invoices.index'));

        $response->assertOk();
        $response->assertSee('INV-ALL-1');
        $response->assertSee('PT Invoice Test');
    }

    public function test_superadmin_can_suspend_and_reactivate_subscriber(): void
    {
        $superAdmin = User::factory()->create([
            'role' => 'superadmin',
            'parent_user_id' => null,
        ]);

        $subscriber = User::factory()->create([
            'role' => 'admin',
            'parent_user_id' => null,
        ]);

        $suspendResponse = $this
            ->actingAs($superAdmin)
            ->post(route('admin.subscribers.suspend', $subscriber), [
                'reason' => 'Pembayaran melewati tenggat.',
            ]);

        $suspendResponse->assertRedirect();

        $subscriber->refresh();

        $this->assertNotNull($subscriber->suspended_at);
        $this->assertSame('Pembayaran melewati tenggat.', $subscriber->suspension_reason);
        $this->assertDatabaseHas('platform_audit_logs', [
            'actor_user_id' => $superAdmin->id,
            'target_user_id' => $subscriber->id,
            'action' => 'subscriber.suspended',
        ]);

        $this
            ->actingAs($subscriber)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $reactivateResponse = $this
            ->actingAs($superAdmin)
            ->post(route('admin.subscribers.reactivate', $subscriber));

        $reactivateResponse->assertRedirect();

        $subscriber->refresh();

        $this->assertNull($subscriber->suspended_at);
        $this->assertNull($subscriber->suspension_reason);
        $this->assertDatabaseHas('platform_audit_logs', [
            'actor_user_id' => $superAdmin->id,
            'target_user_id' => $subscriber->id,
            'action' => 'subscriber.reactivated',
        ]);
    }

    public function test_superadmin_can_view_audit_log_page(): void
    {
        $superAdmin = User::factory()->create([
            'role' => 'superadmin',
            'parent_user_id' => null,
        ]);

        $subscriber = User::factory()->create([
            'role' => 'admin',
            'parent_user_id' => null,
        ]);

        $this
            ->actingAs($superAdmin)
            ->post(route('admin.subscribers.suspend', $subscriber), [
                'reason' => 'Audit page seed.',
            ]);

        $response = $this
            ->actingAs($superAdmin)
            ->get(route('admin.audit-logs.index'));

        $response->assertOk();
        $response->assertSee('subscriber.suspended');
    }

    public function test_superadmin_seeder_creates_and_updates_superadmin_user(): void
    {
        config()->set('auth.superadmin.email', 'custom-superadmin@humi.local');
        config()->set('auth.superadmin.name', 'Custom Super Admin');
        config()->set('auth.superadmin.password', 'SecretPassword123!');
        config()->set('auth.superadmin.phone', '628999999999');

        $this->seed(\Database\Seeders\SuperAdminSeeder::class);

        $superAdmin = User::query()->where('email', 'custom-superadmin@humi.local')->first();
        $this->assertNotNull($superAdmin);
        $this->assertSame('Custom Super Admin', $superAdmin->name);
        $this->assertSame('superadmin', $superAdmin->role);
        $this->assertSame('628999999999', $superAdmin->phone);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('SecretPassword123!', $superAdmin->password));

        // Test updating existing superadmin
        config()->set('auth.superadmin.name', 'Updated Super Admin');
        config()->set('auth.superadmin.password', 'NewSecretPassword456!');

        $this->seed(\Database\Seeders\SuperAdminSeeder::class);

        $superAdmin->refresh();
        $this->assertSame('Updated Super Admin', $superAdmin->name);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('NewSecretPassword456!', $superAdmin->password));
    }

    public function test_superadmin_subscriber_list_counts_all_inputted_and_active_employees_across_tenants(): void
    {
        $superAdmin = User::factory()->create([
            'role' => 'superadmin',
            'parent_user_id' => null,
        ]);

        SubscriptionPlan::query()->updateOrCreate(
            ['slug' => 'core'],
            [
                'name' => 'Basic',
                'price_per_employee' => 2900,
                'max_employees' => 500,
                'is_active' => true,
            ],
        );

        $subscriber = User::factory()->create([
            'role' => 'admin',
            'parent_user_id' => null,
            'company_name' => null,
            'email_verified_at' => now(),
        ]);

        CompanySetting::query()->withoutGlobalScopes()->create([
            'user_id' => $subscriber->id,
            'name' => 'PT Tenant Akurat',
        ]);

        SubCompany::query()->withoutGlobalScopes()->create([
            'user_id' => $subscriber->id,
            'name' => 'Cabang Jakarta',
            'code' => 'JKT',
        ]);

        Employee::factory()->count(3)->create([
            'user_id' => $subscriber->id,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        Employee::factory()->create([
            'user_id' => $subscriber->id,
            'is_active' => false,
            'employment_status' => 'active',
        ]);

        Employee::factory()->create([
            'user_id' => $subscriber->id,
            'is_active' => true,
            'employment_status' => 'resigned',
        ]);

        Subscription::query()->create([
            'user_id' => $subscriber->id,
            'plan_slug' => 'core',
            'status' => 'active',
            'employee_count' => 2,
            'current_period_start' => now()->toDateString(),
            'current_period_end' => now()->addDays(15)->toDateString(),
            'trial_ends_at' => null,
        ]);

        SubscriptionInvoice::query()->create([
            'user_id' => $subscriber->id,
            'invoice_number' => 'INV-PAID-01',
            'amount' => 58000,
            'employee_count' => 2,
            'plan_slug' => 'core',
            'status' => 'paid',
            'due_date' => now()->addDays(3)->toDateString(),
            'paid_at' => now(),
        ]);

        // Also create an employee owned by superAdmin to verify global BelongsToAccount isolation does not leak or zero out tenant counts.
        Employee::factory()->create([
            'user_id' => $superAdmin->id,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        $this->actingAs($superAdmin);

        $this->assertSame(3, app(SubscriptionService::class)->getEmployeeCount($subscriber));

        $this->get(route('admin.subscribers.index', ['search' => 'PT Tenant Akurat']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('subscribers.0.company_name', 'PT Tenant Akurat')
                ->where('subscribers.0.total_employees_count', 5)
                ->where('subscribers.0.active_employees_count', 3)
                ->where('subscribers.0.inactive_employees_count', 2)
                ->where('subscribers.0.sub_companies_count', 1)
                ->where('subscribers.0.paid_invoices_count', 1)
                ->where('subscribers.0.total_paid_amount', 58000)
                ->where('subscribers.0.subscription.plan_name', 'Basic')
                ->where('stats.total_employees', 5)
                ->where('stats.active_employees', 3)
            );
    }
}
