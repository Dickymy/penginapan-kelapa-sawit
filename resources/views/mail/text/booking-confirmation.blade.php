@extends('mail.layouts.text')

@section('content')
Halo {{ $firstName }},

Berikut rincian pesanan kamar Anda ({{ $booking->booking_code }}):

Kamar     : {{ $booking->room_type_name_snapshot }}
Check-in  : {{ $checkInFormatted }}
Check-out : {{ $checkOutFormatted }}
Total     : {{ $booking->formatted_total }}

Lanjutkan pembayaran:
{!! $payUrl !!}
@endsection
