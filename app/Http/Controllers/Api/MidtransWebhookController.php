<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionInvoice;
use App\Services\MidtransPaymentGateway;
use App\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class MidtransWebhookController extends Controller
{
    public function __construct(
        private readonly MidtransPaymentGateway $midtrans,
        private readonly SubscriptionService $subscriptions,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order_id' => ['required', 'string'],
            'status_code' => ['required', 'string'],
            'gross_amount' => ['required'],
            'signature_key' => ['required', 'string'],
            'transaction_status' => ['required', 'string'],
            'fraud_status' => ['nullable', 'string'],
            'payment_type' => ['nullable', 'string'],
            'settlement_time' => ['nullable', 'string'],
            'transaction_time' => ['nullable', 'string'],
        ]);

        if (! $this->midtrans->verifySignature($request->all())) {
            Log::warning('midtrans.webhook.invalid_signature', [
                'order_id' => $validated['order_id'],
            ]);

            return response()->json(['message' => 'Signature Midtrans tidak valid.'], 403);
        }

        $invoice = SubscriptionInvoice::query()
            ->where('invoice_number', $validated['order_id'])
            ->first();

        if (! $invoice) {
            return response()->json(['message' => 'Invoice tidak ditemukan.'], 404);
        }

        if ($invoice->payment_gateway !== 'midtrans') {
            return response()->json(['message' => 'Invoice bukan transaksi Midtrans.'], 422);
        }

        if ((int) round((float) $validated['gross_amount']) !== (int) $invoice->amount) {
            Log::warning('midtrans.webhook.amount_mismatch', [
                'invoice_id' => $invoice->id,
                'expected' => (int) $invoice->amount,
                'received' => $validated['gross_amount'],
            ]);

            return response()->json(['message' => 'Nominal pembayaran tidak sesuai invoice.'], 422);
        }

        $invoice->update([
            'payment_payload' => array_merge($invoice->payment_payload ?? [], [
                'webhook_payload' => $request->all(),
                'transaction_status' => $validated['transaction_status'],
                'payment_type' => $validated['payment_type'] ?? null,
            ]),
        ]);

        if ($invoice->status === 'paid') {
            return response()->json(['message' => 'Invoice sudah lunas.']);
        }

        $status = strtolower($validated['transaction_status']);

        if ($this->midtrans->isPaidStatus($validated)) {
            $paidAtRaw = $validated['settlement_time'] ?? $validated['transaction_time'] ?? null;
            $paidAt = filled($paidAtRaw) ? Carbon::parse((string) $paidAtRaw) : now();

            $this->subscriptions->activateSubscription($invoice->refresh(), $paidAt);

            return response()->json(['message' => 'Pembayaran Midtrans terverifikasi.']);
        }

        if (in_array($status, ['expire'], true)) {
            $invoice->update(['status' => 'expired']);
        } elseif (in_array($status, ['cancel', 'deny'], true)) {
            $invoice->update(['status' => 'cancelled']);
        }

        return response()->json(['message' => 'Notifikasi Midtrans diterima.']);
    }
}
