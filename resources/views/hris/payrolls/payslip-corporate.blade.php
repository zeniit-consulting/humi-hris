<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $documentTitle ?? 'Slip Gaji Karyawan' }}</title>
    <style>
        @page { margin: 22px 26px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111827; margin: 0; line-height: 1.35; }
        table { width: 100%; border-collapse: collapse; }
        .header-table td { vertical-align: middle; }
        .company-name { font-size: 14px; font-weight: 700; color: #1d4ed8; text-transform: uppercase; margin: 0 0 2px; }
        .company-meta { font-size: 9px; color: #1e3a8a; margin: 0; line-height: 1.4; }
        .divider-blue { border-top: 1.5px solid #1d4ed8; margin: 8px 0 10px; }
        .title-box { text-align: center; margin-bottom: 12px; }
        .title-box h1 { font-size: 13px; font-weight: 700; text-decoration: underline; margin: 0; letter-spacing: 0.3px; }
        .title-box p { font-size: 9.5px; margin: 2px 0 0; }
        .section-heading { font-size: 10px; font-weight: 700; text-decoration: underline; font-style: italic; margin: 8px 0 4px; text-transform: uppercase; }
        .info-table td { padding: 1.5px 4px 1.5px 0; vertical-align: top; font-size: 9.5px; }
        .line-double { border-top: 2px double #111827; margin: 8px 0; }
        .data-table td { padding: 2px 4px; font-size: 9.5px; vertical-align: top; }
        .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .row-total-blue td { background: #cfe2f3; font-weight: 700; border-top: 1px solid #6b7280; border-bottom: 1px solid #6b7280; padding: 3px 4px; }
        .row-thp-yellow td { background: #fff2cc; font-weight: 700; font-style: italic; padding: 4px 6px; font-size: 10px; }
        .notes-box { border: 1px solid #111827; padding: 5px 8px; margin-top: 8px; }
        .notes-box td { padding: 1.5px 4px 1.5px 0; font-size: 9px; }
        .sign-box { text-align: left; padding-left: 30px; vertical-align: top; font-size: 9.5px; }
        .sign-space { height: 55px; }
    </style>
</head>
<body>
@php
    $fmt = fn ($value) => number_format((float) $value, 0, ',', ',');
    $emp = $slip->employee;
    $periodLabel = \Carbon\Carbon::createFromFormat('Y-m', $run->period)->translatedFormat('F Y');
    $allowanceRows = collect($slip->allowance_breakdown ?? [])->merge($slip->variable_allowance_breakdown ?? []);
    $deductionRows = collect($slip->denda_breakdown ?? [])->merge($slip->manual_deduction_breakdown ?? []);
    $totalBenefit = (float) ($slip->bpjs_kesehatan_company ?? 0)
        + (float) ($slip->bpjs_jht_company ?? 0)
        + (float) ($slip->bpjs_jp_company ?? 0)
        + (float) ($slip->bpjs_jkk_company ?? 0)
        + (float) ($slip->bpjs_jkm_company ?? 0)
        + (float) ($slip->pph21_allowance ?? 0);
@endphp

<table class="header-table">
    <tr>
        @if(!empty($companyLogoDataUri))
            <td style="width: 110px; padding-right: 12px;">
                <img src="{{ $companyLogoDataUri }}" alt="Logo" style="max-height: 58px; max-width: 105px;">
            </td>
        @endif
        <td>
            <p class="company-name">{{ $companyName }}</p>
            @if(!empty($companyAddress))
                <p class="company-meta">{{ $companyAddress }}</p>
            @endif
            @if(!empty($companyPhone) || !empty($companyNpwp))
                <p class="company-meta">
                    @if(!empty($companyPhone))Telp/Fax : {{ $companyPhone }}@endif
                    @if(!empty($companyPhone) && !empty($companyNpwp)) &nbsp;|&nbsp; @endif
                    @if(!empty($companyNpwp))NPWP : {{ $companyNpwp }}@endif
                </p>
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
        <td style="width: 18%;">Nomor Induk Karyawan</td>
        <td style="width: 2%;">:</td>
        <td style="width: 32%;">{{ $emp?->employee_code ?? '-' }}</td>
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
        <td>{{ $emp?->bank_name ?? '-' }}</td>
    </tr>
    <tr>
        <td>NIK Karyawan</td>
        <td>:</td>
        <td>{{ $emp?->national_id ?? '-' }}</td>
        <td>Nomor Rekening</td>
        <td>:</td>
        <td>{{ $emp?->bank_account_number ?? '-' }}</td>
    </tr>
    <tr>
        <td>NPWP Karyawan</td>
        <td>:</td>
        <td>{{ $emp?->tax_id ?? '-' }}</td>
        <td>Cabang Bank</td>
        <td>:</td>
        <td>{{ $emp?->bank_branch ?? '-' }}</td>
    </tr>
    <tr>
        <td>Status</td>
        <td>:</td>
        <td>{{ strtoupper($emp?->employment_status ?? '-') }}</td>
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
<table class="data-table">
    <tr>
        <td style="width: 24%;">Gaji Pokok</td>
        <td style="width: 28%;">: {{ $slip->proration_payable_days ?? $slip->proration_working_days ?? '-' }} Hari Kerja</td>
        <td style="width: 10%;">Rp</td>
        <td class="num" style="width: 38%;">{{ $fmt($slip->base_salary) }}</td>
    </tr>
    @foreach($allowanceRows as $row)
        <tr>
            <td>{{ $row['name'] ?? 'Tunjangan' }}</td>
            <td>:</td>
            <td>Rp</td>
            <td class="num">{{ $fmt($row['amount'] ?? 0) }}</td>
        </tr>
    @endforeach
    @if((float) $slip->overtime_pay > 0)
        <tr>
            <td>Tunjangan Lembur</td>
            <td>: {{ $slip->overtime_hours ?? 0 }} Jam</td>
            <td>Rp</td>
            <td class="num">{{ $fmt($slip->overtime_pay) }}</td>
        </tr>
    @endif
    @if((float) ($slip->bonus_total ?? 0) > 0)
        <tr>
            <td>Bonus</td>
            <td>:</td>
            <td>Rp</td>
            <td class="num">{{ $fmt($slip->bonus_total) }}</td>
        </tr>
    @endif
    @if((float) ($slip->thr_amount ?? 0) > 0)
        <tr>
            <td>THR</td>
            <td>:</td>
            <td>Rp</td>
            <td class="num">{{ $fmt($slip->thr_amount) }}</td>
        </tr>
    @endif
    <tr class="row-total-blue">
        <td colspan="2" style="text-align: center; font-style: italic; text-decoration: underline;">Total Penghasilan</td>
        <td>Rp</td>
        <td class="num">{{ $fmt($slip->gross_salary) }}</td>
    </tr>
</table>

<p class="section-heading" style="margin-top: 10px;">DATA POTONGAN GAJI</p>
<table class="data-table">
    @if((float) $slip->bpjs_employee_total > 0)
        <tr>
            <td style="width: 24%;">BPJS Karyawan</td>
            <td style="width: 12%;">: Rp</td>
            <td class="num" style="width: 16%;">{{ $fmt($slip->bpjs_employee_total) }}</td>
            <td style="width: 48%;"></td>
        </tr>
    @endif
    @if((float) $slip->pph21_tax > 0)
        <tr>
            <td>PPh 21</td>
            <td>: Rp</td>
            <td class="num">{{ $fmt($slip->pph21_tax) }}</td>
            <td></td>
        </tr>
    @endif
    @if((float) ($slip->denda_deduction ?? 0) > 0)
        <tr>
            <td>Denda Keterlambatan</td>
            <td>: Rp</td>
            <td class="num">{{ $fmt($slip->denda_deduction) }}</td>
            <td></td>
        </tr>
    @endif
    @if((float) ($slip->unpaid_leave_deduction ?? 0) > 0)
        <tr>
            <td>Potongan Unpaid Leave</td>
            <td>: Rp</td>
            <td class="num">{{ $fmt($slip->unpaid_leave_deduction) }}</td>
            <td></td>
        </tr>
    @endif
    @if((float) ($slip->kasbon_deduction ?? 0) > 0)
        <tr>
            <td>Cicilan Kasbon</td>
            <td>: Rp</td>
            <td class="num">{{ $fmt($slip->kasbon_deduction) }}</td>
            <td></td>
        </tr>
    @endif
    @foreach($deductionRows as $row)
        <tr>
            <td>{{ $row['name'] ?? 'Potongan' }}</td>
            <td>: Rp</td>
            <td class="num">{{ $fmt($row['amount'] ?? 0) }}</td>
            <td></td>
        </tr>
    @endforeach
    <tr class="row-total-blue">
        <td style="font-style: italic; text-decoration: underline;">Total Potongan</td>
        <td>Rp</td>
        <td class="num">{{ $fmt($slip->deductions_total) }}</td>
        <td></td>
    </tr>
</table>

<table style="margin-top: 6px;">
    <tr class="row-thp-yellow">
        <td style="text-align: center;">TAKE HOME PAY BY TRANSFER PAYROLL {{ strtoupper($emp?->bank_name ?? 'BANK') }}</td>
        <td class="num" style="width: 25%;">{{ $fmt($slip->net_salary) }}</td>
    </tr>
</table>

<table style="margin-top: 10px;">
    <tr>
        <td style="width: 55%; vertical-align: top;">
            <p class="section-heading" style="margin-top: 0;">Tunjangan Tambahan dari Perusahaan :</p>
            <table class="data-table">
                @if((float) ($slip->pph21_allowance ?? 0) > 0)
                    <tr>
                        <td style="width: 48%;">Pajak Penghasilan</td>
                        <td style="width: 14%;">: Rp</td>
                        <td class="num" style="width: 38%;">{{ $fmt($slip->pph21_allowance) }}</td>
                    </tr>
                @endif
                @if((float) ($slip->bpjs_kesehatan_company ?? 0) > 0)
                    <tr>
                        <td>BPJS Kesehatan</td>
                        <td>: Rp</td>
                        <td class="num">{{ $fmt($slip->bpjs_kesehatan_company) }}</td>
                    </tr>
                @endif
                @if((float) ($slip->bpjs_jht_company ?? 0) > 0)
                    <tr>
                        <td>BPJS TK JHT</td>
                        <td>: Rp</td>
                        <td class="num">{{ $fmt($slip->bpjs_jht_company) }}</td>
                    </tr>
                @endif
                @if((float) ($slip->bpjs_jp_company ?? 0) > 0)
                    <tr>
                        <td>BPJS TK JP</td>
                        <td>: Rp</td>
                        <td class="num">{{ $fmt($slip->bpjs_jp_company) }}</td>
                    </tr>
                @endif
                <tr class="row-total-blue">
                    <td style="font-style: italic; text-decoration: underline;">Total Benefit</td>
                    <td>: Rp</td>
                    <td class="num">{{ $fmt($totalBenefit) }}</td>
                </tr>
            </table>
        </td>
        <td class="sign-box" style="width: 45%;">
            <p style="margin: 0;">{{ now()->translatedFormat('d F Y') }}</p>
            <p style="margin: 2px 0 0;">{{ $companyName }}</p>
            <div class="sign-space"></div>
            <p style="margin: 0; font-weight: 700; text-decoration: underline;">HRD / Direktur</p>
        </td>
    </tr>
</table>
</body>
</html>
