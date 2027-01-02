<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset Kata Sandi HSS (Humi Self-service)</title>
</head>
<body style="margin:0;background:#f4f7f7;font-family:Arial,sans-serif;color:#16383b">
    <div style="max-width:560px;margin:0 auto;padding:32px 16px">
        <div style="border:1px solid #d8e3e3;border-radius:16px;background:#ffffff;padding:32px">
            <p style="margin:0 0 8px;font-size:14px;color:#527074">Humi - Easy HR Management</p>
            <h1 style="margin:0 0 16px;font-size:24px">Reset Kata Sandi HSS</h1>
            <p style="margin:0 0 20px;line-height:1.6">
                Halo {{ $recipientName }}, kami menerima permintaan untuk mengatur ulang kata sandi akun HSS (Humi Self-service) Anda.
            </p>

            @if ($employeeCode)
                <div style="border-radius:12px;background:#f1f7f7;padding:14px 18px;margin-bottom:20px">
                    <p style="margin:0 0 4px;font-size:13px;color:#527074">ID karyawan</p>
                    <p style="margin:0;font-size:18px;font-weight:700;color:#006069">{{ $employeeCode }}</p>
                </div>
            @endif

            <a href="{{ $resetUrl }}" style="display:inline-block;border-radius:10px;background:#006069;padding:13px 22px;color:#ffffff;text-decoration:none;font-weight:700">Reset Kata Sandi</a>

            <p style="margin:20px 0 8px;font-size:13px;line-height:1.6;color:#527074">
                Tautan ini berlaku selama {{ $expiresInMinutes }} menit. Jika tombol di atas tidak bisa diklik, salin dan buka tautan berikut di browser Anda:
            </p>
            <p style="margin:0 0 20px;font-size:12px;line-height:1.5;word-break:break-all;color:#006069">
                {{ $resetUrl }}
            </p>

            <p style="margin:0;font-size:13px;line-height:1.6;color:#527074">
                Jika Anda tidak meminta reset kata sandi, abaikan email ini. Kata sandi akun Anda tidak akan berubah.
            </p>
        </div>
    </div>
</body>
</html>
