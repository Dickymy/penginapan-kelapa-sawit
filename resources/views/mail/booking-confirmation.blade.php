@extends('mail.layouts.base')

@section('content')
<p style="margin:0 0 14px 0;">Halo {{ $firstName }},</p>

<p style="margin:0 0 18px 0;">
    Berikut rincian pesanan kamar Anda dengan kode <strong>{{ $booking->booking_code }}</strong>.
</p>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="email-box" style="background-color:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;margin:0 0 20px 0;">
    <tr>
        <td style="padding:14px 18px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size:14px;line-height:1.5;">
                <tr>
                    <td class="email-muted" style="padding:3px 0;color:#6b7280;width:36%;">Kamar</td>
                    <td class="email-text" style="padding:3px 0;color:#111827;">{{ $booking->room_type_name_snapshot }}</td>
                </tr>
                <tr>
                    <td class="email-muted" style="padding:3px 0;color:#6b7280;">Check-in</td>
                    <td class="email-text" style="padding:3px 0;color:#111827;">{{ $checkInFormatted }}</td>
                </tr>
                <tr>
                    <td class="email-muted" style="padding:3px 0;color:#6b7280;">Check-out</td>
                    <td class="email-text" style="padding:3px 0;color:#111827;">{{ $checkOutFormatted }}</td>
                </tr>
                <tr>
                    <td class="email-muted" style="padding:6px 0 0 0;color:#6b7280;border-top:1px solid #e5e7eb;">Total</td>
                    <td class="email-text" style="padding:6px 0 0 0;color:#111827;font-weight:700;border-top:1px solid #e5e7eb;">{{ $booking->formatted_total }}</td>
                </tr>
            </table>
        </td>
    </tr>
</table>

<p style="margin:0;">
    <a href="{{ $payUrl }}" class="cta-btn" style="display:inline-block;background-color:#15803d;color:#ffffff;text-decoration:none;font-size:14px;font-weight:600;padding:12px 22px;border-radius:7px;">
        Lanjutkan pembayaran
    </a>
</p>
@endsection
