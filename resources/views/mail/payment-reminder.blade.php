@extends('mail.layouts.base')

@section('content')
<p style="margin:0 0 14px 0;">Halo {{ $firstName }},</p>

<p style="margin:0 0 18px 0;">
    Pemesanan kamar Anda masih menunggu pembayaran.
    @if($remainingMinutes)
        Kamar akan ditahan sekitar <strong>{{ $remainingMinutes }} menit</strong> lagi{{ $expiresAtFormatted ? ' (hingga ' . $expiresAtFormatted . ')' : '' }}.
    @endif
</p>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="email-box" style="background-color:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;margin:0 0 22px 0;">
    <tr>
        <td style="padding:16px 18px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size:14px;line-height:1.5;">
                <tr>
                    <td class="email-muted" style="padding:4px 0;color:#6b7280;width:36%;">Kode booking</td>
                    <td class="email-text" style="padding:4px 0;color:#111827;font-weight:600;font-family:monospace;">{{ $booking->booking_code }}</td>
                </tr>
                <tr>
                    <td class="email-muted" style="padding:4px 0;color:#6b7280;">Kamar</td>
                    <td class="email-text" style="padding:4px 0;color:#111827;">{{ $booking->room_type_name_snapshot }} · {{ $booking->guest_count }} tamu</td>
                </tr>
                <tr>
                    <td class="email-muted" style="padding:4px 0;color:#6b7280;">Menginap</td>
                    <td class="email-text" style="padding:4px 0;color:#111827;">{{ $checkInFormatted }} – {{ $checkOutFormatted }} ({{ $booking->nights }} malam)</td>
                </tr>
                <tr>
                    <td class="email-muted" style="padding:6px 0 0 0;color:#6b7280;border-top:1px solid #e5e7eb;">Total tagihan</td>
                    <td class="email-text" style="padding:6px 0 0 0;color:#111827;font-weight:700;border-top:1px solid #e5e7eb;">{{ $booking->formatted_total }}</td>
                </tr>
            </table>
        </td>
    </tr>
</table>

<p style="margin:0 0 20px 0;">
    <a href="{{ $payUrl }}" class="cta-btn" style="display:inline-block;background-color:#15803d;color:#ffffff;text-decoration:none;font-size:14px;font-weight:600;padding:12px 22px;border-radius:7px;">
        Lanjutkan pembayaran
    </a>
</p>

<p class="email-muted" style="margin:0;font-size:13px;color:#6b7280;">
    Jika Anda tidak jadi memesan, cukup abaikan email ini. Pemesanan akan batal otomatis setelah batas waktu lewat.
</p>
@endsection
