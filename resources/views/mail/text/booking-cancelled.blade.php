@extends('mail.layouts.text')

@section('content')
Halo {{ $firstName }},

Booking {{ $booking->booking_code }} sudah dibatalkan.

Kamar         : {{ $booking->room_type_name_snapshot }}
Jadwal semula : {{ $checkInFormatted }} – {{ $checkOutFormatted }}
Total         : {{ $booking->formatted_total }}
@if($wasPaid)

Karena pembayaran sudah sempat diterima, tim kami akan menindaklanjuti pengembalian dana sesuai kebijakan pembatalan. Hubungi kami lewat WhatsApp bila perlu bantuan atau konfirmasi rekening tujuan.
@endif

Jika ingin mengatur ulang jadwal menginap, Anda bisa melihat kamar tersedia di:
{!! $roomsUrl !!}
@endsection
