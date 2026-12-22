@extends('mail.layouts.text')

@section('content')
Halo {{ $firstName }},

Pemesanan kamar Anda masih menunggu pembayaran.@if($remainingMinutes) Kamar akan ditahan sekitar {{ $remainingMinutes }} menit lagi{{ $expiresAtFormatted ? ' (hingga ' . $expiresAtFormatted . ')' : '' }}.@endif

Kode booking : {{ $booking->booking_code }}
Kamar        : {{ $booking->room_type_name_snapshot }} ({{ $booking->guest_count }} tamu)
Menginap     : {{ $checkInFormatted }} – {{ $checkOutFormatted }} ({{ $booking->nights }} malam)
Total        : {{ $booking->formatted_total }}

Lanjutkan pembayaran:
{!! $payUrl !!}

Jika Anda tidak jadi memesan, cukup abaikan email ini. Pemesanan akan batal otomatis setelah batas waktu lewat.
@endsection
