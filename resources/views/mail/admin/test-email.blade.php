@php $isAdmin = true; @endphp
@extends('mail.layouts.base')

@section('content')
<p style="margin:0 0 14px 0;">
    Email percobaan ini berhasil dikirim dari sistem {{ $property['property_name'] }}.
</p>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="email-box" style="background-color:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;margin:0;">
    <tr>
        <td style="padding:14px 18px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size:14px;line-height:1.5;">
                <tr>
                    <td class="email-muted" style="padding:3px 0;color:#6b7280;width:36%;">Mailer aktif</td>
                    <td class="email-text" style="padding:3px 0;color:#111827;font-family:monospace;">{{ $mailer }}</td>
                </tr>
                <tr>
                    <td class="email-muted" style="padding:3px 0;color:#6b7280;">Alamat From</td>
                    <td class="email-text" style="padding:3px 0;color:#111827;font-family:monospace;">{{ $fromAddress }}</td>
                </tr>
                <tr>
                    <td class="email-muted" style="padding:3px 0;color:#6b7280;">Diminta oleh</td>
                    <td class="email-text" style="padding:3px 0;color:#111827;">{{ $requestedBy }}</td>
                </tr>
                <tr>
                    <td class="email-muted" style="padding:3px 0;color:#6b7280;">Waktu kirim</td>
                    <td class="email-text" style="padding:3px 0;color:#111827;">{{ $sentAtWita }}</td>
                </tr>
            </table>
        </td>
    </tr>
</table>
@endsection
