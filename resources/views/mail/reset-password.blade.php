@extends('mail.layouts.base')

@section('content')
<p style="margin:0 0 14px 0;">Halo {{ $firstName ?? $userName }},</p>

<p style="margin:0 0 20px 0;">
    Kami menerima permintaan untuk mengatur ulang kata sandi akun Anda. Klik tombol di bawah ini untuk membuat kata sandi baru.
</p>

<p style="margin:0 0 18px 0;">
    <a href="{{ $url }}" class="cta-btn" style="display:inline-block;background-color:#15803d;color:#ffffff;text-decoration:none;font-size:14px;font-weight:600;padding:12px 22px;border-radius:7px;">
        Atur ulang kata sandi
    </a>
</p>

<p class="email-muted" style="margin:0 0 14px 0;font-size:13px;color:#4b5563;">
    Tautan ini berlaku selama <strong>{{ $expireMinutes }} menit</strong> dan hanya bisa dipakai sekali. Jika Anda tidak memintanya, abaikan saja email ini.
</p>

<p class="email-muted" style="margin:0;font-size:12px;color:#6b7280;word-break:break-all;">
    Jika tombol tidak terbuka, salin tautan ini ke browser Anda:<br />
    <a href="{{ $url }}" style="color:#15803d;">{{ $url }}</a>
</p>
@endsection
