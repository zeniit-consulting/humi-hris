<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $documentTitle }}</title>
    <style>
        @page { margin: 42px 44px 52px; }
        body { margin: 0; font-family: DejaVu Sans, sans-serif; color: #1b2b2e; font-size: 9pt; line-height: 1.5; }
        h1, h2, p { margin: 0; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        td { vertical-align: top; }
        .brand-logo { width: 124px; height: auto; }
        .muted { color: #52666a; }
        .small { font-size: 8pt; }
        .right { text-align: right; }
        .money { text-align: right !important; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .header { margin-bottom: 28px; }
        .header td { width: 50%; }
        .brand-description { margin-top: 10px; font-size: 8pt; }
        h1 { font-size: 25pt; font-weight: bold; line-height: 1.15; }
        .document-subtitle { margin-top: 4px; color: #52666a; }
        .status { margin-top: 12px; display: inline-block; font-size: 8pt; font-weight: bold; padding: 4px 9px; background: #edf5f5; color: #006069; }
        .status-unpaid { background: #fff4df; color: #805000; }
        .rule { border-top: 2px solid #006069; margin-bottom: 24px; }
        .parties td { width: 50%; padding-bottom: 26px; }
        .label { font-size: 8pt; color: #52666a; margin-bottom: 6px; }
        .customer-name { font-size: 12pt; font-weight: bold; margin-bottom: 6px; overflow-wrap: break-word; }
        .contact { padding-right: 24px; overflow-wrap: break-word; }
        .meta td { padding: 0 0 6px; font-size: 8pt; }
        .meta .meta-label { width: 42%; color: #52666a; }
        .meta .meta-value { width: 58%; text-align: right; overflow-wrap: break-word; }
        .items th { padding: 10px 10px; text-align: left; font-size: 8pt; font-weight: normal; color: #52666a; border-top: 1px solid #cbd8da; border-bottom: 1px solid #cbd8da; background: #f3f7f7; }
        .items td { padding: 17px 10px; border-bottom: 1px solid #cbd8da; }
        .service-name { font-weight: bold; margin-bottom: 5px; }
        .summary { margin: 20px 0 26px; }
        .summary td { padding: 5px 10px; }
        .summary .total td { border-top: 1px solid #cbd8da; padding-top: 12px; font-weight: bold; }
        .summary .total .money { font-size: 15pt; color: #006069; }
        .balance { padding: 12px 16px; background: #edf5f5; border-top: 2px solid #006069; margin-bottom: 24px; }
        .balance td { vertical-align: middle; }
        .balance .amount { font-size: 20pt; font-weight: bold; color: #006069; }
        .note-title { font-weight: bold; margin-bottom: 6px; }
        .notes { font-size: 8pt; color: #52666a; }
        .notes p { margin-bottom: 6px; }
        .footer { position: fixed; bottom: -25px; left: 0; right: 0; border-top: 1px solid #cbd8da; padding-top: 10px; font-size: 7pt; color: #52666a; }
        .keep-together { page-break-inside: avoid; }
    </style>
</head>
<body>
@php
    $paid = $invoice->status === 'paid';
    $statusLabel = match ($invoice->status) {
        'paid' => 'Lunas',
        'expired' => 'Kedaluwarsa',
        'cancelled', 'canceled' => 'Dibatalkan',
        'failed' => 'Pembayaran gagal',
        default => 'Belum dibayar',
    };
    $money = fn ($amount) => 'Rp '.number_format((float) $amount, 0, ',', '.');
@endphp
<table class="header">
    <tr>
        <td>
            <img class="brand-logo" src="{{ $brandLogoPath }}" alt="Humi">
            <p class="brand-description muted">Manajemen SDM &amp; penggajian</p>
        </td>
        <td class="right">
            <h1>{{ $paid ? 'Receipt' : 'Invoice' }}</h1>
            <p class="document-subtitle small">{{ $paid ? 'Bukti pembayaran langganan' : 'Tagihan langganan' }}</p>
            <span class="status {{ $paid ? '' : 'status-unpaid' }}">{{ $statusLabel }}</span>
        </td>
    </tr>
</table>
<div class="rule"></div>
<table class="parties">
    <tr>
        <td class="contact">
            <p class="label">{{ $paid ? 'Pembayaran dari' : 'Ditagihkan kepada' }}</p>
            <h2 class="customer-name">{{ $user?->company_name ?: ($companySetting?->name ?: ($user?->name ?: '-')) }}</h2>
            <p>{{ $user?->name ?: '-' }}</p>
            @if($user?->email)<p>{{ $user->email }}</p>@endif
            @if($user?->phone)<p>{{ $user->phone }}</p>@endif
        </td>
        <td>
            <table class="meta">
                <tr><td class="meta-label">Nomor invoice</td><td class="meta-value">{{ $invoice->invoice_number }}</td></tr>
                <tr><td class="meta-label">Tanggal terbit</td><td class="meta-value">{{ $invoice->created_at?->translatedFormat('d M Y') ?? '-' }}</td></tr>
                @if($paid)
                    <tr><td class="meta-label">Tanggal bayar</td><td class="meta-value">{{ $invoice->paid_at?->translatedFormat('d M Y') ?? '-' }}</td></tr>
                @else
                    <tr><td class="meta-label">Jatuh tempo</td><td class="meta-value">{{ $invoice->due_date?->translatedFormat('d M Y') ?? '-' }}</td></tr>
                @endif
                @if($invoice->payment_method)
                    <tr><td class="meta-label">Metode pembayaran</td><td class="meta-value">{{ strtoupper($invoice->payment_method) }}</td></tr>
                @endif
                @if($paid && $invoice->payment_number)
                    <tr><td class="meta-label">Referensi pembayaran</td><td class="meta-value">{{ $invoice->payment_number }}</td></tr>
                @endif
            </table>
        </td>
    </tr>
</table>
<table class="items">
    <thead>
        <tr>
            <th style="width: 44%;">Layanan</th>
            <th style="width: 12%;" class="money">Karyawan</th>
            <th style="width: 21%;" class="money">Tarif / karyawan</th>
            <th style="width: 23%;" class="money">Jumlah</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>
                <p class="service-name">Humi HRIS · {{ $planName }}</p>
                <p class="small muted">Langganan 1 bulan</p>
            </td>
            <td class="money">{{ number_format($invoice->employee_count, 0, ',', '.') }}</td>
            <td class="money">{{ $money($unitPrice) }}</td>
            <td class="money"><strong>{{ $money($subtotal) }}</strong></td>
        </tr>
    </tbody>
</table>
<div class="keep-together">
    <table class="summary">
        <tr><td style="width: 43%;"></td><td style="width: 30%;" class="muted">Subtotal</td><td style="width: 27%;" class="money">{{ $money($subtotal) }}</td></tr>
        @if($paymentFee > 0)
            <tr><td></td><td class="muted">Biaya transaksi</td><td class="money">{{ $money($paymentFee) }}</td></tr>
        @endif
    </table>
    <div class="balance">
        <table>
            <tr>
                <td>
                    <p>{{ $paid ? 'Pembayaran diterima' : 'Jumlah yang perlu dibayar' }}</p>
                    <p class="small muted">{{ $paid ? 'Sisa tagihan Rp 0' : 'Sesuai total pada halaman pembayaran' }}</p>
                </td>
                <td class="money amount">{{ $money($total) }}</td>
            </tr>
        </table>
    </div>
    <div class="notes">
        <p class="note-title">{{ $paid ? 'Terima kasih atas pembayaran Anda.' : 'Informasi pembayaran' }}</p>
        @if($paid)
            <p>Pembayaran untuk invoice {{ $invoice->invoice_number }} telah tercatat lunas. Simpan receipt ini sebagai bukti pembayaran langganan Humi.</p>
        @elseif(in_array($invoice->status, ['expired', 'cancelled', 'canceled', 'failed'], true))
            <p>Periksa status tagihan melalui menu Billing sebelum melakukan pembayaran. Tagihan ini berstatus {{ strtolower($statusLabel) }}.</p>
        @else
            <p>Buka menu Billing pada akun Humi Anda, lalu pilih Bayar pada tagihan ini. Gunakan metode dan instruksi pembayaran yang tersedia di halaman tersebut.</p>
            <p>Dokumen ini merupakan tagihan dan belum menjadi bukti pembayaran. Receipt tersedia setelah pembayaran dikonfirmasi.</p>
        @endif
        @if($invoice->notes)<p>{{ $invoice->notes }}</p>@endif
    </div>
</div>
<div class="footer">
    <table><tr><td>Humi HRIS · Dokumen diterbitkan secara elektronik.</td><td class="right">{{ $invoice->invoice_number }}</td></tr></table>
</div>
</body>
</html>
