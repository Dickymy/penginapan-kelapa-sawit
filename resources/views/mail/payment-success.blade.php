@extends('mail.layouts.base')

@section('content')
<p style="margin:0 0 14px 0;">Halo {{ $firstName }},</p>

<p style="margin:0 0 18px 0;">
    Pembayaran Anda sudah masuk dan kamar sudah kami amankan.
</p>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="email-box" style="background-color:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;margin:0 0 20px 0;">
    <tr>
        <td style="padding:16px 18px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size:14px;line-height:1.55;">
                <tr>
                    <td class="email-muted" style="padding:4px 0;color:#6b7280;width:36%;">Kode booking</td>
                    <td class="email-text" style="padding:4px 0;color:#111827;font-weight:600;font-family:monospace;">{{ $booking->booking_code }}</td>
                </tr>
                <tr>
                    <td class="email-muted" style="padding:4px 0;color:#6b7280;">Kamar</td>
                    <td class="email-text" style="padding:4px 0;color:#111827;font-weight:500;">{{ $booking->room_type_name_snapshot }} · {{ $booking->guest_count }} tamu</td>
                </tr>
                <tr>
                    <td class="email-muted" style="padding:4px 0;color:#6b7280;">Check-in</td>
                    <td class="email-text" style="padding:4px 0;color:#111827;">{{ $checkInFormatted }} ({{ $property['check_in_phrase'] }})</td>
                </tr>
                <tr>
                    <td class="email-muted" style="padding:4px 0;color:#6b7280;">Check-out</td>
                    <td class="email-text" style="padding:4px 0;color:#111827;">{{ $checkOutFormatted }} ({{ $property['check_out_phrase'] }})</td>
                </tr>
                <tr>
                    <td class="email-muted" style="padding:4px 0;color:#6b7280;">Durasi</td>
                    <td class="email-text" style="padding:4px 0;color:#111827;">{{ $booking->nights }} malam</td>
                </tr>
                <tr>
                    <td class="email-muted" style="padding:8px 0 0 0;color:#6b7280;border-top:1px solid #e5e7eb;">Total dibayar</td>
                    <td class="email-text" style="padding:8px 0 0 0;color:#15803d;font-weight:700;border-top:1px solid #e5e7eb;">{{ $booking->formatted_total }} (Lunas)</td>
                </tr>
            </table>
        </td>
    </tr>
</table>

<p style="margin:0 0 12px 0;">
    <a href="{{ $detailUrl }}" class="cta-btn" style="display:inline-block;background-color:#15803d;color:#ffffff;text-decoration:none;font-size:14px;font-weight:600;padding:12px 22px;border-radius:7px;">
        Lihat detail booking
    </a>
</p>

<p class="email-muted" style="margin:0 0 18px 0;font-size:13px;color:#4b5563;">
    Perlu bukti pembayaran? <a href="{{ $invoiceUrl }}" style="color:#15803d;text-decoration:underline;font-weight:500;">Unduh invoice (PDF)</a>
</p>

<p style="margin:0;font-size:14px;color:#374151;" class="email-text">
    Lokasi kami di {{ $property['address'] }}.@if(! empty($property['map_url'])) Anda bisa membuka <a href="{{ $property['map_url'] }}" style="color:#15803d;">peta lokasi di sini</a>.@endif
    Kalau rencana berubah atau Anda akan tiba malam hari, kabari kami lewat WhatsApp, ya.
</p>
@endsection
