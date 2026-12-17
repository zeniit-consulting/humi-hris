<?php

namespace Tests\Feature\Billing;

use App\Models\SubscriptionInvoice;
use App\Models\User;
use App\Services\SubscriptionInvoicePdfService;
use Barryvdh\DomPDF\Facade\Pdf;
use Tests\TestCase;

class BillingDocumentDesignTest extends TestCase
{
    public function test_invoice_and_receipt_show_correct_payment_details_and_render_with_humi_logo(): void
    {
        foreach (['pending', 'paid', 'expired'] as $status) {
            $invoice = new SubscriptionInvoice([
                'invoice_number' => 'INV-DESIGN-TEST', 'status' => $status, 'employee_count' => 25,
                'payment_method' => 'qris', 'payment_number' => 'REF-TEST',
                'due_date' => '2026-12-24', 'paid_at' => $status === 'paid' ? '2026-12-17' : null,
            ]);
            $user = new User(['company_name' => str_repeat('Perusahaan contoh ', 6), 'name' => 'Kontak contoh', 'email' => 'contoh@example.test']);
            $data = ['invoice' => $invoice, 'user' => $user, 'companySetting' => null,
                'documentTitle' => 'Test', 'planName' => 'Plus Plan', 'unitPrice' => 12000,
                'subtotal' => 300000, 'paymentFee' => 0, 'total' => 300000,
                'brandLogoPath' => public_path('humi-wordmark.png')];
            $html = view('billing.invoice_pdf', $data)->render();
            $this->assertStringContainsString('humi-wordmark.png', $html);
            $this->assertStringContainsString($status === 'paid' ? '<h1>Receipt</h1>' : '<h1>Invoice</h1>', $html);
            $this->assertStringNotContainsString('Biaya transaksi', $html);
            if ($status === 'paid') {
                $this->assertStringContainsString('Sisa tagihan Rp 0', $html);
                $this->assertStringContainsString('REF-TEST', $html);
                $this->assertStringNotContainsString('Jatuh tempo', $html);
            } else {
                $this->assertStringNotContainsString('Sisa tagihan Rp 0', $html);
                $this->assertStringNotContainsString('REF-TEST', $html);
            }
            $pdf = Pdf::loadView('billing.invoice_pdf', $data)->setPaper('a4');
            $this->assertStringStartsWith('%PDF-', $pdf->output());
            $this->assertSame(1, $pdf->getDomPDF()->getCanvas()->get_page_count());
            $this->assertStringStartsWith($status === 'paid' ? 'Receipt_' : 'Invoice_', app(SubscriptionInvoicePdfService::class)->documentTitle($invoice));
        }
    }
}
