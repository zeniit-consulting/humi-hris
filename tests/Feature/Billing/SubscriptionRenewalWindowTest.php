<?php

namespace Tests\Feature\Billing;

use App\Models\Employee;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SubscriptionRenewalWindowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-27 10:00:00'));
        SubscriptionPlan::query()->create([
            'slug' => 'core', 'name' => 'Basic', 'price_per_employee' => 2900,
            'is_active' => true,
        ]);
        config()->set('services.pakasir.project', 'test');
        config()->set('services.pakasir.api_key', 'test');
        Http::fake(['app.pakasir.com/api/transactioncreate/qris' => fn () => Http::response([
            'payment' => [
                'payment_number' => 'QRIS-TEST', 'amount' => 2900,
                'total_payment' => 2900, 'payment_method' => 'qris',
                'expired_at' => now()->addDay()->toIso8601String(),
            ],
        ])]);
    }

    private function subscriber(string $expiry): User
    {
        $user = User::factory()->create(['role' => 'admin', 'phone_verified_at' => now()]);
        Employee::factory()->create(['user_id' => $user->id, 'employment_status' => 'active', 'is_active' => true]);
        Subscription::query()->create([
            'user_id' => $user->id, 'plan_slug' => 'core', 'status' => 'active',
            'employee_count' => 1, 'current_period_start' => '2026-11-04',
            'current_period_end' => $expiry,
        ]);

        return $user;
    }

    public static function invoiceWindow(): array
    {
        return [[8, 0], [7, 1], [6, 1], [1, 1], [0, 1], [-1, 0]];
    }

    #[DataProvider('invoiceWindow')]
    public function test_invoices_are_generated_throughout_the_inclusive_window(int $days, int $count): void
    {
        $expiry = today()->addDays($days)->toDateString();
        $this->subscriber($expiry);
        $service = app(SubscriptionService::class);
        $this->assertSame($count, $service->generateProformaInvoicesForExpiringSubscriptions()['generated']);
        $this->assertSame(0, $service->generateProformaInvoicesForExpiringSubscriptions()['generated']);
        $this->assertDatabaseCount('subscription_invoices', $count);
        if ($count) {
            $invoice = SubscriptionInvoice::query()->firstOrFail();
            $this->assertSame($expiry, $invoice->due_date->toDateString());
            $this->assertSame('QRIS-TEST', $invoice->payment_number);
        }
    }

    public function test_billing_generates_and_exposes_a_payable_invoice_for_only_its_owner(): void
    {
        $owner = $this->subscriber('2026-12-01');
        $other = $this->subscriber('2026-12-01');
        $this->actingAs($owner)->get(route('billing.index'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('billing/index')
                ->has('invoices', 1)->where('invoices.0.payment_number', 'QRIS-TEST'));
        $invoice = SubscriptionInvoice::query()->where('user_id', $owner->id)->firstOrFail();
        $this->assertDatabaseMissing('subscription_invoices', ['user_id' => $other->id]);
        $this->actingAs($owner)->get(route('billing.invoices.payment', $invoice))->assertOk();
    }

    public function test_expired_qr_can_be_replaced_when_billing_is_opened_on_expiry_day(): void
    {
        $owner = $this->subscriber('2026-12-04');
        $service = app(SubscriptionService::class);
        $service->generateProformaInvoicesForExpiringSubscriptions();
        $oldInvoice = SubscriptionInvoice::query()->firstOrFail();
        $this->travelTo(Carbon::parse('2026-12-04 15:00:00'));
        $this->actingAs($owner)->get(route('billing.index'))->assertOk();
        $newInvoice = SubscriptionInvoice::query()->latest('id')->firstOrFail();
        $this->assertNotSame($oldInvoice->id, $newInvoice->id);
        $this->assertSame('2026-12-04', $newInvoice->due_date->toDateString());
        $this->assertTrue($newInvoice->payment_expires_at->isFuture());
        $this->actingAs($owner)->get(route('billing.invoices.payment', $newInvoice))->assertOk();
    }

    public function test_failed_payment_creation_is_retried_on_the_same_invoice(): void
    {
        $owner = $this->subscriber('2026-12-01');
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(['app.pakasir.com/api/transactioncreate/qris' => Http::response([], 500)]);
        app(SubscriptionService::class)->generateProformaInvoicesForExpiringSubscriptions();
        $invoice = SubscriptionInvoice::query()->firstOrFail();
        $this->assertNull($invoice->payment_number);
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(['app.pakasir.com/api/transactioncreate/qris' => Http::response([
            'payment' => ['payment_number' => 'RECOVERED-QR', 'amount' => 2900,
                'expired_at' => now()->addDay()->toIso8601String()],
        ])]);
        $this->actingAs($owner)->get(route('billing.index'))->assertOk();
        $this->assertDatabaseCount('subscription_invoices', 1);
        $this->assertSame('RECOVERED-QR', $invoice->fresh()->payment_number);
    }

    public function test_historical_subscriptions_do_not_generate_renewal_invoices(): void
    {
        $owner = $this->subscriber('2026-12-01');
        Subscription::query()->create([
            'user_id' => $owner->id, 'plan_slug' => 'core', 'status' => 'active',
            'employee_count' => 1, 'current_period_start' => '2026-11-20',
            'current_period_end' => '2026-12-20',
        ]);
        $stats = app(SubscriptionService::class)->generateProformaInvoicesForExpiringSubscriptions();
        $this->assertSame(0, $stats['generated']);
        $this->assertDatabaseCount('subscription_invoices', 0);
    }

    public function test_overlapping_generation_skips_an_owner_already_being_processed(): void
    {
        $owner = $this->subscriber('2026-12-01');
        $lock = Cache::lock('subscription:renewal:'.$owner->id, 60);
        $this->assertTrue($lock->get());
        try {
            $stats = app(SubscriptionService::class)->generateProformaInvoicesForExpiringSubscriptions();
            $this->assertSame(0, $stats['generated']);
            $this->assertDatabaseCount('subscription_invoices', 0);
            Http::assertNothingSent();
        } finally {
            $lock->release();
        }
        $this->assertSame(1, app(SubscriptionService::class)->generateProformaInvoicesForExpiringSubscriptions()['generated']);
    }

    public function test_subscription_reads_choose_the_newest_row_when_timestamps_match(): void
    {
        $owner = $this->subscriber('2026-12-01');
        $latest = Subscription::query()->where('user_id', $owner->id)->latest('id')->firstOrFail();
        $service = app(SubscriptionService::class);
        $this->assertSame($latest->id, $service->getLatestSubscription($owner)->id);
        $this->assertSame($latest->id, $service->getActiveSubscription($owner)->id);
    }

    public static function paymentDates(): array
    {
        return [
            'early' => ['2026-11-27 10:00:00', '2026-11-27', '2026-11-04', '2027-01-04'],
            'expiry day' => ['2026-12-04 23:59:59', '2026-12-04', '2026-11-04', '2027-01-04'],
            'late' => ['2026-12-05 10:00:00', '2026-12-05', '2026-12-05', '2027-01-05'],
            'delayed confirmation' => ['2026-12-04 23:59:59', '2026-12-06', '2026-11-04', '2027-01-04'],
            'late delayed confirmation' => ['2026-12-05 10:00:00', '2026-12-07', '2026-12-05', '2027-01-05'],
        ];
    }

    #[DataProvider('paymentDates')]
    public function test_payment_time_determines_renewal_without_losing_remaining_days(string $paidAt, string $confirmedOn, string $start, string $end): void
    {
        $owner = $this->subscriber('2026-12-04');
        $service = app(SubscriptionService::class);
        $invoice = $service->createInvoice($owner, 'core', 1);
        $this->travelTo(Carbon::parse($confirmedOn));
        $service->checkAndExpireSubscriptions();
        $subscription = $service->activateSubscription($invoice, Carbon::parse($paidAt));
        $this->assertSame($start, $subscription->current_period_start->toDateString());
        $this->assertSame($end, $subscription->current_period_end->toDateString());
        $this->assertSame($paidAt, $invoice->fresh()->paid_at->format('Y-m-d H:i:s'));
        $service->activateSubscription($invoice->fresh(), now());
        $this->assertSame($end, $subscription->fresh()->current_period_end->toDateString());
        $this->assertSame($paidAt, $invoice->fresh()->paid_at->format('Y-m-d H:i:s'));
    }

    public function test_month_end_renewal_does_not_skip_february(): void
    {
        $owner = $this->subscriber('2027-01-31');
        $service = app(SubscriptionService::class);
        $invoice = $service->createInvoice($owner, 'core', 1);
        $subscription = $service->activateSubscription($invoice, Carbon::parse('2027-01-25'));
        $this->assertSame('2027-02-28', $subscription->current_period_end->toDateString());
    }
}
