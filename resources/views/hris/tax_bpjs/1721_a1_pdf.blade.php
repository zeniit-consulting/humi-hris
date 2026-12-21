<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Formulir 1721-A1 - {{ $data['full_name'] }} ({{ $year }})</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #111827;
            margin: 18px;
        }
        .header-box {
            border: 1.5px solid #111827;
            padding: 10px 12px;
            margin-bottom: 10px;
        }
        .header-grid {
            width: 100%;
            border-collapse: collapse;
        }
        .title {
            font-size: 13px;
            font-weight: bold;
            text-align: center;
        }
        .subtitle {
            font-size: 9px;
            text-align: center;
            color: #374151;
            margin-top: 2px;
        }
        .section-title {
            font-size: 9.5px;
            font-weight: bold;
            background: #f3f4f6;
            border: 1px solid #374151;
            padding: 4px 8px;
            margin-top: 10px;
        }
        table.data {
            width: 100%;
            border-collapse: collapse;
        }
        table.data td, table.data th {
            border: 1px solid #4b5563;
            padding: 4px 7px;
            vertical-align: top;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .font-bold {
            font-weight: bold;
        }
        .muted {
            color: #4b5563;
            font-size: 9px;
        }
        .sign-box {
            margin-top: 18px;
            width: 100%;
            border-collapse: collapse;
        }
        .sign-box td {
            padding: 6px;
            vertical-align: top;
        }
    </style>
</head>
<body>
    @php
        $fmt = fn ($val) => 'Rp ' . number_format((float) $val, 0, ',', '.');
    @endphp

    <div class="header-box">
        <table class="header-grid">
            <tr>
                <td width="65%">
                    <div class="title" style="text-align:left;">BUKTI PEMOTONGAN PAJAK PENGHASILAN PASAL 21</div>
                    <div class="subtitle" style="text-align:left;">BAGI PEGAWAI TETAP ATAU PENERIMA PENSIUN / TUNJANGAN HARI TUA</div>
                    <div class="muted" style="margin-top:4px;">Nomor: <strong>{{ $certificate_number }}</strong></div>
                </td>
                <td width="35%" class="text-right">
                    <div style="font-size:14px; font-weight:bold;">FORMULIR 1721 - A1</div>
                    <div class="muted">Tahun Pajak: <strong>{{ $year }}</strong></div>
                    <div class="muted">Masa Perolehan: {{ sprintf('%02d', $data['start_month']) }} - {{ sprintf('%02d', $data['end_month']) }}/{{ $year }}</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="section-title">A. IDENTITAS PEMOTONG &amp; PENERIMA PENGHASILAN</div>
    <table class="data">
        <tr>
            <td width="28%"><strong>Nama Pemotong</strong></td>
            <td width="72%">{{ $company['name'] }}</td>
        </tr>
        <tr>
            <td><strong>Alamat / Detail Perusahaan</strong></td>
            <td>{{ $company['details'] }}</td>
        </tr>
        <tr>
            <td><strong>Nama Karyawan</strong></td>
            <td>{{ $data['full_name'] }} ({{ $data['employee_code'] }})</td>
        </tr>
        <tr>
            <td><strong>NIK / NPWP</strong></td>
            <td>NIK: {{ $data['nik'] ?: '-' }} &nbsp;|&nbsp; NPWP: {{ $data['npwp'] ?: '-' }}</td>
        </tr>
        <tr>
            <td><strong>Jabatan / Status PTKP</strong></td>
            <td>{{ $data['position'] }} &nbsp;|&nbsp; PTKP: <strong>{{ $data['ptkp_category'] }}</strong></td>
        </tr>
        <tr>
            <td><strong>Alamat Karyawan</strong></td>
            <td>{{ $data['address'] }}</td>
        </tr>
    </table>

    <div class="section-title">B. RINCIAN PENGHASILAN DAN PENGHITUNGAN PPh PASAL 21</div>
    <table class="data">
        <tr>
            <th width="6%" class="text-center">No</th>
            <th width="66%">Uraian</th>
            <th width="28%" class="text-right">Jumlah (IDR)</th>
        </tr>
        <tr>
            <td class="text-center">1</td>
            <td>Gaji / Tunjangan Tetap &amp; Variabel (setelah potongan absen/unpaid)</td>
            <td class="text-right">{{ $fmt($data['base_and_allowance']) }}</td>
        </tr>
        <tr>
            <td class="text-center">2</td>
            <td>Tunjangan PPh 21 (Gross-Up)</td>
            <td class="text-right">{{ $fmt($data['tax_allowance']) }}</td>
        </tr>
        <tr>
            <td class="text-center">3</td>
            <td>Premi Asuransi Dibayar Pemberi Kerja (JKK, JKM, BPJS Kes)</td>
            <td class="text-right">{{ $fmt($data['insurance_company']) }}</td>
        </tr>
        <tr>
            <td class="text-center">4</td>
            <td>Lembur / Penghasilan Tidak Teratur</td>
            <td class="text-right">{{ $fmt($data['overtime_pay']) }}</td>
        </tr>
        <tr>
            <td class="text-center">5</td>
            <td>Tantiem, Bonus, Gratifikasi, THR</td>
            <td class="text-right">{{ $fmt($data['thr_amount']) }}</td>
        </tr>
        <tr class="font-bold" style="background:#f9fafb;">
            <td class="text-center">6</td>
            <td>JUMLAH PENGHASILAN BRUTO (1 s.d. 5)</td>
            <td class="text-right">{{ $fmt($data['gross_total']) }}</td>
        </tr>
        <tr>
            <td class="text-center">7</td>
            <td>Biaya Jabatan (5% x Bruto, maks. Rp 500.000/bulan x {{ $data['months_count'] }} bulan)</td>
            <td class="text-right">{{ $fmt($data['job_expense']) }}</td>
        </tr>
        <tr>
            <td class="text-center">8</td>
            <td>Iuran Pensiun / JHT &amp; JP Dibayar Karyawan</td>
            <td class="text-right">{{ $fmt($data['pension_contributions']) }}</td>
        </tr>
        <tr class="font-bold" style="background:#f9fafb;">
            <td class="text-center">9</td>
            <td>JUMLAH PENGHASILAN NETO (6 - 7 - 8)</td>
            <td class="text-right">{{ $fmt($data['net_income']) }}</td>
        </tr>
        <tr>
            <td class="text-center">10</td>
            <td>Penghasilan Tidak Kena Pajak (PTKP - {{ $data['ptkp_category'] }})</td>
            <td class="text-right">{{ $fmt($data['ptkp_amount']) }}</td>
        </tr>
        <tr>
            <td class="text-center">11</td>
            <td>Penghasilan Kena Pajak (PKP, dibulatkan ke bawah ribuan)</td>
            <td class="text-right">{{ $fmt($data['pkp']) }}</td>
        </tr>
        <tr class="font-bold">
            <td class="text-center">12</td>
            <td>PPh Pasal 21 Terutang (Tarif Progresif Pasal 17)</td>
            <td class="text-right">{{ $fmt($data['annual_tax']) }}</td>
        </tr>
        <tr>
            <td class="text-center">13</td>
            <td>PPh Pasal 21 yang Telah Dipotong / Ditanggung Perusahaan</td>
            <td class="text-right">{{ $fmt($data['withheld_tax']) }}</td>
        </tr>
        <tr class="font-bold" style="background:#f9fafb;">
            <td class="text-center">14</td>
            <td>PPh Pasal 21 Kurang / (Lebih) Potong (12 - 13)</td>
            <td class="text-right">{{ $fmt($data['difference']) }}</td>
        </tr>
    </table>

    <table class="sign-box">
        <tr>
            <td width="60%" class="muted">
                Dokumen ini dihasilkan secara otomatis dari rekap payroll berstatus <em>released</em> tahun pajak {{ $year }}.
                Harap verifikasi kelengkapan NPWP/NIK dan PTKP sebelum pelaporan resmi melalui Coretax / e-Bupot DJP.
            </td>
            <td width="40%" class="text-center">
                <div>{{ $issued_date }}</div>
                <div style="margin-top:2px;">{{ $company['signer_position'] }}</div>
                <div style="height:48px;"></div>
                <div class="font-bold" style="text-decoration:underline;">{{ $company['signer_name'] }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
