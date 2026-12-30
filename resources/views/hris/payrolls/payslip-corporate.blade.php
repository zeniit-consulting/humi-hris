<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $documentTitle ?? 'Slip Gaji Karyawan' }}</title>
    <style>
        @page { margin: 22px 26px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111827; margin: 0; line-height: 1.15; }
        table { width: 100%; border-collapse: collapse; }
        .header-table td { vertical-align: middle; }
        .company-name { font-size: 14px; font-weight: 700; color: #1d4ed8; text-transform: uppercase; margin: 0 0 2px; }
        .company-meta { font-size: 9px; color: #1e3a8a; margin: 0; line-height: 1.2; }
        .divider-blue { border-top: 1.5px solid #1d4ed8; margin: 5px 0 6px; }
        .title-box { text-align: center; margin-bottom: 7px; }
        .title-box h1 { font-size: 13px; font-weight: 700; text-decoration: underline; margin: 0; letter-spacing: 0.3px; }
        .title-box p { font-size: 9.5px; margin: 2px 0 0; }
        .section-heading { font-size: 10px; font-weight: 700; text-decoration: underline; font-style: italic; margin: 5px 0 2px; text-transform: uppercase; }
        .info-table { table-layout: fixed; }
        .info-table td { padding: 1px 4px; vertical-align: top; font-size: 9.5px; }
        .line-double { border-top: 2px double #111827; margin: 5px 0; }
        .data-table td { padding: 1px 4px; font-size: 9.5px; vertical-align: top; }
        .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .row-total-blue td { background: #d9e1f2; font-weight: 700; border-top: 1px dashed #111827; border-bottom: 1px dashed #111827; padding: 2px 4px; }
        .row-thp-yellow td { background: #fff2cc; font-weight: 700; font-style: italic; padding: 3px 6px; font-size: 10px; }
        .data-table { table-layout: fixed; }
        .data-table tr { page-break-inside: avoid; }
        .center { text-align: center; }
        .currency { white-space: nowrap; }
        .total-label { font-style: italic; text-decoration: underline; }
        .base-salary-row td { padding-bottom: 6px; }
        .overtime-row td { padding-top: 5px; }
        .table-spacer td { height: 5px; }
        .benefit-heading { margin: 0 0 2px; text-transform: none; }
        .row-total-benefit td { background: #bdd7ee; font-weight: 700; }
        .row-total-benefit .num { border-bottom: 1px solid #111827; }
        .benefit-signature { page-break-inside: avoid; }
        .notes-box { border: 1px solid #111827; padding: 5px 8px; margin-top: 8px; }
        .notes-box td { padding: 1.5px 4px 1.5px 0; font-size: 9px; }
        .sign-box { text-align: left; padding-left: 150px; vertical-align: top; font-size: 9.5px; }
        .sign-space { height: 55px; }
    </style>
</head>
<body>
@php
    $fmt = fn ($value) => number_format((float) $value, 0, ',', ',');
    $emp = $slip->employee;
    $primaryBank = $emp?->bankAccounts?->firstWhere('is_primary', true) ?? $emp?->bankAccounts?->first();
    $periodLabel = \Carbon\Carbon::createFromFormat('Y-m', $run->period)->translatedFormat('F Y');
    $normalizeRows = fn ($rows) => collect($rows ?? [])->map(
        fn ($amount, $name) => is_array($amount) ? $amount : ['name' => $name, 'amount' => $amount]
    )->values();
    $allowanceRows = $normalizeRows($slip->allowance_breakdown)
        ->concat($normalizeRows($slip->variable_allowance_breakdown))
        ->concat($normalizeRows($slip->bonus_breakdown));
    $dailyDetails = array_replace(
        $slip->calculation_basis['daily_allowance_details'] ?? [],
        $slip->calculation_basis['effective_daily_allowance_details'] ?? [],
    );
    $allowanceFmt = fn ($value) => number_format((float) $value, 0, ',', '.');
    $sortedManualDeductionRows = $normalizeRows($slip->manual_deduction_breakdown)
        ->sortBy(function (array $row): array {
            $label = \App\Support\PayrollLabel::shortDeductionLabel((string) ($row['name'] ?? $row['description'] ?? ''));
            $lower = mb_strtolower($label);
            $priority = match (true) {
                str_contains($lower, 'uang makan') => 1,
                str_contains($lower, 'uang transport') => 2,
                default => 3,
            };

            return [$priority, $lower];
        })
        ->values();
    $deductionRows = collect([
        ['name' => 'BPJS Karyawan', 'amount' => $slip->bpjs_total_employee],
        ['name' => (float) $slip->pph21_deduction < 0 ? 'Pengembalian PPh 21' : 'PPh 21', 'amount' => in_array($slip->pph21_method, ['gross_up', 'ter_bulanan_gross_up'], true) ? min(0, (float) $slip->pph21_deduction) : $slip->pph21_deduction],
        ['name' => $companySavingLabel ?? 'Tabungan Perusahaan', 'amount' => $slip->company_saving_deduction],
        ['name' => 'Denda Kehadiran', 'amount' => $slip->denda_deduction],
    ])->concat($sortedManualDeductionRows)
        ->push(['name' => 'Unpaid Leave', 'amount' => $slip->unpaid_leave_deduction])
        ->concat($kasbonRows ?? [['name' => 'Kasbon', 'amount' => $slip->kasbon_deduction]]);
    $benefitRows = collect([
        ($companySavingLabel ?? 'Tabungan Perusahaan') => $slip->company_saving_benefit,
        'Pajak Penghasilan' => (float) $slip->pph21_allowance + (float) $slip->pph21_company_borne,
        'BPJS Kesehatan' => $slip->bpjs_kesehatan_company,
        'BPJS TK JHT' => $slip->bpjs_jht_company,
        'BPJS TK JP' => $slip->bpjs_jp_company,
        'BPJS TK JKK' => $slip->bpjs_jkk_company,
        'BPJS TK JKM' => $slip->bpjs_jkm_company,
    ])->filter(fn ($amount) => (float) $amount > 0);
    $totalBenefit = $benefitRows->sum();
    $isThr = (float) $slip->thr_amount > 0;
    $totalIncome = $isThr ? (float) $slip->thr_amount
        : (float) $slip->base_salary + (float) $slip->allowances_total + (float) $slip->overtime_pay;
    $totalDeductions = (float) $slip->deductions_total
        - (in_array($slip->pph21_method, ['gross_up', 'ter_bulanan_gross_up'], true) ? max(0, (float) $slip->pph21_deduction) : 0);
@endphp

<table class="header-table">
    <tr>
        @if(!empty($companyLogoPath))
            <td style="width: 110px; padding-right: 12px;">
                <img src="{{ $companyLogoPath }}" alt="Logo" style="max-height: 58px; max-width: 105px;">
            </td>
        @endif
        <td>
            <p class="company-name">{{ $companyName }}</p>
            @if(!empty($companyDetails))
                <p class="company-meta">{!! nl2br(e($companyDetails)) !!}</p>
            @endif
        </td>
    </tr>
</table>
<div class="divider-blue"></div>

<div class="title-box">
    <h1>SLIP GAJI KARYAWAN</h1>
    <p>Periode Gaji : {{ $periodLabel }}</p>
</div>

<p class="section-heading" style="font-style: normal;">DATA KARYAWAN</p>
<table class="info-table">
    <tr>
        <td style="width: 24%;">Nomor Induk Karyawan</td>
        <td style="width: 2%;">:</td>
        <td style="width: 26%;">{{ $emp?->employee_code ?? '-' }}</td>
        <td style="width: 16%;">Unit Kerja</td>
        <td style="width: 2%;">:</td>
        <td style="width: 30%;">{{ $emp?->division?->name ?? $emp?->subCompany?->name ?? '-' }}</td>
    </tr>
    <tr>
        <td>Nama Karyawan</td>
        <td>:</td>
        <td>{{ strtoupper($emp?->full_name ?? '-') }}</td>
        <td>Bank</td>
        <td>:</td>
        <td>{{ $primaryBank?->bank_name ?? '-' }}</td>
    </tr>
    <tr>
        <td>NIK Karyawan</td>
        <td>:</td>
        <td>{{ $emp?->ktp_number ?? '-' }}</td>
        <td>Nomor Rekening</td>
        <td>:</td>
        <td>{{ $primaryBank?->account_number ?? '-' }}</td>
    </tr>
    <tr>
        <td>NPWP Karyawan</td>
        <td>:</td>
        <td>{{ $emp?->npwp_number ?? '-' }}</td>
        <td>Cabang Bank</td>
        <td>:</td>
        <td>{{ $primaryBank?->branch_name ?? $primaryBank?->bank_branch ?? '-' }}</td>
    </tr>
    <tr>
        <td>Status</td>
        <td>:</td>
        <td>{{ strtoupper(str_replace('_', ' ', $emp?->employment_type ?? '-')) }}</td>
        <td>Total Hari Kerja</td>
        <td>:</td>
        <td>{{ $slip->proration_payable_days ?? $slip->proration_working_days ?? '-' }}</td>
    </tr>
    <tr>
        <td>Jabatan</td>
        <td>:</td>
        <td>{{ strtoupper($emp?->position?->name ?? '-') }}</td>
        <td></td>
        <td></td>
        <td></td>
    </tr>
</table>

<div class="line-double"></div>

<p class="section-heading">DATA PENGHASILAN</p>
<table class="data-table income-table">
    <colgroup>
        <col style="width: 24%;"><col style="width: 2%;"><col style="width: 5%;">
        <col style="width: 6%;"><col style="width: 3%;"><col style="width: 10%;">
        <col style="width: 10%;"><col style="width: 4%;"><col style="width: 36%;">
    </colgroup>
    <tr class="base-salary-row">
        <td style="width: 24%;">{{ $isThr ? 'THR' : 'Gaji Pokok' }}</td>
        <td style="width: 2%;">:</td>
        <td colspan="5" style="width: 34%;">@unless($isThr){{ $slip->proration_payable_days ?? $slip->proration_working_days ?? '-' }} Hari Kerja
            @endunless</td>
        <td style="width: 4%;">Rp</td>
        <td class="num" style="width: 36%;">{{ $fmt($isThr ? $slip->thr_amount : $slip->base_salary) }}</td>
    </tr>
    @unless($isThr)
        @foreach($allowanceRows as $row)
            @if((float) ($row['amount'] ?? 0) != 0)
                @php
                    $daily = $dailyDetails[$row['name'] ?? ''] ?? [];
                    $qty = $row['quantity'] ?? $row['days'] ?? $row['hours'] ?? $daily['paid_days'] ?? $daily['prorated_days'] ?? $daily['valid_days'] ?? null;
                    $unit = $row['unit'] ?? (isset($row['hours']) ? 'Jam' : ($qty !== null ? 'Hari' : ''));
                    $rate = $row['rate'] ?? $row['unit_amount'] ?? $daily['daily_amount'] ?? null;
                    // Only show a saved daily formula when it still matches the paid amount.
                    if ($rate !== null && $qty !== null && abs((float) $qty * (float) $rate - (float) $row['amount']) > 0.01) {
                        $qty = $rate = null;
                    }
                @endphp
                <tr>
                    <td style="width: 24%;">{{ $row['name'] ?? 'Tunjangan' }}</td>
                    <td style="width: 2%;">:</td>
                    <td colspan="5" style="width: 34%;">
                        @if($qty !== null && $rate !== null)
                            {{ $qty }} {{ strtolower($unit) }} x {{ $allowanceFmt($rate) }}
                        @endif
                    </td>
                    <td style="width: 4%;">Rp</td>
                    <td class="num" style="width: 36%;">{{ $allowanceFmt($row['amount']) }}</td>
                </tr>
            @endif
        @endforeach
        @if((float) $slip->overtime_pay > 0)
            @php $otHours = (float) $slip->overtime_hours; @endphp
            <tr class="overtime-row">
                <td style="width: 24%;">Tunjangan Lembur</td><td style="width: 2%;">:</td>
                <td class="num" style="width: 5%;">{{ $otHours > 0 ? rtrim(rtrim(number_format($otHours, 2, '.', ''), '0'), '.') : '' }}</td>
                <td style="width: 6%;">{{ $otHours > 0 ? 'Jam' : '' }}</td>
                <td class="center" style="width: 3%;">{{ $otHours > 0 ? 'X' : '' }}</td>
                <td class="num" style="width: 10%;">{{ $otHours > 0 ? $fmt((float) $slip->overtime_pay / $otHours) : '' }}</td>
                <td style="width: 10%;"></td><td style="width: 4%;">Rp</td><td class="num" style="width: 36%;">{{ $fmt($slip->overtime_pay) }}</td>
            </tr>
        @endif
    @endunless
    <tr class="row-total-blue">
        <td colspan="7" class="total-label center" style="width: 60%;">Total Penghasilan</td>
        <td style="width: 4%;">Rp</td><td class="num" style="width: 36%;">{{ $fmt($totalIncome) }}</td>
    </tr>
</table>

<p class="section-heading" style="margin-top: 6px;">DATA POTONGAN GAJI</p>
<table class="data-table deduction-table">
    <colgroup><col style="width: 24%;"><col style="width: 4%;"><col style="width: 22%;"><col style="width: 50%;"></colgroup>
    @foreach($deductionRows as $row)
        @if((float) ($row['amount'] ?? 0) != 0)
            <tr>
                <td style="width: 24%;">{{ \App\Support\PayrollLabel::shortDeductionLabel((string) ($row['name'] ?? $row['description'] ?? 'Potongan')) }}</td>
                <td class="currency" style="width: 4%;">: Rp</td><td class="num" style="width: 22%;">{{ $fmt($row['amount']) }}</td><td style="width: 50%;"></td>
            </tr>
        @endif
    @endforeach
    <tr class="table-spacer"><td colspan="4" style="width: 100%;"></td></tr>
    <tr class="row-total-blue">
        <td class="total-label" style="width: 24%;">Total Potongan</td><td style="width: 4%;">Rp</td>
        <td class="num" style="width: 22%;">{{ $fmt($totalDeductions) }}</td><td style="width: 50%;"></td>
    </tr>
</table>

<table style="margin-top: 3px;">
    <tr class="row-thp-yellow">
        <td class="center">TAKE HOME PAY BY TRANSFER PAYROLL {{ strtoupper($primaryBank?->bank_name ?? 'BANK') }}</td>
        <td class="num" style="width: 25%;">{{ number_format((float) $slip->net_salary, 2, '.', ',') }}</td>
    </tr>
</table>

<table class="benefit-signature" style="margin-top: 4px;">
    <tr>
        <td style="width: 50%; vertical-align: top;">
            <p class="section-heading benefit-heading">Tunjangan Tambahan dari Perusahaan :</p>
            <table class="data-table benefit-table">
                <colgroup><col style="width: 48%;"><col style="width: 8%;"><col style="width: 44%;"></colgroup>
                @foreach($benefitRows as $name => $amount)
                    <tr>
                        <td style="width: 48%;">{{ $name }}</td><td class="currency" style="width: 8%;">: Rp</td><td class="num" style="width: 44%;">{{ $fmt($amount) }}</td>
                    </tr>
                @endforeach
                <tr class="row-total-benefit">
                    <td class="total-label" style="width: 48%;">Total Benefit</td><td class="currency" style="width: 8%;">: Rp</td><td class="num" style="width: 44%;">{{ $fmt($totalBenefit) }}</td>
                </tr>
            </table>
        </td>
        <td class="sign-box" style="width: 50%;">
            <p style="margin: 0;">{{ now()->translatedFormat('d F Y') }}</p>
            <p style="margin: 2px 0 0;">{{ $companyName }}</p>
            @include('hris.documents.signer')
        </td>
    </tr>
</table>
</body>
</html>
