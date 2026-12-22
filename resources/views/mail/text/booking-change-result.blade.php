@extends('mail.layouts.text')

@section('content')
Halo {{ $firstName }},

@if($isApproved)
{{ $isCancellation ? 'Pengajuan pembatalan' : 'Pengajuan perubahan' }} untuk booking {{ $bookingCode }} sudah kami setujui.
@if($priceDifference > 0 && $payUrl)

Terdapat selisih tambahan sebesar {{ $priceDifferenceFormatted }}. Perubahan baru aktif setelah selisih tagihan ini dilunasi.
Bayar selisih sekarang:
{!! $payUrl !!}
@elseif($priceDifference < 0)

Terdapat selisih pengembalian dana sebesar {{ $priceDifferenceFormatted }}. Tim kami akan memproses refund ke rekening Anda.
@else

Data pemesanan Anda sudah diperbarui di sistem kami.
@endif
@else
{{ $isCancellation ? 'Pengajuan pembatalan' : 'Pengajuan perubahan' }} untuk booking {{ $bookingCode }} belum dapat kami setujui.
@if($adminNotes)

Catatan dari penginapan:
{{ $adminNotes }}
@endif

Booking Anda tetap aktif dengan jadwal dan kamar semula.
@endif

Lihat detail booking:
{!! $detailUrl !!}
@endsection
