<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Kode Verifikasi Perubahan Email — PRISMA BPS Kabupaten Banjar</title>
</head>
<body style="margin:0;padding:24px;background:#f1f3f6;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;color:#0f172a;">
  <div style="max-width:520px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;padding:28px;">
    <div style="font-size:12px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;color:#005596;margin-bottom:8px;">
      PRISMA · BPS Kabupaten Banjar
    </div>
    <h1 style="margin:0 0 12px;font-size:20px;color:#003366;">Verifikasi Alamat Email Baru</h1>
    <p style="margin:0 0 16px;font-size:14px;line-height:1.6;color:#334155;">
      Halo <strong>{{ $recipientName }}</strong>, kami menerima permintaan perubahan alamat email akun PRISMA Anda ke alamat ini. Masukkan kode OTP 6 digit berikut pada halaman <strong>Pengaturan → Keamanan &amp; Sesi</strong>:
    </p>
    <div style="text-align:center;margin:22px 0;padding:16px;border-radius:10px;background:#f8fafc;border:1px dashed #cbd5e1;">
      <div style="font-family:'JetBrains Mono',Consolas,monospace;font-size:28px;font-weight:700;letter-spacing:0.3em;color:#003366;">
        {{ $otpCode }}
      </div>
      <div style="font-size:12px;color:#64748b;margin-top:6px;">
        Berlaku selama {{ $expiresMinutes }} menit · Jangan bagikan kode ini kepada siapa pun.
      </div>
    </div>
    <p style="margin:0;font-size:12.5px;line-height:1.55;color:#64748b;">
      Jika Anda tidak merasa mengajukan perubahan email, abaikan pesan ini — email akun Anda tidak akan berubah tanpa kode verifikasi di atas.
    </p>
  </div>
</body>
</html>
