<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $statusLabel }}</title>
</head>
<body style="margin:0;background:#f4f7f7;font-family:Arial,sans-serif;color:#16383b">
    <div style="max-width:560px;margin:0 auto;padding:32px 16px">
        <div style="border:1px solid #d8e3e3;border-radius:16px;background:#ffffff;padding:32px">
            <p style="margin:0 0 8px;font-size:14px;color:#527074">{{ $companyName ?: 'Humi HRIS' }}</p>
            <h2 style="margin:0 0 16px;font-size:22px;color:#0f172a">{{ $statusLabel }}</h2>
            <p style="margin:0 0 12px;line-height:1.6">Halo {{ $employeeName }},</p>
            <p style="margin:0 0 16px;line-height:1.6">Berikut pembaruan pengajuan Anda:</p>
            <div style="border-radius:12px;background:#f8fafc;border:1px solid #e2e8f0;padding:16px;margin:0 0 16px">
                <p style="margin:0;line-height:1.6">
                    <strong>Jenis:</strong> {{ $requestType }}<br>
                    <strong>Nomor:</strong> #{{ $requestId }}
                </p>
            </div>
            @if ($event === 'submitted')
                <p style="margin:0 0 16px;line-height:1.6">Pengajuan Anda sudah terkirim dan menunggu persetujuan.</p>
            @elseif ($event === 'approved')
                <p style="margin:0 0 16px;line-height:1.6">Pengajuan Anda telah disetujui.</p>
            @elseif ($event === 'advanced')
                <p style="margin:0 0 16px;line-height:1.6">Pengajuan Anda disetujui pada tahap {{ $stage }} dan masih menunggu persetujuan tahap berikutnya. Ini belum merupakan persetujuan final.</p>
            @else
                <p style="margin:0 0 12px;line-height:1.6">Pengajuan Anda ditolak.</p>
                @if ($reason)
                    <p style="margin:0 0 16px;line-height:1.6"><strong>Alasan:</strong> {{ $reason }}</p>
                @endif
            @endif
            <p style="margin:0 0 20px">
                <a href="{{ url('/portal') }}" style="display:inline-block;border-radius:8px;background:#006069;color:#ffffff;padding:10px 18px;text-decoration:none;font-weight:600">Lihat pengajuan di Portal Karyawan</a>
            </p>
            <p style="margin:0;font-size:13px;color:#527074">{{ $companyName ?: 'Humi HRIS' }}</p>
        </div>
    </div>
</body>
</html>
