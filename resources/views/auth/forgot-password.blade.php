@extends('layouts.public')

@section('title', 'Lupa Kata Sandi - Penginapan Kelapa Sawit')

@section('content')
<div class="bg-sand-50/55 py-12 sm:py-16">
<div class="max-w-md mx-auto px-4">
    <div class="bg-white border border-gray-200/90 rounded-2xl p-6 md:p-8">
        <div class="text-center mb-6">
            <div class="flex justify-center mb-4">
                <img src="{{ asset('images/logo.webp') }}" alt="Logo Penginapan Kelapa Sawit" class="h-14 w-auto object-contain">
            </div>
            <h1 class="font-display text-2xl sm:text-3xl font-semibold text-gray-900">Lupa Kata Sandi</h1>
            <p class="text-sm text-gray-600 mt-1.5 leading-relaxed">Masukkan email terdaftar Anda dan kami akan mengirim tautan untuk mengatur ulang kata sandi.</p>
        </div>

        @if (session('status'))
            <x-alert type="success" :message="session('status')" />
        @endif

        @if ($errors->any())
            <x-alert type="error" :message="$errors->first()" />
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="space-y-4" x-data="{ submitting: false }" @submit="submitting = true">
            @csrf

            <div>
                <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus
                       autocomplete="email"
                       placeholder="nama@email.com"
                       class="w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 @error('email') border-red-300 @enderror">
                <x-form-error field="email" />
            </div>

            <button type="submit"
                    :disabled="submitting"
                    class="w-full min-h-[46px] inline-flex items-center justify-center px-4 py-3 bg-primary-600 text-white rounded-xl text-sm font-semibold hover:bg-primary-700 active:scale-[0.98] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500 transition disabled:opacity-60 disabled:cursor-not-allowed">
                <svg x-show="submitting" x-cloak class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span x-show="!submitting">Kirim Link Reset</span>
                <span x-show="submitting" x-cloak>Mengirim...</span>
            </button>
        </form>
    </div>

    <p class="mt-6 text-center text-sm text-gray-600">
        <a href="{{ route('login') }}" class="inline-flex items-center min-h-[44px] px-2 text-primary-700 hover:text-primary-800 font-semibold hover:underline underline-offset-4">← Kembali ke halaman masuk</a>
    </p>
</div>
</div>
@endsection
