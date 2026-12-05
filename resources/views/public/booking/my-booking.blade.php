@extends('layouts.public')

@section('title', 'Booking Saya — Penginapan Kelapa Sawit')
@section('meta_description', 'Lihat status booking dan pembayaran Anda di Penginapan Kelapa Sawit.')

@section('content')
<div class="bg-sand-50/50 min-h-[64vh] flex items-center justify-center px-4 py-10 sm:py-14">
    <div class="w-full max-w-md">
        {{-- Card --}}
        <div class="bg-white border border-gray-200/90 rounded-2xl p-6 sm:p-8">
            {{-- Header --}}
            <div class="mb-6">
                <div class="flex items-center gap-2.5 mb-2">
                    <span class="w-5 h-px bg-earth-600" aria-hidden="true"></span>
                    <span class="text-xs font-semibold uppercase tracking-[0.14em] text-earth-700">Cek Reservasi</span>
                </div>
                <h1 class="font-display text-2xl sm:text-3xl font-semibold text-gray-900">Booking Saya</h1>
                <p class="text-gray-600 text-sm mt-1.5 leading-relaxed">Masukkan kode booking dan nomor WhatsApp untuk melihat status pesanan Anda.</p>
            </div>

            {{-- Form (session('error') already shown by layout alert) --}}
            <form action="{{ route('booking.verify') }}" method="POST" class="space-y-5"
                  x-data="{ submitting: false }"
                  @pageshow.window="submitting = false"
                  @submit.prevent="
                      if ($el.checkValidity()) {
                          submitting = true;
                          $el.submit();
                      } else {
                          $el.reportValidity();
                      }
                  ">
                @csrf

                {{-- Booking Code --}}
                <div>
                    <label for="booking_code" class="block text-sm font-semibold text-gray-700 mb-1.5">
                        Kode Booking <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="booking_code" id="booking_code"
                           value="{{ old('booking_code') }}"
                           required
                           placeholder="Contoh: BKG-202607-0001"
                           autocomplete="off"
                           autocorrect="off"
                           autocapitalize="characters"
                           spellcheck="false"
                           enterkeyhint="next"
                           class="w-full min-h-[44px] rounded-xl border-gray-300 shadow-xs focus:border-primary-500 focus:ring-primary-500 text-base px-4 py-3 font-mono uppercase placeholder:normal-case placeholder:font-sans placeholder:text-gray-400">
                    <p class="mt-1.5 text-xs text-gray-500">Kode booking tertera pada halaman konfirmasi dan email Anda.</p>
                    <x-form-error field="booking_code" />
                </div>

                {{-- WhatsApp Number --}}
                <div>
                    <label for="guest_whatsapp" class="block text-sm font-semibold text-gray-700 mb-1.5">
                        Nomor WhatsApp <span class="text-red-500">*</span>
                    </label>
                    <input type="tel" name="guest_whatsapp" id="guest_whatsapp"
                           value="{{ old('guest_whatsapp') }}"
                           required
                           inputmode="tel"
                           placeholder="Contoh: 081234567890"
                           autocomplete="tel"
                           enterkeyhint="done"
                           class="w-full min-h-[44px] rounded-xl border-gray-300 shadow-xs focus:border-primary-500 focus:ring-primary-500 text-base px-4 py-3 placeholder:text-gray-400">
                    <p class="mt-1.5 text-xs text-gray-500">Nomor WhatsApp yang Anda masukkan saat memesan.</p>
                    <x-form-error field="guest_whatsapp" />
                </div>

                {{-- Submit Button --}}
                <button type="submit"
                        :disabled="submitting"
                        class="w-full min-h-[48px] bg-primary-600 text-white py-3.5 px-6 rounded-xl font-bold text-base hover:bg-primary-700 active:scale-[0.98] transition inline-flex items-center justify-center disabled:opacity-60 disabled:cursor-not-allowed shadow-sm">
                    <svg x-show="submitting" x-cloak class="animate-spin -ml-1 mr-2 h-5 w-5 text-white" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span x-show="!submitting">Lihat Booking Saya</span>
                    <span x-show="submitting" x-cloak>Mencari...</span>
                </button>
            </form>

            {{-- Divider --}}
            <div class="relative my-7">
                <div class="absolute inset-0 flex items-center">
                    <div class="w-full border-t border-gray-200"></div>
                </div>
                <div class="relative flex justify-center text-xs">
                    <span class="px-3 bg-white text-gray-500">atau</span>
                </div>
            </div>

            {{-- Login CTA --}}
            <div class="text-center">
                <p class="text-sm text-gray-600 mb-3">Sudah memiliki akun member?</p>
                <a href="{{ route('login') }}"
                   class="w-full min-h-[44px] inline-flex items-center justify-center px-6 py-3 border border-gray-300 text-gray-700 rounded-xl font-semibold text-sm hover:bg-gray-50 active:scale-[0.98] transition">
                    <svg class="w-4 h-4 mr-2 text-gray-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                    Masuk untuk Lihat Semua Booking
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
