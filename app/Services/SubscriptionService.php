<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SubscriptionService
{
    public const TRIAL_DAYS = 30;

    /**
     * Features exclusively unlocked on the Corporate plan.
     *
     * @var list<string>
     */
    public const CORPORATE_FEATURES = [
        'corporate_customization',
    ];

    public function canUseFeature(User $user, string $feature): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        $subscription = $this->getActiveSubscription($user);
        if (! $subscription) {
            return false;
        }

        return ! $subscription->isFeatureLocked($feature);
    }

    public function isCorporatePlan(User $user): bool
    {
        $subscription = $this->getActiveSubscription($user);

        return $subscription !== null && $subscription->plan_slug === 'corporate';
    }

    public function __construct(
        protected ?PakasirPaymentGateway $pakasir = null,
        protected ?SumopodPaymentGateway $sumopod = null,
    ) {
        $this->pakasir = $pakasir ?? app(PakasirPaymentGateway::class);
        $this->sumopod = $sumopod ?? app(SumopodPaymentGateway::class);
    }

    public function initializeFreeSubscription(User $user): Subscription
    {
        $today = Carbon::today();
        $trialEnd = $today->copy()->addDays(self::TRIAL_DAYS);

        return Subscription::query()->create([
            'user_id' => $user->id,
            'plan_slug' => 'free',
            'status' => 'trial',
            'employee_count' => 0,
            'current_period_start' => $today->toDateString(),
            'current_period_end' => $trialEnd->toDateString(),
            'trial_ends_at' => $trialEnd->toDateString(),
        ]);
    }

    public function getLatestSubscription(User $user): ?Subscription
    {
        return Subscription::query()
            ->where('user_id', $user->accountOwnerId())
            ->latest('id')
            ->first();
    }

    public function getActiveSubscription(User $user): ?Subscription
    {
        $ownerId = $user->accountOwnerId();

        $subscription = Subscription::query()
            ->where('user_id', $ownerId)
            ->latest('id')
            ->first();

        if ($subscription && $subscription->isActive()) {
            return $subscription;
        }

        return null;
    }

    public function createInvoice(
        User $user,
        string $planSlug,
        int $employeeCount,
        ?string $paymentMethod = null,
        ?string $paymentGateway = null,
    ): SubscriptionInvoice {
        $ownerId = $user->accountOwnerId();

        $plan = SubscriptionPlan::query()->where('slug', $planSlug)->firstOrFail();

        $amount = $plan->price_per_employee * $employeeCount;

        do {
            $invoiceNumber = SubscriptionInvoice::generateInvoiceNumber($ownerId);
        } while (SubscriptionInvoice::query()->where('invoice_number', $invoiceNumber)->exists());

        if ($paymentGateway === null && $paymentMethod !== null) {
            $paymentGateway = ($paymentMethod === 'qris' && $this->sumopod?->isConfigured())
                ? 'sumopod'
                : 'pakasir';
        }

        return SubscriptionInvoice::query()->create([
            'user_id' => $ownerId,
            'subscription_id' => null,
            'invoice_number' => $invoiceNumber,
            'amount' => $amount,
            'employee_count' => $employeeCount,
            'plan_slug' => $planSlug,
            'status' => 'pending',
            'payment_gateway' => $paymentGateway,
            'payment_method' => $paymentMethod,
            'due_date' => Carbon::today()->addDays(3)->toDateString(),
            'paid_at' => null,
            'payment_proof' => null,
            'notes' => null,
        ]);
    }

    public function isDowngrade(User $user, string $targetPlanSlug): bool
    {
        $subscription = $this->getActiveSubscription($user);

        if (! $subscription || $subscription->plan_slug === $targetPlanSlug) {
            return false;
        }

        $currentPlan = $subscription->plan();
        $targetPlan = SubscriptionPlan::query()->where('slug', $targetPlanSlug)->first();

        if (! $currentPlan || ! $targetPlan) {
            return false;
        }

        return $targetPlan->price_per_employee < $currentPlan->price_per_employee;
    }

    public function changePlanImmediately(User $user, string $planSlug, int $employeeCount): Subscription
    {
        $ownerId = $user->accountOwnerId();

        SubscriptionPlan::query()->where('slug', $planSlug)->firstOrFail();

        $subscription = $this->getActiveSubscription($user);

        if (! $subscription) {
            throw new \RuntimeException('Tidak ada langganan aktif untuk diubah.');
        }

        $subscription->update([
            'user_id' => $ownerId,
            'plan_slug' => $planSlug,
            'employee_count' => $employeeCount,
        ]);

        return $subscription->refresh();
    }

    public function activateSubscription(SubscriptionInvoice $invoice, ?CarbonInterface $paidAt = null): Subscription
    {
        return DB::transaction(function () use ($invoice, $paidAt): Subscription {
            $invoice = SubscriptionInvoice::query()->lockForUpdate()->findOrFail($invoice->id);

            if ($invoice->status === 'paid' && $invoice->subscription_id) {
                return $invoice->subscription()->firstOrFail();
            }

            $paidAt = $paidAt ?? now();
            $paymentDate = Carbon::instance($paidAt)->setTimezone(config('app.timezone'))->startOfDay();
            $subscription = Subscription::query()
                ->where('user_id', $invoice->user_id)
                ->latest('id')
                ->lockForUpdate()
                ->first();

            $isOnTimeRenewal = $subscription
                && $subscription->plan_slug === $invoice->plan_slug
                && in_array($subscription->status, ['active', 'expired'], true)
                && $subscription->current_period_end?->greaterThanOrEqualTo($paymentDate);

            $periodStart = $isOnTimeRenewal ? $subscription->current_period_start : $paymentDate;
            $periodEnd = ($isOnTimeRenewal ? $subscription->current_period_end : $paymentDate)
                ->copy()->addMonthNoOverflow();

            $subscription ??= new Subscription(['user_id' => $invoice->user_id]);
            $subscription->fill([
                'plan_slug' => $invoice->plan_slug,
                'status' => 'active',
                'employee_count' => $invoice->employee_count,
                'current_period_start' => $periodStart->toDateString(),
                'current_period_end' => $periodEnd->toDateString(),
                'trial_ends_at' => null,
            ]);
            $subscription->save();

            $invoice->update([
                'subscription_id' => $subscription->id,
                'status' => 'paid',
                'paid_at' => $paidAt,
            ]);

            return $subscription;
        });
    }

    public function checkAndExpireSubscriptions(): void
    {
        Subscription::query()
            ->whereIn('status', ['active', 'trial'])
            ->where('current_period_end', '<', Carbon::today()->toDateString())
            ->update(['status' => 'expired']);
    }

    public function getEmployeeCount(User $user): int
    {
        return Employee::query()
            ->withoutGlobalScope('account_owner')
            ->where('user_id', $user->accountOwnerId())
            ->active()
            ->count();
    }

    public function canAddEmployee(User $user): bool
    {
        $ownerId = $user->accountOwnerId();

        $owner = User::query()->findOrFail($ownerId);

        $subscription = $this->getActiveSubscription($owner);
        $planSlug = $subscription?->plan_slug ?? 'free';

        $plan = SubscriptionPlan::query()->where('slug', $planSlug)->first();

        if (! $plan || $plan->max_employees === null) {
            return true;
        }

        $currentCount = $this->getEmployeeCount($owner);

        return $currentCount < $plan->max_employees;
    }

    /**
     * Generate payable renewal invoices from H-7 through the expiry date (inclusive).
     *
     * @return array{generated: int, skipped: int, failed: int}
     */
    public function generateProformaInvoicesForExpiringSubscriptions(int $days = 7, ?User $owner = null): array
    {
        $targetDate = Carbon::today()->addDays($days)->toDateString();

        $subscriptions = Subscription::query()
            ->with('user')
            ->whereIn('id', Subscription::query()->selectRaw('MAX(id)')->groupBy('user_id'))
            ->whereIn('status', ['active', 'trial'])
            ->whereDate('current_period_end', '>=', Carbon::today()->toDateString())
            ->whereDate('current_period_end', '<=', $targetDate)
            ->when($owner, fn ($query) => $query->where('user_id', $owner->accountOwnerId()))
            ->orderBy('id')
            ->get();

        $stats = ['generated' => 0, 'skipped' => 0, 'failed' => 0];

        foreach ($subscriptions as $subscription) {
            $lock = Cache::lock('subscription:renewal:'.$subscription->user_id, max(
                (int) config('services.pakasir.timeout', 15),
                (int) config('services.sumopod.timeout', 15),
            ) + 60);

            if (! $lock->get()) {
                $stats['skipped']++;

                continue;
            }

            try {
                $subscription->refresh();
                if (! $subscription->isActive()
                    || $subscription->current_period_end->toDateString() > $targetDate
                    || Subscription::query()->where('user_id', $subscription->user_id)->where('id', '>', $subscription->id)->exists()) {
                    $stats['skipped']++;

                    continue;
                }

                $user = $subscription->user;
                if (! $user) {
                    $stats['skipped']++;

                    continue;
                }

                $ownerId = $user->accountOwnerId();
                $employeeCount = $this->getEmployeeCount($user);

                // Cannot bill if 0 employees
                if ($employeeCount < 1) {
                    $stats['skipped']++;

                    continue;
                }

                // Target plan slug: if trial/free, default to core; otherwise maintain current plan
                $targetPlanSlug = $subscription->plan_slug === 'free' ? 'core' : $subscription->plan_slug;

                // Check if there is already a valid pending invoice for this user and plan
                $existingInvoice = SubscriptionInvoice::query()
                    ->where('user_id', $ownerId)
                    ->where('plan_slug', $targetPlanSlug)
                    ->where('status', 'pending')
                    ->where(function ($query) {
                        $query->whereNull('payment_expires_at')
                            ->orWhere('payment_expires_at', '>', now());
                    })
                    ->latest('created_at')
                    ->first();

                if ($existingInvoice && (filled($existingInvoice->payment_number) || filled($existingInvoice->payment_proof))) {
                    $stats['skipped']++;

                    continue;
                }

                try {
                    $invoice = $existingInvoice ?? $this->createInvoice($user, $targetPlanSlug, $employeeCount, 'qris');

                    // Set due date to the expiration date of the subscription
                    $invoice->update([
                        'due_date' => $subscription->current_period_end?->toDateString() ?? Carbon::today()->addDays($days)->toDateString(),
                    ]);

                    // Auto-create QRIS transaction via Sumopod or Pakasir if configured
                    if ($this->sumopod && $this->sumopod->isConfigured()) {
                        try {
                            $response = $this->sumopod->createPayment($invoice);
                            $this->sumopod->applyPaymentResponse($invoice, $response);
                        } catch (\Throwable $se) {
                            Log::warning('subscription.proforma_invoice.sumopod_failed', [
                                'invoice_id' => $invoice->id,
                                'error' => $se->getMessage(),
                            ]);
                        }
                    } elseif ($this->pakasir && $this->pakasir->isConfigured()) {
                        try {
                            $response = $this->pakasir->createTransaction($invoice, 'qris');
                            $this->pakasir->applyTransactionResponse($invoice, $response);
                        } catch (\Throwable $pe) {
                            Log::warning('subscription.proforma_invoice.pakasir_failed', [
                                'invoice_id' => $invoice->id,
                                'error' => $pe->getMessage(),
                            ]);
                        }
                    }

                    $stats['generated']++;
                } catch (\Throwable $e) {
                    Log::error('subscription.proforma_invoice.failed', [
                        'subscription_id' => $subscription->id,
                        'user_id' => $ownerId,
                        'error' => $e->getMessage(),
                    ]);
                    $stats['failed']++;
                }
            } finally {
                $lock->release();
            }
        }

        return $stats;
    }
}
