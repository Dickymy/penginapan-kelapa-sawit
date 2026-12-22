@extends('layouts.public')

@section('title', ($booking->isPaid() || $booking->status === \App\Enums\BookingStatus::Confirmed ? 'Booking Terkonfirmasi' : 'Menunggu Pembayaran') . ' — Penginapan Kelapa Sawit')

@section('meta')
<meta name="robots" content="noindex, nofollow">
@endsection

@section('content')
@php
    use App\Enums\BookingStatus;
    $isPaidOrConfirmed = $booking->isPaid() || $booking->status === BookingStatus::Confirmed;
    $accessUrl = $rawToken
        ? route('booking.guest.detail', ['bookingCode' => $booking->booking_code, 'access' => $rawToken])
        : route('booking.guest.detail', $booking->booking_code);
@endphp

<div class="max-w-2xl mx-auto px-4 sm:px-6 py-6 sm:py-10">
    {{-- Progress Steps --}}
    <nav class="mb-6" aria-label="Tahapan Pemesanan">
        <p class="text-xs font-semibold uppercase tracking-wider text-primary-700 mb-2">
            {{ $isPaidOrConfirmed ? 'Langkah 4 dari 4 • Reservasi Terkonfirmasi' : 'Langkah 3 dari 4 • Konfirmasi Pesanan' }}
        </p>
        <div class="flex items-center gap-1.5">
            <div class="h-1.5 flex-1 rounded-full bg-primary-600"></div>
            <div class="h-1.5 flex-1 rounded-full bg-primary-600"></div>
            <div class="h-1.5 flex-1 rounded-full bg-primary-600"></div>
            <div class="h-1.5 flex-1 rounded-full {{ $isPaidOrConfirmed ? 'bg-primary-600' : 'bg-gray-200' }}"></div>
        </div>
        <ol class="hidden sm:flex justify-between text-xs text-gray-500 mt-2">
            <li class="text-gray-700 font-medium">1. Pilih Kamar</li>
            <li class="text-gray-700 font-medium">2. Data &amp; Ringkasan</li>
            <li class="{{ $isPaidOrConfirmed ? 'text-gray-700 font-medium' : 'text-primary-700 font-bold' }}" @if(!$isPaidOrConfirmed) aria-current="step" @endif>3. Konfirmasi</li>
            <li class="{{ $isPaidOrConfirmed ? 'text-primary-700 font-bold' : '' }}" @if($isPaidOrConfirmed) aria-current="step" @endif>4. Pembayaran</li>
        </ol>
    </nav>

    {{-- Status-Aware Header --}}
    <div class="text-center mb-6 sm:mb-8">
        @if($isPaidOrConfirmed)
            <div class="mx-auto w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mb-4">
                <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
            </div>
            <h1 class="font-display text-2xl sm:text-3xl font-semibold text-gray-900">Booking Terkonfirmasi!</h1>
            <p class="text-sm sm:text-base text-gray-600 mt-2 leading-relaxed">Reservasi Anda telah terkonfirmasi dan tidak memerlukan pembayaran lagi.</p>
        @else
            <div class="mx-auto w-16 h-16 bg-amber-100 rounded-full flex items-center justify-center mb-4">
                <svg class="w-8 h-8 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <h1 class="font-display text-2xl sm:text-3xl font-semibold text-gray-900">Pesanan Dibuat — Menunggu Pembayaran</h1>
            <p class="text-sm sm:text-base text-gray-600 mt-2 leading-relaxed">Kamar Anda diamankan sementara selama {{ config('booking.hold_minutes', 30) }} menit. Selesaikan pembayaran agar pesanan terkonfirmasi.</p>
        @endif
    </div>

    {{-- Booking Summary Card --}}
    <div class="bg-white rounded-2xl border border-gray-100 shadow-[0_8px_30px_rgb(0,0,0,0.04)] overflow-hidden mb-6">
        <div class="px-5 sm:px-6 py-4 border-b border-gray-100 flex items-center justify-between gap-3 flex-wrap">
            <div class="min-w-0">
                <p class="text-xs text-gray-500">Kode Booking</p>
                <p class="text-lg font-bold text-gray-900 font-mono break-all">{{ $booking->booking_code }}</p>
            </div>
            @if($isPaidOrConfirmed)
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800 shrink-0">
                    Terkonfirmasi
                </span>
            @else
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 shrink-0">
                    Menunggu Pembayaran
                </span>
            @endif
        </div>

        <div class="px-5 sm:px-6 py-5">
            <div class="grid grid-cols-2 gap-4 text-sm">
                <div class="min-w-0">
                    <p class="text-xs text-gray-500">Tipe Kamar</p>
                    <p class="font-semibold text-gray-900 break-words">{{ $booking->room_type_name_snapshot }}</p>
                </div>
                <div class="min-w-0">
                    <p class="text-xs text-gray-500">Tamu</p>
                    <p class="font-semibold text-gray-900 break-words">{{ $booking->guest_name }}</p>
                </div>
                <div class="min-w-0">
                    <p class="text-xs text-gray-500">Check-in</p>
                    <p class="font-semibold text-gray-900">{{ $booking->check_in->translatedFormat('d M Y') }}</p>
                </div>
                <div class="min-w-0">
                    <p class="text-xs text-gray-500">Check-out</p>
                    <p class="font-semibold text-gray-900">{{ $booking->check_out->translatedFormat('d M Y') }}</p>
                </div>
                <div class="min-w-0">
                    <p class="text-xs text-gray-500">Durasi</p>
                    <p class="font-semibold text-gray-900">{{ $booking->nights }} malam</p>
                </div>
                <div class="min-w-0">
                    <p class="text-xs text-gray-500">Jumlah Tamu</p>
                    <p class="font-semibold text-gray-900">{{ $booking->guest_count }} orang</p>
                </div>
            </div>

            @if($booking->addons && $booking->addons->count() > 0)
            <div class="flex items-center justify-between mt-4 pt-3 border-t border-gray-100 text-sm text-gray-700">
                <span>Layanan Tambahan ({{ $booking->addons->count() }} item)</span>
                <span class="font-semibold text-gray-900">+Rp{{ number_format($booking->addons->sum('subtotal'), 0, ',', '.') }}</span>
            </div>
            @endif

            @if($booking->promotion_discount > 0)
            <div class="flex items-center justify-between gap-2 mt-3 pt-3 border-t border-gray-100 text-sm text-green-700">
                <span class="flex items-center gap-1.5 font-medium min-w-0">
                    <svg class="w-4 h-4 text-green-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                    <span class="truncate">Diskon Promo ({{ $booking->promotion_code_snapshot }})</span>
                </span>
                <span class="font-bold text-green-700 shrink-0">-Rp{{ number_format($booking->promotion_discount, 0, ',', '.') }}</span>
            </div>
            @endif

            @if($booking->points_discount > 0)
            <div class="flex items-center justify-between gap-2 mt-3 pt-3 border-t border-gray-100 text-sm text-green-700">
                <span class="font-medium">Potongan Poin Loyalitas ({{ number_format($booking->points_redeemed, 0, ',', '.') }} poin)</span>
                <span class="font-bold text-green-700 shrink-0">-Rp{{ number_format($booking->points_discount, 0, ',', '.') }}</span>
            </div>
            @endif

            <div class="flex items-center justify-between mt-3 pt-3 border-t border-gray-100">
                <span class="text-sm font-semibold text-gray-700">Total Pembayaran</span>
                <span class="text-xl font-extrabold text-primary-700">{{ $booking->formatted_total }}</span>
            </div>
        </div>
    </div>

    {{-- Payment Deadline Warning (only if unpaid) --}}
    @if(!$isPaidOrConfirmed && $booking->payment_expires_at)
    <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 mb-6 flex items-start gap-3">
        <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <div class="min-w-0">
            <p class="text-sm font-semibold text-amber-900">Batas waktu pembayaran</p>
            <p class="text-sm font-bold text-amber-800 mt-0.5">{{ $booking->payment_expires_at->translatedFormat('d F Y, H:i') }} WITA</p>
            <p class="text-xs text-amber-800 mt-1 leading-relaxed">Pesanan akan otomatis kedaluwarsa jika pembayaran belum diterima hingga batas waktu tersebut.</p>
        </div>
    </div>
    @endif

    {{-- CTA Buttons --}}
    <div class="space-y-3 mb-8">
        @if(!$isPaidOrConfirmed)
        <a href="{{ route('booking.pay', $booking->booking_code) }}"
           class="w-full min-h-[48px] flex items-center justify-center px-6 py-3.5 bg-primary-600 text-white rounded-xl font-bold text-base hover:bg-primary-700 active:scale-[0.98] transition shadow-sm">
            Bayar Sekarang &bull; {{ $booking->formatted_total }}
        </a>
        @endif
        <a href="{{ $accessUrl }}"
           class="w-full min-h-[44px] flex items-center justify-center px-6 py-3 border border-gray-300 text-gray-700 rounded-xl font-semibold text-sm hover:bg-gray-50 active:scale-[0.98] transition">
            Lihat Detail Booking
        </a>
    </div>

    {{-- Save Access Link --}}
    @if($rawToken)
    <div class="bg-gray-50 border border-gray-200 rounded-2xl p-5" x-data="{ copied: false, accessUrl: @js($accessUrl) }">
        <h2 class="text-sm font-bold text-gray-900 mb-1.5">Simpan Tautan Akses Booking</h2>
        <p class="text-xs text-gray-600 mb-4 leading-relaxed">Gunakan tautan di bawah untuk membuka detail pesanan Anda kapan saja tanpa login.</p>

        <div class="flex gap-2.5">
            <button type="button"
                    @click="
                        window.pksCopyText(accessUrl).then((ok) => {
                            if (ok) {
                                copied = true;
                                setTimeout(() => copied = false, 2500);
                                $dispatch('toast', { type: 'success', message: 'Tautan booking berhasil disalin' });
                            } else {
                                $dispatch('toast', { type: 'error', message: 'Gagal menyalin otomatis. Silakan simpan halaman ini.' });
                            }
                        });
                    "
                    class="flex-1 min-h-[44px] inline-flex items-center justify-center px-4 py-2.5 text-sm font-semibold rounded-xl transition active:scale-[0.98] cursor-pointer"
                    :class="copied ? 'bg-green-100 text-green-800 border border-green-200' : 'bg-white border border-gray-300 text-gray-700 hover:bg-gray-50'">
                <svg x-show="!copied" class="w-4 h-4 mr-2 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"/></svg>
                <svg x-show="copied" x-cloak class="w-4 h-4 mr-2 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span x-text="copied ? 'Tautan Tersalin!' : 'Salin Tautan Booking'"></span>
            </button>

            @php
                $waShareUrl = \App\Support\WhatsApp::shareUrl('Booking saya di Penginapan Kelapa Sawit' . "\n" . 'Kode: ' . $booking->booking_code . "\n" . 'Link: ' . $accessUrl);
            @endphp
            @if($waShareUrl)
            <a href="{{ $waShareUrl }}" target="_blank" rel="noopener noreferrer"
               class="min-w-[48px] min-h-[44px] inline-flex items-center justify-center px-4 py-2.5 bg-green-600 text-white text-sm font-medium rounded-xl hover:bg-green-700 active:scale-[0.98] transition shrink-0"
               aria-label="Bagikan ke WhatsApp">
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/><path d="M12 0C5.373 0 0 5.373 0 12c0 2.625.846 5.059 2.284 7.034L.789 23.492l4.614-1.46A11.93 11.93 0 0012 24c6.627 0 12-5.373 12-12S18.627 0 12 0zm0 21.75c-2.115 0-4.107-.57-5.82-1.563l-.418-.248-4.327 1.37 1.394-4.212-.273-.433A9.708 9.708 0 012.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75z"/></svg>
            </a>
            @endif
        </div>

        <p class="text-xs text-gray-600 mt-3 leading-relaxed">
            Anda juga dapat mengecek pesanan lewat menu <strong>Booking Saya</strong> dengan kode booking dan nomor WhatsApp.
        </p>
    </div>
    @endif
</div>
@endsection
