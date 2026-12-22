@extends('layouts.public')

@section('title', 'Preferensi Email Diperbarui - Penginapan Kelapa Sawit')

@section('content')
<div class="max-w-lg mx-auto px-4 py-14 sm:py-20">
    <div class="bg-white rounded-2xl border border-gray-100 p-6 sm:p-8 shadow-[0_8px_30px_rgb(0,0,0,0.04)] text-center space-y-4">
        <div class="mx-auto w-12 h-12 rounded-full bg-primary-50 text-primary-600 flex items-center justify-center">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
        </div>

        <h1 class="text-xl font-bold text-gray-900">Pengingat Email Dihentikan</h1>

        <p class="text-sm text-gray-600 leading-relaxed">
            Untuk booking <span class="font-mono font-semibold text-gray-900">{{ $booking->booking_code }}</span>, kami tidak akan lagi mengirim email pengingat check-in atau ajakan ulasan.
        </p>

        <p class="text-xs text-gray-500 leading-relaxed">
            Email penting terkait transaksi (bukti pembayaran, invoice, atau perubahan booking) tetap dikirim bila diperlukan.
        </p>

        <div class="pt-2">
            <a href="{{ route('home') }}"
               class="inline-flex items-center justify-center min-h-[44px] px-5 py-2.5 rounded-xl bg-primary-600 text-white text-sm font-semibold hover:bg-primary-700 active:scale-[0.98] transition">
                Kembali ke Beranda
            </a>
        </div>
    </div>
</div>
@endsection
