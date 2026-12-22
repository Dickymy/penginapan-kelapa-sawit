@extends('mail.layouts.text')

@section('content')
Halo {{ $firstName }},

Pembayaran Anda sudah masuk dan kamar sudah kami amankan.

Kode booking : {{ $booking->booking_code }}
Kamar        : {{ $booking->room_type_name_snapshot }} ({{ $booking->guest_count }} tamu)
Check-in     : {{ $checkInFormatted }} ({{ $property['check_in_phrase'] }})
Check-out    : {{ $checkOutFormatted }} ({{ $property['check_out_phrase'] }})
Durasi       : {{ $booking->nights }} malam
Total        : {{ $booking->formatted_total }} (Lunas)

Lihat detail booking:
{!! $detailUrl !!}

Unduh invoice (PDF):
{!! $invoiceUrl !!}

Lokasi: {{ $property['address'] }}
Kalau rencana berubah atau Anda akan tiba malam hari, kabari kami lewat WhatsApp, ya.
@endsection
