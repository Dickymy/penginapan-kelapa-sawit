@extends('mail.layouts.base')

@section('content')
<p style="margin:0 0 14px 0;">Halo {{ $firstName }},</p>

<p style="margin:0 0 18px 0;">
    Pengingat singkat bahwa jadwal menginap Anda dimulai besok, <strong>{{ $checkInFormatted }}</strong>. Kamar <strong>{{ $booking->room_type_name_snapshot }}</strong> sudah kami siapkan.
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
                    <td class="email-muted" style="padding:3px 0;color:#6b7280;">Check-in</td>
                    <td class="email-text" style="padding:3px 0;color:#111827;">{{ $checkInFormatted }} ({{ $property['check_in_phrase'] }})</td>
                </tr>
                <tr>
                    <td class="email-muted" style="padding:3px 0;color:#6b7280;">Check-out</td>
                    <td class="email-text" style="padding:3px 0;color:#111827;">{{ $checkOutFormatted }} ({{ $property['check_out_phrase'] }})</td>
                </tr>
                <tr>
                    <td class="email-muted" style="padding:3px 0;color:#6b7280;vertical-align:top;">Alamat</td>
                    <td class="email-text" style="padding:3px 0;color:#111827;">{{ $property['address'] }}</td>
                </tr>
            </table>
        </td>
    </tr>
</table>

<p style="margin:0 0 16px 0;">
    @if(! empty($property['map_url']))
        <a href="{{ $property['map_url'] }}" class="cta-btn" style="display:inline-block;background-color:#15803d;color:#ffffff;text-decoration:none;font-size:14px;font-weight:600;padding:12px 22px;border-radius:7px;">
            Buka petunjuk arah
        </a>
    @else
        <a href="{{ $detailUrl }}" class="cta-btn" style="display:inline-block;background-color:#15803d;color:#ffffff;text-decoration:none;font-size:14px;font-weight:600;padding:12px 22px;border-radius:7px;">
            Lihat detail booking
        </a>
    @endif
</p>

<p style="margin:0;font-size:14px;color:#374151;" class="email-text">
    Jika Anda akan tiba malam hari atau ada permintaan khusus, cukup balas email ini atau hubungi kami lewat WhatsApp. Semoga perjalanan Anda lancar!
</p>
@endsection
