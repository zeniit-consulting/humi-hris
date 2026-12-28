<?php

namespace App\Services;

use App\Models\SubscriptionInvoice;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class MidtransPaymentGateway
{
    public function isProduction(): bool
    {
        return (bool) config('services.midtrans.is_production', false);
    }

    public function isSandbox(): bool
    {
        return ! $this->isProduction();
    }

    public function serverKey(): ?string
    {
        $key = config('services.midtrans.server_key');

        return filled($key) ? (string) $key : null;
    }

    public function clientKey(): ?string
    {
        $key = config('services.midtrans.client_key');

        return filled($key) ? (string) $key : null;
    }

    public function isConfigured(): bool
    {
        return filled($this->serverKey()) && filled($this->clientKey());
    }

    public function snapApiUrl(): string
    {
        return $this->isProduction()
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    public function coreApiBaseUrl(): string
    {
        return $this->isProduction()
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
    }

    public function snapJsUrl(): string
    {
        return $this->isProduction()
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    /**
     * Create a Midtrans Snap transaction and return the raw response array.
     *
     * @return array<string, mixed>
     */
    public function createSnapTransaction(SubscriptionInvoice $invoice, ?User $payer = null): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Konfigurasi Midtrans belum lengkap. Isi MIDTRANS_SERVER_KEY dan VITE_MIDTRANS_CLIENT_KEY.');
        }

        $serverKey = (string) $this->serverKey();
        $grossAmount = (int) $invoice->amount;
        $planLabel = match ($invoice->plan_slug) {
            'core' => 'Basic',
            'plus' => 'Plus',
            'corporate' => 'Corporate',
            default => ucfirst((string) $invoice->plan_slug),
        };

        $payload = [
            'transaction_details' => [
                'order_id' => $invoice->invoice_number,
                'gross_amount' => $grossAmount,
            ],
            'item_details' => [
                [
                    'id' => 'plan-'.$invoice->plan_slug,
                    'price' => $grossAmount,
                    'quantity' => 1,
                    'name' => mb_substr("Langganan Humi {$planLabel} ({$invoice->employee_count} karyawan)", 0, 50),
                ],
            ],
            'expiry' => [
                'unit' => 'hour',
                'duration' => 24,
            ],
        ];

        if ($payer) {
            $payload['customer_details'] = array_filter([
                'first_name' => $payer->name,
                'email' => $payer->email,
                'phone' => $payer->phone ?: null,
            ]);
        }

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->asJson()
            ->timeout((int) config('services.midtrans.timeout', 15))
            ->post($this->snapApiUrl(), $payload);

        if (! $response->successful()) {
            Log::warning('midtrans.snap.create_failed', [
                'invoice_id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            $message = Arr::get($response->json(), 'error_messages.0')
                ?? Arr::get($response->json(), 'message')
                ?? 'Midtrans menolak pembuatan transaksi Snap.';

            throw new RuntimeException((string) $message);
        }

        $data = $response->json();
        if (! is_array($data) || empty($data['token'])) {
            Log::warning('midtrans.snap.invalid_response', [
                'invoice_id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
                'response' => $data,
            ]);

            throw new RuntimeException('Respons Midtrans Snap tidak valid (token tidak ditemukan).');
        }

        return $data;
    }

    /**
     * Persist Snap transaction response onto the invoice.
     *
     * @param  array<string, mixed>  $response
     */
    public function applySnapResponse(SubscriptionInvoice $invoice, array $response): void
    {
        $snapToken = (string) Arr::get($response, 'token', '');
        $redirectUrl = Arr::get($response, 'redirect_url');

        $invoice->update([
            'payment_gateway' => 'midtrans',
            'payment_method' => 'midtrans_snap',
            'payment_number' => $snapToken !== '' ? $snapToken : null,
            'payment_fee' => 0,
            'total_payment' => (int) $invoice->amount,
            'payment_expires_at' => now()->addHours(24),
            'payment_payload' => array_merge($invoice->payment_payload ?? [], [
                'snap_token' => $snapToken,
                'redirect_url' => $redirectUrl,
                '_environment' => $this->isProduction() ? 'production' : 'sandbox',
            ]),
        ]);
    }

    /**
     * Fetch transaction status from Midtrans Core API.
     *
     * @return array<string, mixed>
     */
    public function checkStatus(SubscriptionInvoice $invoice): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Konfigurasi Midtrans belum lengkap.');
        }

        $url = $this->coreApiBaseUrl().'/v2/'.urlencode($invoice->invoice_number).'/status';

        $response = Http::withBasicAuth((string) $this->serverKey(), '')
            ->acceptJson()
            ->timeout((int) config('services.midtrans.timeout', 15))
            ->get($url);

        if (! $response->successful()) {
            Log::warning('midtrans.status.check_failed', [
                'invoice_id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            $message = Arr::get($response->json(), 'status_message')
                ?? 'Status pembayaran Midtrans belum dapat dicek.';

            throw new RuntimeException((string) $message);
        }

        $data = $response->json();
        if (! is_array($data)) {
            throw new RuntimeException('Respons status Midtrans tidak valid.');
        }

        return $data;
    }

    public function paymentUrl(SubscriptionInvoice $invoice): ?string
    {
        $url = Arr::get($invoice->payment_payload ?? [], 'redirect_url');

        return filled($url) ? (string) $url : null;
    }

    public function snapToken(SubscriptionInvoice $invoice): ?string
    {
        $token = Arr::get($invoice->payment_payload ?? [], 'snap_token')
            ?? $invoice->payment_number;

        return filled($token) ? (string) $token : null;
    }

    /**
     * Verify Midtrans webhook SHA-512 signature key.
     *
     * @param  array<string, mixed>  $payload
     */
    public function verifySignature(array $payload): bool
    {
        $serverKey = (string) ($this->serverKey() ?? '');
        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');

        if ($serverKey === '' || $orderId === '' || $statusCode === '' || $grossAmount === '' || $signatureKey === '') {
            return false;
        }

        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        return hash_equals($expected, $signatureKey);
    }

    /**
     * Determine whether a Midtrans transaction payload represents a settled/paid transaction.
     *
     * @param  array<string, mixed>  $payload
     */
    public function isPaidStatus(array $payload): bool
    {
        $status = strtolower((string) ($payload['transaction_status'] ?? ''));
        $fraud = strtolower((string) ($payload['fraud_status'] ?? 'accept'));

        if ($status === 'settlement') {
            return true;
        }

        return $status === 'capture' && $fraud === 'accept';
    }
}
