<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Formulir Permohonan Cuti - {{ $employee?->employee_code ?? $leave->id }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 24px 36px;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9.5pt;
            line-height: 1.4;
            color: #111827;
            margin: 0;
            padding: 0;
        }
        .letterhead {
            width: 100%;
            border-collapse: collapse;
        }
        .letterhead td {
            vertical-align: middle;
        }
        .logo-cell {
            width: 72px;
            padding-right: 12px;
        }
        .logo-img {
            max-width: 64px;
            max-height: 54px;
        }
        .company-name {
            font-size: 14pt;
            font-weight: bold;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            margin: 0;
        }
        .company-meta {
            font-size: 8.2pt;
            color: #374151;
            margin-top: 2px;
        }
        .double-line-top {
            border-top: 2px solid #111827;
            margin-top: 8px;
        }
        .double-line-bottom {
            border-top: 1px solid #111827;
            margin-top: 2px;
            margin-bottom: 14px;
        }
        .doc-title {
            text-align: center;
            font-size: 12pt;
            font-weight: bold;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            text-decoration: underline;
            margin: 6px 0 4px 0;
        }
        .doc-subtitle {
            text-align: center;
            font-size: 8.5pt;
            color: #4b5563;
            margin-bottom: 14px;
        }
        .section-heading {
            background-color: #f3f4f6;
            border: 1px solid #111827;
            border-bottom: none;
            font-weight: bold;
            font-size: 8.8pt;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            padding: 4px 8px;
            margin-top: 10px;
        }
        table.form-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }
        table.form-table th,
        table.form-table td {
            border: 1px solid #111827;
            padding: 5px 8px;
            font-size: 9pt;
            vertical-align: top;
        }
        .label-cell {
            width: 30%;
            background-color: #fafafa;
            color: #1f2937;
            font-weight: bold;
        }
        .blank-line {
            display: block;
            border-bottom: 1px dotted #6b7280;
            height: 14px;
            width: 100%;
        }
        .reason-box {
            min-height: 46px;
            white-space: pre-line;
        }
        .signature-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
            page-break-inside: avoid;
        }
        .signature-table td {
            border: 1px solid #111827;
            text-align: center;
            vertical-align: top;
            padding: 6px 8px;
            font-size: 9pt;
        }
        .sign-title {
            font-weight: bold;
            margin-bottom: 4px;
        }
        .sign-space {
            height: 54px;
        }
        .sign-name {
            border-top: 1px solid #111827;
            display: inline-block;
            min-width: 130px;
            padding-top: 3px;
            font-weight: bold;
            font-size: 8.8pt;
        }
        .sign-role {
            font-size: 8pt;
            color: #4b5563;
            margin-top: 1px;
        }
        .hrd-footer {
            margin-top: 16px;
            border: 1px solid #111827;
            padding: 8px 10px;
            page-break-inside: avoid;
        }
        .hrd-title {
            font-size: 8.8pt;
            font-weight: bold;
            font-style: italic;
            margin-bottom: 6px;
        }
        table.balance-table {
            width: 100%;
            border-collapse: collapse;
        }
        table.balance-table td {
            border: 1px solid #9ca3af;
            padding: 5px 8px;
            font-size: 8.8pt;
            width: 33.33%;
        }
        .balance-label {
            color: #4b5563;
            font-size: 8pt;
        }
        .balance-value {
            font-weight: bold;
            font-size: 10pt;
            margin-top: 2px;
        }
        .meta-row {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            font-size: 8pt;
            color: #4b5563;
        }
    </style>
