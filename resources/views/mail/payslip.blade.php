<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Slip Gaji {{ $periodLabel }}</title>
</head>
<body style="margin:0;background:#f4f7f7;font-family:Arial,sans-serif;color:#16383b">
    <div style="max-width:560px;margin:0 auto;padding:32px 16px">
        <div style="border:1px solid #d8e3e3;border-radius:16px;background:#ffffff;padding:32px">
            <p style="margin:0 0 8px;font-size:14px;color:#527074">{{ $companyName }}</p>
            <h2 style="margin:0 0 16px;font-size:22px;color:#0f172a">Slip Gaji Periode {{ $periodLabel }}</h2>
            <p style="margin:0 0 12px;line-height:1.6">Halo {{ $employeeName }},</p>
            <p style="margin:0 0 16px;line-height:1.6">
                Terlampir adalah dokumen slip gaji Anda untuk periode <strong>{{ $periodLabel }}</strong> dari <strong>{{ $companyName }}</strong>.
            </p>
            <div style="border-radius:12px;background:#f8fafc;border:1px solid #e2e8f0;padding:16px;margin:0 0 16px">
                <p style="margin:0;line-height:1.6;font-size:14px">
                    Mohon untuk menjaga kerahasiaan dokumen ini. Apabila terdapat pertanyaan terkait rincian gaji atau potongan, silakan hubungi tim HR atau Management.
                </p>
            </div>
            <p style="margin:0 0 20px">
                <a href="{{ url('/portal/payroll') }}" style="display:inline-block;border-radius:8px;background:#006069;color:#ffffff;padding:10px 18px;text-decoration:none;font-weight:600">Lihat Slip Gaji di HSS</a>
            </p>
            <p style="margin:0;font-size:13px;color:#527074">{{ $companyName }}</p>
        </div>
    </div>
</body>
</html>
