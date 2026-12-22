@php $isAdmin = true; @endphp
@extends('mail.layouts.text')

@section('content')
PERLU TINDAKAN ADMIN: {{ $reasonLabel }}

Pembayaran Midtrans tercatat lunas untuk booking yang sudah tidak aktif. Silakan cek ketersediaan kamar untuk konfirmasi manual atau proses refund.

Kode booking  : {{ $booking->booking_code }}
Tamu          : {{ $booking->guest_name }} ({{ $booking->guest_whatsapp ?? '-' }})
Kamar         : {{ $booking->room_type_name_snapshot }}
Tanggal       : {{ $checkInFormatted }} – {{ $checkOutFormatted }}
Nominal masuk : {{ $amountFormatted }}
Waktu bayar   : {{ $paidAtFormatted }}

Buka di panel admin:
{!! $adminBookingUrl !!}
@endsection
