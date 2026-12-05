@extends('layouts.public')

@section('title', 'Status Pembayaran — ' . $booking->booking_code)

@section('meta')
<meta name="robots" content="noindex, nofollow">
@endsection

@section('head')
<style>@view-transition { navigation: none; }</style>
@endsection

@section('content')
@php
    use App\Enums\BookingStatus;
    use App\Enums\PaymentStatus;

    $isPaid = $booking->isPaid() || $booking->status === BookingStatus::Confirmed;
    $isPendingVerify = !$isPaid && $booking->payment_status === PaymentStatus::Pending;
    $canRetryPay = !$isPaid && $booking->status === BookingStatus::PendingPayment && $booking->is_hold_active;
@endphp

<div class="max-w-2xl mx-auto px-4 sm:px-6 py-8 sm:py-12 text-center">
    @if($isPaid)
        <div class="mx-auto w-16 h-16 rounded-full bg-green-100 flex items-center justify-center mb-4">
            <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
        </div>
        <h1 class="font-display text-2xl sm:text-3xl font-semibold text-gray-900 mb-2">Pembayaran Berhasil!</h1>
        <p class="text-sm sm:text-base text-gray-600 mb-6 leading-relaxed">
            Terima kasih. Pembayaran Anda telah diverifikasi dan kamar Anda resmi dikonfirmasi.
        </p>
    @elseif($isPendingVerify)
        <div class="mx-auto w-16 h-16 rounded-full bg-blue-100 flex items-center justify-center mb-4">
            <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <h1 class="font-display text-2xl sm:text-3xl font-semibold text-gray-900 mb-2">Pembayaran Sedang Diproses</h1>
        <p class="text-sm sm:text-base text-gray-600 mb-6 leading-relaxed">
            Jika Anda memilih transfer bank atau QRIS, selesaikan pembayaran sesuai instruksi. Status booking diperbarui otomatis setelah pembayaran diterima.
        </p>
    @else
        <div class="mx-auto w-16 h-16 rounded-full bg-amber-100 flex items-center justify-center mb-4">
            <svg class="w-8 h-8 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z"/>
            </svg>
        </div>
        <h1 class="font-display text-2xl sm:text-3xl font-semibold text-gray-900 mb-2">Pembayaran Belum Selesai</h1>
        <p class="text-sm sm:text-base text-gray-600 mb-6 leading-relaxed">
            Pembayaran belum tercatat selesai. Silakan lanjutkan pembayaran sebelum batas waktu atau periksa detail pesanan Anda.
        </p>
    @endif

    <div class="bg-white border border-gray-100 rounded-2xl p-5 sm:p-6 mb-6 text-left shadow-[0_8px_30px_rgb(0,0,0,0.04)]">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
            <div class="min-w-0">
                <span class="text-xs text-gray-500 block">Kode Booking</span>
                <p class="font-bold text-gray-900 font-mono mt-0.5 break-all">{{ $booking->booking_code }}</p>
            </div>
            <div class="min-w-0">
                <span class="text-xs text-gray-500 block">Total</span>
                <p class="font-extrabold text-primary-700 text-lg mt-0.5">{{ $booking->formatted_total }}</p>
            </div>
            <div class="min-w-0">
                <span class="text-xs text-gray-500 block mb-1">Status Booking</span>
                <x-status-badge :status="$booking->status" />
            </div>
            <div class="min-w-0">
                <span class="text-xs text-gray-500 block mb-1">Status Pembayaran</span>
                <x-status-badge :status="$booking->payment_status" />
            </div>
        </div>
    </div>

    <div class="flex flex-col sm:flex-row gap-3 justify-center">
        @if($isPaid)
            <a href="{{ route('booking.invoice', $booking->booking_code) }}"
               download="invoice-{{ $booking->booking_code }}.pdf"
               class="inline-flex items-center justify-center min-h-[44px] bg-primary-600 text-white px-6 py-3 rounded-xl text-sm font-bold hover:bg-primary-700 active:scale-[0.98] transition shadow-sm">
                Unduh Invoice (PDF)
            </a>
        @elseif($canRetryPay)
            <a href="{{ route('booking.pay', $booking->booking_code) }}"
               class="inline-flex items-center justify-center min-h-[44px] bg-primary-600 text-white px-6 py-3 rounded-xl text-sm font-bold hover:bg-primary-700 active:scale-[0.98] transition shadow-sm">
                Lanjutkan Pembayaran
            </a>
        @endif
        <a href="{{ route('booking.guest.detail', $booking->booking_code) }}"
           class="inline-flex items-center justify-center min-h-[44px] {{ $isPaid || $canRetryPay ? 'bg-white border border-gray-300 text-gray-700 hover:bg-gray-50' : 'bg-primary-600 text-white hover:bg-primary-700 shadow-sm' }} px-6 py-3 rounded-xl text-sm font-bold active:scale-[0.98] transition">
            Lihat Detail Booking
        </a>
        <a href="{{ route('home') }}"
           class="inline-flex items-center justify-center min-h-[44px] bg-white border border-gray-300 text-gray-700 px-6 py-3 rounded-xl text-sm font-semibold hover:bg-gray-50 active:scale-[0.98] transition">
            Kembali ke Beranda
        </a>
    </div>
</div>
@endsection
