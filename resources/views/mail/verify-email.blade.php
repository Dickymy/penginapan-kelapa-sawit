@extends('mail.layout')

@section('content')
<h2>Halo {{ $userName }},</h2>
<p>Terima kasih telah mendaftar di Penginapan Kelapa Sawit. Klik tombol di bawah ini untuk memverifikasi alamat email Anda:</p>

<p style="text-align: center; margin: 28px 0;">
    <a href="{{ $url }}" class="button" style="display: inline-block; background-color: #059669; color: #ffffff; text-decoration: none; padding: 12px 24px; border-radius: 6px; font-weight: bold;">
        Verifikasi Email Saya
    </a>
</p>

<p>Jika Anda tidak membuat akun di Penginapan Kelapa Sawit, abaikan email ini.</p>

<hr style="border: none; border-top: 1px solid #e5e7eb; margin: 24px 0;">
<p style="font-size: 13px; color: #6b7280; word-break: break-all;">
    Jika tombol di atas tidak berfungsi, salin dan tempel tautan berikut ke browser Anda:<br>
    <a href="{{ $url }}" style="color: #059669;">{{ $url }}</a>
</p>
@endsection
