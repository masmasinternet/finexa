@php
    $brand = (\App\Support\Themes::LIST[$company?->themeKey() ?? 'msa']['swatch'][0] ?? '#dc2626');
    $isReset = $purpose === 'reset';
    $isActivate = $purpose === 'activate';
@endphp
<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"></head>
<body style="margin:0;background:#f4f6f8;font-family:Segoe UI,Helvetica,Arial,sans-serif;color:#1f2937">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="padding:32px 12px"><tr><td align="center">
<table role="presentation" width="480" cellpadding="0" cellspacing="0" style="max-width:480px;background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 6px 24px rgba(15,23,42,.08)">
    <tr><td style="height:5px;background:{{ $brand }}"></td></tr>
    <tr><td style="padding:28px 32px 8px">
        <div style="font-size:13px;color:#6b7280">{{ $company?->name ?? \App\Support\AppInfo::NAME }}</div>
        <h1 style="margin:6px 0 0;font-size:20px;color:#111827">{{ $isActivate ? 'Aktivasi akun '.\App\Support\AppInfo::NAME.' Anda' : ($isReset ? 'Reset password akun Anda' : 'Verifikasi email pendaftaran') }}</h1>
    </td></tr>
    <tr><td style="padding:8px 32px 0;font-size:14px;line-height:1.6;color:#374151">
        @if($isActivate)
            Akun {{ \App\Support\AppInfo::NAME }} untuk email ini sudah dibuatkan oleh admin. Aktifkan akun dengan melengkapi data dan membuat password, memakai tombol atau kode di bawah.
        @else
        {{ $isReset ? 'Kami menerima permintaan untuk mengatur ulang password akun '.\App\Support\AppInfo::NAME.' Anda.' : 'Gunakan kode berikut untuk menyelesaikan pendaftaran akun '.\App\Support\AppInfo::NAME.' Anda.' }}
        @endif
    </td></tr>
    @if($link)
    <tr><td align="center" style="padding:22px 32px 0">
        <a href="{{ $link }}" style="display:inline-block;padding:12px 28px;border-radius:10px;background:{{ $brand }};color:#ffffff;font-weight:600;font-size:14px;text-decoration:none">{{ $isActivate ? 'Aktivasi akun' : 'Lanjutkan' }}</a>
        <div style="margin-top:10px;font-size:12px;color:#6b7280">atau masukkan kode berikut di halaman aktivasi:</div>
    </td></tr>
    @endif
    <tr><td align="center" style="padding:24px 32px">
        <div style="display:inline-block;padding:14px 28px;border-radius:12px;background:#f8fafc;border:1px solid #e5e7eb;font-size:32px;letter-spacing:10px;font-weight:700;color:{{ $brand }};font-family:Consolas,Menlo,monospace">{{ $code }}</div>
        <div style="margin-top:10px;font-size:12px;color:#6b7280">Berlaku {{ \App\Support\EmailCode::ttlLabel($purpose) }} dan hanya bisa dipakai sekali.</div>
    </td></tr>
    <tr><td style="padding:0 32px 28px;font-size:12px;line-height:1.6;color:#6b7280">
        Jangan berikan kode ini kepada siapa pun, termasuk yang mengaku dari tim IT. Bila Anda tidak merasa meminta kode ini, abaikan email ini; akun Anda tetap aman.
    </td></tr>
    <tr><td style="padding:14px 32px;background:#f9fafb;font-size:11px;color:#9ca3af">© {{ date('Y') }} {{ $company?->name }} · {{ \App\Support\AppInfo::NAME }} {{ \App\Support\AppInfo::TAGLINE }}</td></tr>
</table>
</td></tr></table>
</body></html>
