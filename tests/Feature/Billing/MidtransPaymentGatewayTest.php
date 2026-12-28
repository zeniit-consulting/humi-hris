<?php

namespace Tests\Feature\Billing;

use App\Models\Employee;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MidtransPaymentGatewayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.midtrans.is_production', false);
        config()->set('services.midtrans.server_key', 'SB-Mid-server-test-key');
        config()->set('services.midtrans.client_key', 'SB-Mid-client-test-key');

        SubscriptionPlan::query()->firstOrCreate(
            ['slug' => 'core'],
            [
                'name' => 'Basic',
                'price_per_employee' => 2900,
                'max_employees' => 100,
                'max_months' => null,
                'locked_features' => [],
                'is_active' => true,
            ],
        );
    }

    public function test_invoice_creation_uses_midtrans_snap_and_stores_token(): void
    {
        Http::fake([
            'app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-123',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-123',
            ], 201),
        ]);

        $owner = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        Subscription::query()->create([
            'user_id' => $owner->id,
            'plan_slug' => 'free',
            'status' => 'trial',
            'employee_count' => 2,
            'current_period_start' => now()->toDateString(),
            'current_period_end' => now()->addDays(14)->toDateString(),
            'trial_ends_at' => now()->addDays(14),
        ]);

        Employee::factory()->count(2)->create([
            'user_id' => $owner->id,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        $response = $this->actingAs($owner)->post('/billing/invoices', [
            'plan_slug' => 'core',
            'payment_method' => 'midtrans_snap',
        ]);

        $invoice = SubscriptionInvoice::query()->where('user_id', $owner->id)->latest('id')->firstOrFail();

        $response->assertRedirect(route('billing.invoices.payment', ['invoice' => $invoice->id], false));
        $this->assertSame('midtrans', $invoice->payment_gateway);
        $this->assertSame('midtrans_snap', $invoice->payment_method);
        $this->assertSame('snap-token-123', $invoice->payment_number);
        $this->assertSame('snap-token-123', $invoice->payment_payload['snap_token']);
    }

    public function test_midtrans_webhook_activates_subscription_with_valid_signature(): void
    {
        $owner = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        Subscription::query()->create([
            'user_id' => $owner->id,
            'plan_slug' => 'free',
            'status' => 'trial',
            'employee_count' => 2,
            'current_period_start' => now()->toDateString(),
            'current_period_end' => now()->addDays(14)->toDateString(),
            'trial_ends_at' => now()->addDays(14),
        ]);

        $invoice = SubscriptionInvoice::query()->create([
            'user_id' => $owner->id,
            'invoice_number' => 'INV-MID-001',
            'amount' => 5800,
            'employee_count' => 2,
            'plan_slug' => 'core',
            'status' => 'pending',
            'payment_gateway' => 'midtrans',
            'payment_method' => 'midtrans_snap',
            'payment_number' => 'snap-token-abc',
            'total_payment' => 5800,
            'due_date' => now()->addDays(3)->toDateString(),
        ]);

        $signature = hash('sha512', 'INV-MID-001'.'200'.'5800.00'.'SB-Mid-server-test-key');

        $this->postJson(route('webhooks.midtrans'), [
            'order_id' => 'INV-MID-001',
            'status_code' => '200',
            'gross_amount' => '5800.00',
            'signature_key' => $signature,
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
            'settlement_time' => now()->toDateTimeString(),
        ])->assertOk();

        $this->assertSame('paid', $invoice->refresh()->status);
    }

    public function test_midtrans_webhook_rejects_invalid_signature_and_mismatched_amount(): void
    {
        $owner = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        SubscriptionInvoice::query()->create([
            'user_id' => $owner->id,
            'invoice_number' => 'INV-MID-002',
            'amount' => 10000,
            'employee_count' => 2,
            'plan_slug' => 'core',
            'status' => 'pending',
            'payment_gateway' => 'midtrans',
            'payment_method' => 'midtrans_snap',
            'due_date' => now()->addDays(3)->toDateString(),
        ]);

        $this->postJson(route('webhooks.midtrans'), [
            'order_id' => 'INV-MID-002',
            'status_code' => '200',
            'gross_amount' => '10000.00',
            'signature_key' => 'invalid-signature',
            'transaction_status' => 'settlement',
        ])->assertForbidden();

        $validSigWrongAmount = hash('sha512', 'INV-MID-002'.'200'.'9000.00'.'SB-Mid-server-test-key');

        $this->postJson(route('webhooks.midtrans'), [
            'order_id' => 'INV-MID-002',
            'status_code' => '200',
            'gross_amount' => '9000.00',
            'signature_key' => $validSigWrongAmount,
            'transaction_status' => 'settlement',
        ])->assertUnprocessable();
    }

    public function test_manual_check_marks_settled_midtrans_invoice_paid(): void
    {
        Http::fake([
            'api.sandbox.midtrans.com/v2/INV-MID-003/status' => Http::response([
                'order_id' => 'INV-MID-003',
                'status_code' => '200',
                'gross_amount' => '5800.00',
                'transaction_status' => 'settlement',
                'payment_type' => 'qris',
                'settlement_time' => now()->toDateTimeString(),
            ], 200),
        ]);

        $owner = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        Subscription::query()->create([
            'user_id' => $owner->id,
            'plan_slug' => 'free',
            'status' => 'trial',
            'employee_count' => 2,
            'current_period_start' => now()->toDateString(),
            'current_period_end' => now()->addDays(14)->toDateString(),
            'trial_ends_at' => now()->addDays(14),
        ]);

        $invoice = SubscriptionInvoice::query()->create([
            'user_id' => $owner->id,
            'invoice_number' => 'INV-MID-003',
            'amount' => 5800,
            'employee_count' => 2,
            'plan_slug' => 'core',
            'status' => 'pending',
            'payment_gateway' => 'midtrans',
            'payment_method' => 'midtrans_snap',
            'total_payment' => 5800,
            'due_date' => now()->addDays(3)->toDateString(),
        ]);

        $this->actingAs($owner)
            ->post(route('billing.invoices.payment.check', ['invoice' => $invoice->id]))
            ->assertRedirect(route('dashboard', [], false));

        $this->assertSame('paid', $invoice->refresh()->status);
    }
}