</head>
<body>
    <table class="letterhead">
        <tr>
            @if ($companyLogo)
                <td class="logo-cell">
                    <img src="{{ $companyLogo }}" alt="Logo" class="logo-img">
                </td>
            @endif
            <td style="text-align: {{ $companyLogo ? 'left' : 'center' }};">
                <div class="company-name">{{ $companyName }}</div>
                @if ($companyAddress)
                    <div class="company-meta">{{ $companyAddress }}</div>
                @endif
                @if ($companyPhone || $companyEmail)
                    <div class="company-meta">
                        @if ($companyPhone)Telp: {{ $companyPhone }}@endif
                        @if ($companyPhone && $companyEmail) &nbsp;|&nbsp; @endif
                        @if ($companyEmail)Email: {{ $companyEmail }}@endif
                    </div>
                @endif
            </td>
        </tr>
    </table>
    <div class="double-line-top"></div>
    <div class="double-line-bottom"></div>

    <div class="doc-title">FORMULIR PERMOHONAN CUTI KARYAWAN</div>
    <div class="doc-subtitle">
        No. Pengajuan: #{{ $requestNumber }} &nbsp;|&nbsp; Tanggal Pengajuan: {{ $requestDateLabel }} &nbsp;|&nbsp; Status: {{ $statusLabel }}
    </div>

    <div class="section-heading">Data Karyawan</div>
    <table class="form-table">
        <tr>
            <td class="label-cell">Nama Lengkap</td>
            <td>{{ $employee?->full_name ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label-cell">NIK / Kode Karyawan</td>
            <td>{{ $employee?->employee_code ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label-cell">Divisi / Departemen</td>
            <td>{{ $employee?->division?->name ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label-cell">Jabatan</td>
            <td>{{ $employee?->position?->name ?? '-' }}</td>
        </tr>
    </table>

    <div class="section-heading">Periode Cuti</div>
    <table class="form-table">
        <tr>
            <td class="label-cell">Jenis Cuti</td>
            <td>{{ $leaveTypeLabel }}</td>
        </tr>
        <tr>
            <td class="label-cell">Mulai Cuti s/d Selesai Cuti</td>
            <td>
                @if ($startDateLabel === $endDateLabel)
                    {{ $startDateLabel }}
                @else
                    {{ $startDateLabel }} s/d {{ $endDateLabel }}
                @endif
            </td>
        </tr>
        <tr>
            <td class="label-cell">Lama Cuti</td>
            <td>{{ rtrim(rtrim(number_format((float) $totalDays, 2, '.', ''), '0'), '.') }} hari</td>
        </tr>
        <tr>
            <td class="label-cell">Tanggal Masuk Kembali</td>
            <td>{{ $returnDateLabel }}</td>
        </tr>
    </table>

    <div class="section-heading">Keterangan / Alasan Cuti</div>
    <table class="form-table">
        <tr>
            <td class="reason-box">
                @if (filled($leave->reason))
                    {{ $leave->reason }}
                @else
                    <span class="blank-line"></span>
                    <span class="blank-line"></span>
                @endif
            </td>
        </tr>
    </table>

    @if ($withBackup)
        <div class="section-heading">Pemberian Tugas Sementara (Backup)</div>
        <table class="form-table">
            <tr>
                <td class="label-cell">Nama Pengganti</td>
                <td>
                    @if ($backupName !== '')
                        {{ $backupName }}
                    @else
                        <span class="blank-line"></span>
                    @endif
                </td>
            </tr>
            <tr>
                <td class="label-cell">Jabatan</td>
                <td>
                    @if ($backupPosition !== '')
                        {{ $backupPosition }}
                    @else
                        <span class="blank-line"></span>
                    @endif
                </td>
            </tr>
            <tr>
                <td class="label-cell">Tugas / Tanggung Jawab</td>
                <td>
                    @if ($backupTasks !== '')
                        <div style="white-space: pre-line;">{{ $backupTasks }}</div>
                    @else
                        <span class="blank-line"></span>
                        <span class="blank-line"></span>
                    @endif
                </td>
            </tr>
        </table>
    @endif

    <table class="signature-table">
        <tr>
            <td style="width: {{ $withBackup ? '33.33%' : '50%' }};">
                <div class="sign-title">Diajukan Oleh :</div>
                <div class="sign-space"></div>
                <div class="sign-name">{{ $employee?->full_name ?? '( .......................... )' }}</div>
                <div class="sign-role">{{ $employee?->position?->name ?? 'Karyawan' }}</div>
            </td>
            @if ($withBackup)
                <td style="width: 33.33%;">
                    <div class="sign-title">Penerima Tugas (Backup) :</div>
                    <div class="sign-space"></div>
                    <div class="sign-name">{{ $backupName !== '' ? $backupName : '( .......................... )' }}</div>
                    <div class="sign-role">{{ $backupPosition !== '' ? $backupPosition : 'Pengganti Sementara' }}</div>
                </td>
            @endif
            <td style="width: {{ $withBackup ? '33.33%' : '50%' }};">
                <div class="sign-title">Disetujui Oleh :</div>
                <div class="sign-space"></div>
                <div class="sign-name">{{ $approverName !== '' ? $approverName : '( .......................... )' }}</div>
                <div class="sign-role">{{ $approverPosition }}</div>
            </td>
        </tr>
    </table>

    <div class="hrd-footer">
        <div class="hrd-title">*Diisi oleh HRD :</div>
        <table class="balance-table">
            <tr>
                <td>
                    <div class="balance-label">Sisa Cuti Sebelum Pengajuan</div>
                    <div class="balance-value">
                        {{ $beforeBalance !== null ? rtrim(rtrim(number_format($beforeBalance, 2, '.', ''), '0'), '.') . ' hari' : '________ hari' }}
                    </div>
                </td>
                <td>
                    <div class="balance-label">Cuti Diambil</div>
                    <div class="balance-value">
                        {{ rtrim(rtrim(number_format($takenDays, 2, '.', ''), '0'), '.') }} hari
                    </div>
                </td>
                <td>
                    <div class="balance-label">Sisa Cuti Saat Ini</div>
                    <div class="balance-value">
                        {{ $afterBalance !== null ? rtrim(rtrim(number_format($afterBalance, 2, '.', ''), '0'), '.') . ' hari' : '________ hari' }}
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <table class="meta-row">
        <tr>
            <td>Dicetak melalui sistem {{ config('app.name', 'HRIS') }}</td>
            <td style="text-align: right;">Tanggal cetak: {{ now()->locale('id')->translatedFormat('d F Y H:i') }}</td>
        </tr>
    </table>
</body>
</html>
