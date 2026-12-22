@extends('mail.layouts.base')

@section('content')
<p style="margin:0 0 14px 0;">Halo {{ $firstName }},</p>

<p style="margin:0 0 18px 0;">
    Booking <strong>{{ $booking->booking_code }}</strong> sudah dibatalkan.
</p>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="email-box" style="background-color:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;margin:0 0 18px 0;">
    <tr>
        <td style="padding:14px 18px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size:14px;line-height:1.5;">
                <tr>
                    <td class="email-muted" style="padding:3px 0;color:#6b7280;width:36%;">Kamar</td>
                    <td class="email-text" style="padding:3px 0;color:#111827;">{{ $booking->room_type_name_snapshot }}</td>
                </tr>
                <tr>
                    <td class="email-muted" style="padding:3px 0;color:#6b7280;">Jadwal semula</td>
                    <td class="email-text" style="padding:3px 0;color:#111827;">{{ $checkInFormatted }} – {{ $checkOutFormatted }}</td>
                </tr>
                <tr>
                    <td class="email-muted" style="padding:3px 0;color:#6b7280;">Total</td>
                    <td class="email-text" style="padding:3px 0;color:#111827;">{{ $booking->formatted_total }}</td>
                </tr>
            </table>
        </td>
    </tr>
</table>

@if($wasPaid)
<p style="margin:0 0 16px 0;">
    Karena pembayaran sudah sempat diterima, tim kami akan menindaklanjuti pengembalian dana sesuai kebijakan pembatalan. Silakan hubungi kami lewat WhatsApp jika belum menerima kabar atau perlu mengirimkan nomor rekening tujuan.
</p>
@endif

<p style="margin:0 0 18px 0;">
    Jika suatu saat Anda ingin mengatur ulang jadwal menginap, Anda bisa langsung memilih tanggal baru di website kami.
</p>

<p style="margin:0;">
    <a href="{{ $roomsUrl }}" class="cta-btn" style="display:inline-block;background-color:#15803d;color:#ffffff;text-decoration:none;font-size:14px;font-weight:600;padding:11px 20px;border-radius:7px;">
        Lihat kamar tersedia
    </a>
</p>
@endsection
