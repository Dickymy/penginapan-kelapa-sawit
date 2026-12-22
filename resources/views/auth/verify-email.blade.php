@extends('layouts.public')

@section('title', 'Verifikasi Email - Penginapan Kelapa Sawit')

@section('content')
<div class="bg-sand-50/55 py-12 sm:py-16">
<div class="max-w-md mx-auto px-4">
    <div class="bg-white border border-gray-200/90 rounded-2xl p-6 md:p-8 text-center">
        <div class="flex justify-center mb-4">
            <img src="{{ asset('images/logo.webp') }}" alt="Logo Penginapan Kelapa Sawit" class="h-14 w-auto object-contain">
        </div>
        <h1 class="font-display text-2xl sm:text-3xl font-semibold text-gray-900 mb-2">Verifikasi Email</h1>
        <p class="text-sm text-gray-600 mb-6 leading-relaxed">
            Kami telah mengirim tautan verifikasi ke email Anda. Silakan cek kotak masuk (atau folder spam) dan klik tautan tersebut untuk mengaktifkan akun.
        </p>

        @if (session('status') == 'verification-link-sent')
            <x-alert type="success" message="Link verifikasi baru telah dikirim ke email Anda." />
        @endif

        <form method="POST" action="{{ route('verification.send') }}" x-data="{ submitting: false }" @submit="submitting = true" @pageshow.window="submitting = false">
            @csrf
            <button type="submit"
                    :disabled="submitting"
                    class="w-full min-h-[46px] inline-flex items-center justify-center px-4 py-3 bg-primary-600 text-white rounded-xl text-sm font-semibold hover:bg-primary-700 active:scale-[0.98] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500 transition disabled:opacity-60 disabled:cursor-not-allowed">
                <svg x-show="submitting" x-cloak class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span x-show="!submitting">Kirim Ulang Link Verifikasi</span>
                <span x-show="submitting" x-cloak>Mengirim...</span>
            </button>
        </form>
    </div>
</div>
</div>
@endsection
