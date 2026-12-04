<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $documentTitle }} - {{ $reprimand->reprimand_number }}</title>
    <style>
        @page {
            margin: 30px 42px;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10.5pt;
            line-height: 1.5;
            color: #111827;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #111827;
            padding-bottom: 8px;
            margin-bottom: 18px;
        }
        .header-logo {
            max-height: 48px;
            margin-bottom: 4px;
        }
        .company-name {
            font-size: 15pt;
            font-weight: bold;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        .company-address {
            font-size: 8.5pt;
            color: #4b5563;
            margin-top: 2px;
        }
        .header-divider {
            border-top: 1px solid #111827;
            margin-top: 2px;
        }
        .void-banner {
            text-align: center;
            border: 1px solid #b91c1c;
            background-color: #fef2f2;
            color: #991b1b;
            font-weight: bold;
            font-size: 9pt;
            padding: 5px 8px;
            margin-bottom: 12px;
            letter-spacing: 0.5px;
        }
        .title-block {
            text-align: center;
            margin-bottom: 18px;
        }
        .doc-title {
            font-size: 13pt;
            font-weight: bold;
            text-decoration: underline;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        .doc-number {
            font-size: 10pt;
            margin-top: 4px;
            color: #374151;
        }
        .section-p {
            text-align: justify;
            margin: 0 0 10px 0;
        }
        .details-box {
            width: 100%;
            margin: 8px 0 14px 16px;
            border-collapse: collapse;
        }
        .details-box td {
            padding: 3px 0;
            font-size: 10pt;
            vertical-align: top;
        }
        .details-label {
            width: 175px;
            color: #374151;
        }
        .details-sep {
            width: 14px;
            text-align: center;
        }
        .details-val {
            font-weight: bold;
            color: #111827;
        }
        .highlight-box {
            border: 1px solid #d1d5db;
            background-color: #f9fafb;
            padding: 10px 14px;
            margin: 10px 0 12px 0;
        }
        .highlight-title {
            font-weight: bold;
            font-size: 9.5pt;
            text-transform: uppercase;
            color: #111827;
            margin-bottom: 4px;
        }
        .signature-table {
            width: 100%;
            margin-top: 26px;
            border-collapse: collapse;
            page-break-inside: avoid;
        }
        .signature-table td {
            width: 50%;
            vertical-align: top;
            text-align: center;
            font-size: 10pt;
        }
        .sign-role {
            font-weight: bold;
            margin-top: 2px;
        }
        .sign-space {
            height: 62px;
        }
        .sign-name {
            font-weight: bold;
            text-decoration: underline;
        }
        .sign-sub {
            font-size: 9pt;
            color: #4b5563;
        }
        .footnote {
            margin-top: 18px;
            font-size: 8.5pt;
            color: #4b5563;
            border-top: 1px dashed #d1d5db;
            padding-top: 6px;
        }
    </style>
</head>
<body>
    <div class="header">
        @if (! empty($logoFullPath))
            <img class="header-logo" src="{{ $logoFullPath }}" alt="Logo Perusahaan">
        @endif
        <div class="company-name">{{ $companySetting?->name ?? 'PERUSAHAAN' }}</div>
        @if (! empty($companySetting?->location_address))
            <div class="company-address">{{ $companySetting->location_address }}</div>
        @endif
        <div class="header-divider"></div>
    </div>

    @if ($reprimand->status === 'void')
        <div class="void-banner">STATUS DOKUMEN: DIBATALKAN (VOID)</div>
    @endif

    <div class="title-block">
        <div class="doc-title">{{ $documentTitle }}</div>
        <div class="doc-number">Nomor: {{ $reprimand->reprimand_number }}</div>
    </div>

    <p class="section-p">
        Surat Peringatan ini ditujukan kepada karyawan dengan identitas sebagai berikut:
    </p>

    <table class="details-box">
        <tr>
            <td class="details-label">Nama Lengkap</td>
            <td class="details-sep">:</td>
            <td class="details-val">{{ $employee?->full_name ?: '-' }}</td>
        </tr>
        <tr>
            <td class="details-label">ID / Kode Karyawan</td>
            <td class="details-sep">:</td>
            <td class="details-val">{{ $employee?->employee_code ?: '-' }}</td>
        </tr>
        <tr>
            <td class="details-label">Jabatan</td>
            <td class="details-sep">:</td>
            <td class="details-val">{{ $employee?->position?->name ?: '-' }}</td>
        </tr>
        <tr>
            <td class="details-label">Divisi / Departemen</td>
            <td class="details-sep">:</td>
            <td class="details-val">{{ $employee?->division?->name ?: '-' }}</td>
        </tr>
        @if ($employee?->subCompany?->name)
            <tr>
                <td class="details-label">Entitas / Sub-Company</td>
                <td class="details-sep">:</td>
                <td class="details-val">{{ $employee->subCompany->name }}</td>
            </tr>
        @endif
    </table>

    <p class="section-p">
        Berdasarkan hasil evaluasi manajemen serta catatan kedisiplinan kerja di lingkungan
        <strong>{{ $companySetting?->name ?? 'Perusahaan' }}</strong>, Saudara/i diberikan
        <strong>{{ $documentTitle }}</strong> sehubungan dengan permasalahan berikut:
    </p>

    <div class="highlight-box">
        <div class="highlight-title">Perihal: {{ $reprimand->subject }}</div>
        @if ($incidentDateLabel)
            <div style="font-size: 9.5pt; color: #374151; margin-bottom: 5px;">
                <strong>Tanggal Kejadian:</strong> {{ $incidentDateLabel }}
            </div>
        @endif
        <div style="text-align: justify;">
            {!! nl2br(e($reprimand->description ?: 'Terjadi pelanggaran terhadap tata tertib dan peraturan kedisiplinan kerja perusahaan sebagaimana dimaksud pada perihal di atas.')) !!}
        </div>
    </div>

    @if (! empty($reprimand->action_plan))
        <p class="section-p">
            <strong>Kewajiban Perbaikan / Tindak Lanjut:</strong><br>
            {!! nl2br(e($reprimand->action_plan)) !!}
        </p>
    @endif

    <p class="section-p">
        {{ $consequenceClause }}
    </p>

    <p class="section-p">
        @if ($reprimand->validity_months && $expiresAtLabel)
            Surat Peringatan ini berlaku efektif sejak tanggal <strong>{{ $issuedDateLabel }}</strong> untuk jangka waktu
            <strong>{{ $reprimand->validity_months }} ({{ $reprimand->validity_months }}) bulan</strong> sampai dengan tanggal
            <strong>{{ $expiresAtLabel }}</strong>.
        @else
            Surat Peringatan ini berlaku efektif terhitung sejak tanggal diterbitkan pada <strong>{{ $issuedDateLabel }}</strong>.
        @endif
        Demikian {{ $levelBadge }} ini dibuat untuk dilaksanakan dengan penuh kesadaran dan tanggung jawab.
    </p>

    <table class="signature-table">
        <tr>
            <td>
                <div>Mengetahui / Menerima,</div>
                <div class="sign-role">Karyawan yang Bersangkutan</div>
                <div class="sign-space"></div>
                <div class="sign-name">{{ $employee?->full_name ?: '____________________' }}</div>
                <div class="sign-sub">NIK/ID: {{ $employee?->employee_code ?: '-' }}</div>
            </td>
            <td>
                <div>{{ $companySetting?->location_name ?: 'Ditetapkan' }}, {{ $issuedDateLabel }}</div>
                <div class="sign-role">{{ $companySetting?->name ?? 'Manajemen Perusahaan' }}</div>
                <div class="sign-space"></div>
                <div class="sign-name">Manajemen / HRD</div>
                <div class="sign-sub">Pejabat Berwenang</div>
            </td>
        </tr>
    </table>

    <div class="footnote">
        Dokumen ini diterbitkan secara otomatis melalui sistem HRIS {{ $companySetting?->name ?? '' }} · Nomor Referensi: {{ $reprimand->reprimand_number }}.
    </div>
</body>
</html>
