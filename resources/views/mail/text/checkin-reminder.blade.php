@extends('mail.layouts.text')

@section('content')
Halo {{ $firstName }},

Pengingat singkat bahwa jadwal menginap Anda dimulai besok, {{ $checkInFormatted }}. Kamar {{ $booking->room_type_name_snapshot }} sudah kami siapkan.

Kode booking : {{ $booking->booking_code }}
Check-in     : {{ $checkInFormatted }} ({{ $property['check_in_phrase'] }})
Check-out    : {{ $checkOutFormatted }} ({{ $property['check_out_phrase'] }})
Alamat       : {{ $property['address'] }}

Detail booking:
{!! $detailUrl !!}

Jika Anda akan tiba malam hari atau ada permintaan khusus, balas email ini atau kabari kami lewat WhatsApp. Semoga perjalanan Anda lancar!
@endsection
