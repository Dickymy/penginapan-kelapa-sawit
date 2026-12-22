<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Verifikasi 2FA Admin — Penginapan Kelapa Sawit</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-100 flex items-center justify-center font-sans py-8 px-4">
    <x-toast />
    <div class="w-full max-w-sm" x-data="{ useRecovery: {{ $errors->has('recovery_code') ? 'true' : 'false' }}, submitting: false }">
        <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6 sm:p-8 space-y-5">
            <div class="text-center">
                <div class="w-12 h-12 mx-auto rounded-full bg-primary-50 text-primary-700 flex items-center justify-center mb-3">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                </div>
                <h1 class="text-xl font-bold text-gray-900">Verifikasi 2 Langkah</h1>
                <p class="text-sm text-gray-600 mt-1" x-show="!useRecovery">Masukkan kode 6 digit dari aplikasi authenticator Anda.</p>
                <p class="text-sm text-gray-600 mt-1" x-show="useRecovery" x-cloak>Masukkan salah satu kode pemulihan 2FA Anda.</p>
            </div>

            @if ($errors->any())
                <x-alert type="error" :message="$errors->first()" />
            @endif

            <form method="POST" action="{{ route('admin.two-factor.verify') }}" class="space-y-4" @submit="submitting = true" @pageshow.window="submitting = false">
                @csrf

                <div x-show="!useRecovery">
                    <label for="code" class="block text-sm font-medium text-gray-700 mb-1">Kode Authenticator</label>
                    <input type="text"
                           name="code"
                           id="code"
                           inputmode="numeric"
                           autocomplete="one-time-code"
                           maxlength="10"
                           placeholder="000000"
                           :required="!useRecovery"
                           :disabled="useRecovery"
                           autofocus
                           class="block w-full text-center font-mono text-xl tracking-[0.35em] py-3 px-4 rounded-xl border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
                </div>

                <div x-show="useRecovery" x-cloak>
                    <label for="recovery_code" class="block text-sm font-medium text-gray-700 mb-1">Kode Pemulihan</label>
                    <input type="text"
                           name="recovery_code"
                           id="recovery_code"
                           placeholder="XXXX-XXXX"
                           :required="useRecovery"
                           :disabled="!useRecovery"
                           class="block w-full text-center font-mono text-base uppercase tracking-widest py-3 px-4 rounded-xl border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
                </div>

                <button type="submit"
                        :disabled="submitting"
                        class="w-full min-h-[44px] inline-flex items-center justify-center px-4 py-2.5 bg-primary-600 text-white rounded-xl font-semibold hover:bg-primary-700 active:scale-[0.98] transition disabled:opacity-60 cursor-pointer">
                    <span x-show="!submitting">Verifikasi</span>
                    <span x-show="submitting" x-cloak>Memverifikasi...</span>
                </button>
            </form>

            <div class="pt-3 border-t border-gray-100 flex flex-col items-center gap-2 text-xs">
                <button type="button" @click="useRecovery = !useRecovery" class="text-primary-700 hover:underline font-medium py-1 cursor-pointer">
                    <span x-show="!useRecovery">Gunakan kode pemulihan</span>
                    <span x-show="useRecovery" x-cloak>Kembali ke kode aplikasi authenticator</span>
                </button>

                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="text-gray-500 hover:text-gray-800 py-1 cursor-pointer">Keluar</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
