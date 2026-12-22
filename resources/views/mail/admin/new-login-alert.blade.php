@php $isAdmin = true; @endphp
@extends('mail.layouts.base')

@section('content')
<p style="margin:0 0 14px 0;">Halo {{ $firstName }},</p>

<p style="margin:0 0 16px 0;">
    Akun admin Anda baru saja masuk dari alamat IP baru. Jika ini Anda, tidak ada tindakan yang diperlukan.
</p>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#fefce8;border:1px solid #fde68a;border-radius:8px;margin:0 0 18px 0;">
    <tr>
        <td style="padding:14px 18px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size:14px;line-height:1.5;">
                <tr>
                    <td style="padding:3px 0;color:#78350f;width:30%;">Waktu</td>
                    <td style="padding:3px 0;color:#111827;font-weight:600;">{{ $loginTimeWita }}</td>
                </tr>
                <tr>
                    <td style="padding:3px 0;color:#78350f;">Alamat IP</td>
                    <td style="padding:3px 0;color:#111827;font-family:monospace;">{{ $ipAddress }}</td>
                </tr>
                <tr>
                    <td style="padding:3px 0;color:#78350f;vertical-align:top;">Perangkat</td>
                    <td style="padding:3px 0;color:#111827;word-break:break-word;">{{ $userAgent }}</td>
                </tr>
            </table>
        </td>
    </tr>
</table>

<p style="margin:0 0 18px 0;">
    Jika Anda tidak mengenali login ini, segera ganti kata sandi dan perbarui 2FA di menu Keamanan Akun.
</p>

<p style="margin:0;">
    <a href="{{ $securityUrl }}" class="cta-btn" style="display:inline-block;background-color:#15803d;color:#ffffff;text-decoration:none;font-size:14px;font-weight:600;padding:11px 20px;border-radius:7px;">
        Buka Keamanan Akun
    </a>
</p>
@endsection
