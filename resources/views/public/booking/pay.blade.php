@extends('layouts.public')

@section('title', 'Pembayaran — ' . $booking->booking_code)

@section('meta')
<meta name="robots" content="noindex, nofollow">
@endsection

@section('head')
<style>@view-transition { navigation: none; }</style>
@endsection

@section('content')
<div class="max-w-2xl mx-auto px-4 sm:px-6 py-6 sm:py-10" x-data="paymentPage()" @pageshow.window="loading = false">
    {{-- Progress Steps --}}
    <nav class="mb-6" aria-label="Tahapan Pemesanan">
        <p class="text-xs font-semibold uppercase tracking-wider text-primary-700 mb-2">Langkah 4 dari 4 &bull; Pembayaran</p>
        <div class="flex items-center gap-1.5">
            <div class="h-1.5 flex-1 rounded-full bg-primary-600"></div>
            <div class="h-1.5 flex-1 rounded-full bg-primary-600"></div>
            <div class="h-1.5 flex-1 rounded-full bg-primary-600"></div>
            <div class="h-1.5 flex-1 rounded-full bg-primary-600"></div>
        </div>
        <ol class="hidden sm:flex justify-between text-xs text-gray-500 mt-2">
            <li class="text-gray-700 font-medium">1. Pilih Kamar</li>
            <li class="text-gray-700 font-medium">2. Data &amp; Ringkasan</li>
            <li class="text-gray-700 font-medium">3. Konfirmasi</li>
            <li class="text-primary-700 font-bold" aria-current="step">4. Pembayaran</li>
        </ol>
    </nav>

    <h1 class="font-display text-2xl sm:text-3xl font-semibold text-gray-900 mb-5">Pembayaran</h1>

    {{-- Sandbox Indicator --}}
    @if(!config('midtrans.is_production'))
    <div class="bg-orange-50 border border-orange-200 rounded-2xl p-4 mb-5">
        <div class="flex items-start gap-2.5">
            <svg class="w-5 h-5 text-orange-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z"/>
            </svg>
            <p class="text-sm font-medium text-orange-800">
                Mode Uji Coba: Jangan gunakan uang asli.
            </p>
        </div>
    </div>
    @endif

    {{-- Countdown --}}
    @if($booking->payment_expires_at)
    <div x-show="!expired" class="bg-amber-50 border border-amber-200 rounded-2xl p-4 mb-5">
        <div class="flex items-center gap-2.5">
            <svg class="w-5 h-5 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <p class="text-sm text-amber-900">
                Selesaikan pembayaran dalam <span class="font-bold font-mono" x-text="countdown">--:--</span>
                <span class="text-xs text-amber-800 block sm:inline sm:ml-1">(hingga {{ $booking->payment_expires_at->translatedFormat('H:i') }} WITA)</span>
            </p>
        </div>
    </div>
    <div x-show="expired" x-cloak class="bg-red-50 border border-red-200 rounded-2xl p-4 mb-5">
        <p class="text-sm font-semibold text-red-800">Batas waktu pembayaran telah berakhir.</p>
        <p class="text-xs text-red-700 mt-1">Silakan buat pemesanan baru untuk memeriksa ketersediaan kamar terbaru.</p>
    </div>
    @endif

    {{-- Payment Error Inline --}}
    <div x-show="payError" x-cloak role="alert" class="bg-red-50 border border-red-200 rounded-2xl p-4 mb-5 text-sm text-red-800" x-text="payError"></div>

    {{-- Summary Card --}}
    <div class="bg-white border border-gray-100 rounded-2xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] p-5 sm:p-6 mb-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
            <div class="min-w-0">
                <span class="text-xs text-gray-500">Kode Booking</span>
                <p class="font-bold text-gray-900 font-mono mt-0.5 break-all">{{ $booking->booking_code }}</p>
            </div>
            <div class="min-w-0">
                <span class="text-xs text-gray-500">Total Pembayaran</span>
                <p class="font-extrabold text-primary-700 text-xl mt-0.5">Rp{{ number_format($payment->gross_amount, 0, ',', '.') }}</p>
            </div>
            <div class="min-w-0">
                <span class="text-xs text-gray-500">Tipe Kamar</span>
                <p class="font-semibold text-gray-900 mt-0.5 break-words">{{ $booking->room_type_name_snapshot }}</p>
            </div>
            <div class="min-w-0">
                <span class="text-xs text-gray-500">Tanggal Menginap</span>
                <p class="font-semibold text-gray-900 mt-0.5">{{ $booking->check_in->translatedFormat('d M Y') }} &ndash; {{ $booking->check_out->translatedFormat('d M Y') }}</p>
            </div>
        </div>
    </div>

    <div class="text-center space-y-4">
        <div x-show="!expired">
            <button type="button" @click="pay()" :disabled="loading || expired"
                    class="w-full sm:w-auto min-h-[48px] inline-flex items-center justify-center bg-primary-600 text-white px-8 py-3.5 rounded-xl font-bold text-base hover:bg-primary-700 active:scale-[0.98] transition shadow-sm disabled:opacity-60 disabled:cursor-not-allowed cursor-pointer">
                <svg x-show="loading" x-cloak class="animate-spin -ml-1 mr-2 h-5 w-5 text-white" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span x-show="!loading">Bayar Sekarang &bull; Rp{{ number_format($payment->gross_amount, 0, ',', '.') }}</span>
                <span x-show="loading" x-cloak>Membuka jendela pembayaran...</span>
            </button>
            <p class="mt-3 text-xs sm:text-sm text-gray-600 leading-relaxed max-w-md mx-auto">Pilih metode pembayaran resmi (QRIS, Transfer Bank / Virtual Account, atau E-Wallet) pada jendela pembayaran aman.</p>
        </div>

        <div x-show="expired" x-cloak>
            <a href="{{ route('home') }}#cari-kamar"
               class="w-full sm:w-auto min-h-[48px] inline-flex items-center justify-center bg-primary-600 text-white px-8 py-3.5 rounded-xl font-bold text-base hover:bg-primary-700 active:scale-[0.98] transition shadow-sm">
                Cari Kamar &amp; Pesan Ulang
            </a>
        </div>

        @if(!config('midtrans.is_production') && !app()->isProduction() && \Illuminate\Support\Facades\Route::has('booking.simulate-payment'))
        <div x-show="!expired" class="pt-5 border-t border-gray-100 max-w-md mx-auto" x-data="{ simSubmitting: false }" @pageshow.window="simSubmitting = false">
            <form action="{{ route('booking.simulate-payment', $booking->booking_code) }}" method="POST" @submit="simSubmitting = true">
                @csrf
                <button type="submit" :disabled="simSubmitting"
                        class="w-full sm:w-auto min-h-[44px] inline-flex items-center justify-center text-orange-700 bg-orange-50 hover:bg-orange-100 border border-orange-200 px-6 py-2.5 rounded-xl font-semibold transition text-sm disabled:opacity-60 cursor-pointer">
                    <svg class="w-4 h-4 mr-2 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                    <span x-show="!simSubmitting">Simulasi Pembayaran Lunas (Mode Uji Coba)</span>
                    <span x-show="simSubmitting" x-cloak>Memproses simulasi...</span>
                </button>
            </form>
            <p class="mt-2 text-xs text-orange-700">Tombol ini hanya tampil di mode Uji Coba untuk simulasi pembayaran.</p>
        </div>
        @endif
    </div>
