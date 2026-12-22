@php $isAdmin = true; @endphp
@extends('mail.layouts.base')

@section('content')
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#fef2f2;border:1px solid #fecaca;border-radius:8px;margin:0 0 18px 0;">
    <tr>
        <td style="padding:12px 16px;font-size:14px;line-height:1.5;color:#991b1b;">
            <strong>Perlu tindakan admin:</strong> {{ $reasonLabel }}.
        </td>
    </tr>
</table>

<p style="margin:0 0 16px 0;">
    Pembayaran dari Midtrans tercatat lunas untuk booking yang statusnya sudah tidak aktif. Sistem menandai booking ini sebagai <strong>Perlu Perhatian</strong> agar Anda dapat memutuskan konfirmasi manual atau refund.
</p>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="email-box" style="background-color:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;margin:0 0 20px 0;">
    <tr>
        <td style="padding:14px 18px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size:14px;line-height:1.55;">
                <tr>
                    <td class="email-muted" style="padding:3px 0;color:#6b7280;width:36%;">Kode booking</td>
                    <td class="email-text" style="padding:3px 0;color:#111827;font-weight:600;font-family:monospace;">{{ $booking->booking_code }}</td>
                </tr>
                <tr>
                    <td class="email-muted" style="padding:3px 0;color:#6b7280;">Tamu</td>
                    <td class="email-text" style="padding:3px 0;color:#111827;">{{ $booking->guest_name }} ({{ $booking->guest_whatsapp ?? '-' }})</td>
                </tr>
                <tr>
                    <td class="email-muted" style="padding:3px 0;color:#6b7280;">Kamar & tanggal</td>
                    <td class="email-text" style="padding:3px 0;color:#111827;">{{ $booking->room_type_name_snapshot }} · {{ $checkInFormatted }} – {{ $checkOutFormatted }}</td>
                </tr>
                <tr>
                    <td class="email-muted" style="padding:3px 0;color:#6b7280;">Nominal masuk</td>
                    <td class="email-text" style="padding:3px 0;color:#111827;font-weight:700;">{{ $amountFormatted }}</td>
                </tr>
                <tr>
                    <td class="email-muted" style="padding:3px 0;color:#6b7280;">Waktu bayar</td>
                    <td class="email-text" style="padding:3px 0;color:#111827;">{{ $paidAtFormatted }}</td>
                </tr>
            </table>
        </td>
    </tr>
</table>

<p style="margin:0;">
    <a href="{{ $adminBookingUrl }}" class="cta-btn" style="display:inline-block;background-color:#b91c1c;color:#ffffff;text-decoration:none;font-size:14px;font-weight:600;padding:12px 22px;border-radius:7px;">
        Buka booking di panel admin
    </a>
</p>
@endsection