</div>

@php
    $snapUrl = config('midtrans.is_production')
        ? 'https://app.midtrans.com/snap/snap.js'
        : 'https://app.sandbox.midtrans.com/snap/snap.js';
@endphp

<script src="{{ $snapUrl }}" data-client-key="{{ $clientKey }}"></script>
<script>
    function paymentPage() {
        return {
            loading: false,
            expired: false,
            payError: '',
            countdown: '--:--',
            timerId: null,
            expiresAt: @if($booking->payment_expires_at) new Date(@js($booking->payment_expires_at->toIso8601String())) @else null @endif,
            
            init() {
                if (this.expiresAt) {
                    this.updateCountdown();
                    this.timerId = setInterval(() => this.updateCountdown(), 1000);
                }
            },

            updateCountdown() {
                if (!this.expiresAt) return;
                const diff = this.expiresAt - new Date();
                
                if (diff <= 0) {
                    this.countdown = '00:00';
                    this.expired = true;
                    if (this.timerId) clearInterval(this.timerId);
                    return;
                }
                
                const minutes = Math.floor(diff / 60000);
                const seconds = Math.floor((diff % 60000) / 1000);
                this.countdown = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
            },

            pay() {
                if (this.expired || this.loading) return;
                this.payError = '';
                if (typeof window.snap === 'undefined' || typeof window.snap.pay !== 'function') {
                    this.payError = 'Jendela pembayaran gagal dimuat. Periksa koneksi internet Anda, nonaktifkan pemblokir skrip jika ada, lalu muat ulang halaman.';
                    return;
                }
                this.loading = true;
                try {
                    window.snap.pay(@js($snapToken), {
                        onSuccess: () => {
                            window.location.href = @js(route('booking.finish', $booking->booking_code));
                        },
                        onPending: () => {
                            window.location.href = @js(route('booking.finish', $booking->booking_code));
                        },
                        onError: () => {
                            this.loading = false;
                            this.payError = 'Pembayaran gagal diproses. Silakan coba kembali atau pilih metode pembayaran lain.';
                        },
                        onClose: () => {
                            this.loading = false;
                        }
                    });
                } catch (err) {
                    this.loading = false;
                    this.payError = 'Gagal membuka jendela pembayaran. Silakan muat ulang halaman dan coba kembali.';
                }
            }
        }
    }
</script>
@endsection
