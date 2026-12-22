@extends('layouts.member')

@section('title', 'Keamanan & Metode Masuk')

@section('content')
<div class="max-w-2xl space-y-5">
    <x-page-header
        variant="member"
        title="Keamanan & Metode Masuk"
        subtitle="Atur cara Anda masuk ke akun Penginapan Kelapa Sawit."
        :breadcrumbs="[
            ['label' => 'Ringkasan', 'url' => route('member.dashboard')],
            ['label' => 'Profil & Akun', 'url' => route('member.profile.edit')],
            ['label' => 'Keamanan & Metode Masuk'],
        ]"
    />

    {{-- Metode Masuk --}}
    <x-member-section title="Metode Masuk">
        {{-- Google --}}
        <div class="px-4 py-4 sm:px-5 flex items-center justify-between gap-3">
            <div class="flex items-start gap-3 min-w-0">
                <svg class="w-5 h-5 mt-0.5 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17z"/>
                    <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24z"/>
                    <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14z"/>
                    <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96z"/>
                </svg>
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-gray-900">Google</p>
                    <p class="text-xs text-gray-500 mt-0.5 truncate">
                        @if($googleAccount)
                            {{ $googleAccount->provider_email ?? $user->email }}
                        @else
                            Masuk satu ketukan tanpa mengetik kata sandi
                        @endif
                    </p>
                </div>
            </div>

            <div class="shrink-0">
                @if($googleAccount)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-50 text-green-700 border border-green-200">
                        Terhubung
                    </span>
                @elseif($googleOAuthEnabled)
                    <a href="{{ route('auth.google') }}"
                       class="min-h-[40px] inline-flex items-center justify-center px-3.5 py-1.5 text-xs font-semibold text-gray-800 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 active:scale-[0.98] transition">
                        Hubungkan
                    </a>
                @else
                    <span class="text-xs text-gray-400">Tidak aktif</span>
                @endif
            </div>
        </div>

        {{-- Email & Kata Sandi --}}
        <div class="px-4 py-4 sm:px-5 flex items-center justify-between gap-3">
            <div class="flex items-start gap-3 min-w-0">
                <svg class="w-5 h-5 mt-0.5 text-gray-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                </svg>
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-gray-900">Email &amp; Kata Sandi</p>
                    <p class="text-xs text-gray-500 mt-0.5 truncate">{{ $user->email }}</p>
                </div>
            </div>

            <div class="shrink-0">
                @if($hasPassword)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-50 text-green-700 border border-green-200">
                        Aktif
                    </span>
                @else
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-600">
                        Belum diatur
                    </span>
                @endif
            </div>
        </div>
    </x-member-section>

    {{-- Kata Sandi: Buat Baru (Google-only) atau Ubah --}}
    @if(! $hasPassword)
        <x-member-section
            title="Buat Kata Sandi"
            subtitle="Opsional. Anda tetap bisa masuk lewat Google setelah membuat kata sandi.">
            <form method="POST"
                  action="{{ route('member.profile.password.set') }}"
                  class="p-4 sm:p-5 space-y-4"
                  x-data="{ submitting: false, password: '', confirmation: '' }"
                  @submit="submitting = true"
                  @pageshow.window="submitting = false">
                @csrf
                @method('PUT')

                <div>
                    <label for="set_password" class="block text-sm font-medium text-gray-700 mb-1.5">
                        Kata Sandi Baru <span class="text-red-500">*</span>
                    </label>
                    <div class="relative" x-data="{ show: false }">
                        <input :type="show ? 'text' : 'password'" name="password" id="set_password" required
                               x-model="password"
                               placeholder="Minimal 8 karakter"
                               autocomplete="new-password"
                               class="block w-full min-h-[44px] rounded-lg border-gray-300 text-sm pl-3.5 pr-11 py-2.5 focus:border-primary-500 focus:ring-primary-500 placeholder:text-gray-400 @error('password') border-red-300 @enderror">
                        <button type="button" @click="show = !show" aria-label="Tampilkan atau sembunyikan kata sandi"
                                class="absolute inset-y-0 right-0 w-11 flex items-center justify-center text-gray-400 hover:text-gray-600">
                            <svg x-show="!show" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                            <svg x-show="show" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" /></svg>
                        </button>
                    </div>
                    <p class="mt-1 text-xs text-gray-500">Gunakan minimal 8 karakter agar akun aman.</p>
                    <x-form-error field="password" />
                </div>

                <div>
                    <label for="set_password_confirmation" class="block text-sm font-medium text-gray-700 mb-1.5">
                        Konfirmasi Kata Sandi <span class="text-red-500">*</span>
                    </label>
                    <div class="relative" x-data="{ show: false }">
                        <input :type="show ? 'text' : 'password'" name="password_confirmation" id="set_password_confirmation" required
                               x-model="confirmation"
                               placeholder="Ulangi kata sandi baru"
                               autocomplete="new-password"
                               class="block w-full min-h-[44px] rounded-lg border-gray-300 text-sm pl-3.5 pr-11 py-2.5 focus:border-primary-500 focus:ring-primary-500 placeholder:text-gray-400">
                        <button type="button" @click="show = !show" aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi"
                                class="absolute inset-y-0 right-0 w-11 flex items-center justify-center text-gray-400 hover:text-gray-600">
                            <svg x-show="!show" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                            <svg x-show="show" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" /></svg>
                        </button>
                    </div>
                    <p x-show="confirmation.length > 0" x-cloak class="mt-1 text-xs font-medium"
                       :class="confirmation === password ? 'text-primary-700' : 'text-red-600'"
                       x-text="confirmation === password ? 'Kata sandi cocok' : 'Konfirmasi kata sandi belum sama'"></p>
                </div>

                <div class="pt-1 flex justify-end">
                    <button type="submit"
                            :disabled="submitting || (password.length > 0 && password !== confirmation)"
                            class="w-full sm:w-auto min-h-[44px] inline-flex items-center justify-center px-5 py-2.5 bg-primary-600 text-white rounded-lg text-sm font-semibold hover:bg-primary-700 active:scale-[0.98] transition disabled:opacity-60 disabled:cursor-not-allowed">
                        <svg x-show="submitting" x-cloak class="animate-spin -ml-0.5 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span x-show="!submitting">Buat Kata Sandi</span>
                        <span x-show="submitting" x-cloak>Menyimpan...</span>
                    </button>
                </div>
            </form>
        </x-member-section>
    @else
        <x-member-section title="Ubah Kata Sandi">
            <div class="p-4 sm:p-5">
                <form x-data="{
                        submitting: false,
                        password: '',
                        confirmation: '',
                        currentPassword: '',
                        errors: [],
                        success: false,
                        async submitPassword() {
                            this.submitting = true;
                            this.errors = [];
                            this.success = false;

                            try {
                                const csrfToken = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                                const response = await fetch('{{ route('user-password.update') }}', {
                                    method: 'PUT',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'X-CSRF-TOKEN': csrfToken,
                                        'Accept': 'application/json',
                                        'X-Requested-With': 'XMLHttpRequest'
                                    },
                                    body: JSON.stringify({
                                        current_password: this.currentPassword,
                                        password: this.password,
                                        password_confirmation: this.confirmation
                                    })
                                });

                                if (response.ok) {
                                    this.success = true;
                                    this.currentPassword = '';
                                    this.password = '';
                                    this.confirmation = '';
                                    setTimeout(() => { this.success = false; }, 5000);
                                } else if (response.status === 422) {
                                    const data = await response.json();
                                    if (data.errors) {
                                        this.errors = Object.values(data.errors).flat();
                                    } else if (data.message) {
                                        this.errors = [data.message];
                                    }
                                } else {
                                    this.errors = ['Terjadi kesalahan. Silakan coba lagi.'];
                                }
                            } catch (e) {
                                this.errors = ['Gagal menghubungi server. Periksa koneksi Anda.'];
                            }

                            this.submitting = false;
                        }
                    }"
                    @submit.prevent="submitPassword()"
                    class="space-y-4">

                    <div x-show="success" x-cloak
                         class="bg-green-50 border border-green-200 rounded-lg px-4 py-3 text-sm text-green-800 font-medium"
                         role="status">
                        Kata sandi berhasil diperbarui.
                    </div>

                    <div x-show="errors.length > 0" x-cloak
                         class="rounded-lg border border-red-200 bg-red-50 px-4 py-3"
                         role="alert">
                        <ul class="text-sm text-red-800 space-y-1">
                            <template x-for="error in errors" :key="error">
                                <li x-text="error"></li>
                            </template>
                        </ul>
                    </div>

                    @if($errors->updatePassword->any())
                        <x-alert type="error">
                            <ul class="space-y-1">
                                @foreach($errors->updatePassword->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </x-alert>
                    @endif

                    <div>
                        <label for="current_password" class="block text-sm font-medium text-gray-700 mb-1.5">
                            Kata Sandi Saat Ini <span class="text-red-500">*</span>
                        </label>
                        <div class="relative" x-data="{ show: false }">
                            <input :type="show ? 'text' : 'password'" name="current_password" id="current_password" required
                                   placeholder="Masukkan kata sandi saat ini"
                                   x-model="currentPassword"
                                   autocomplete="current-password"
                                   class="block w-full min-h-[44px] rounded-lg border-gray-300 text-sm pl-3.5 pr-11 py-2.5 focus:border-primary-500 focus:ring-primary-500 placeholder:text-gray-400">
                            <button type="button" @click="show = !show" aria-label="Tampilkan atau sembunyikan kata sandi saat ini"
                                    class="absolute inset-y-0 right-0 w-11 flex items-center justify-center text-gray-400 hover:text-gray-600">
                                <svg x-show="!show" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                <svg x-show="show" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" /></svg>
                            </button>
                        </div>
                    </div>

                    <div>
                        <label for="new_password" class="block text-sm font-medium text-gray-700 mb-1.5">
                            Kata Sandi Baru <span class="text-red-500">*</span>
                        </label>
                        <div class="relative" x-data="{ show: false }">
                            <input :type="show ? 'text' : 'password'" name="password" id="new_password" required x-model="password"
                                   placeholder="Minimal 8 karakter"
                                   autocomplete="new-password"
                                   class="block w-full min-h-[44px] rounded-lg border-gray-300 text-sm pl-3.5 pr-11 py-2.5 focus:border-primary-500 focus:ring-primary-500 placeholder:text-gray-400">
                            <button type="button" @click="show = !show" aria-label="Tampilkan atau sembunyikan kata sandi baru"
                                    class="absolute inset-y-0 right-0 w-11 flex items-center justify-center text-gray-400 hover:text-gray-600">
                                <svg x-show="!show" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                <svg x-show="show" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" /></svg>
                            </button>
                        </div>
                        <p class="mt-1 text-xs text-gray-500">Minimal 8 karakter.</p>
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-1.5">
                            Konfirmasi Kata Sandi Baru <span class="text-red-500">*</span>
                        </label>
                        <div class="relative" x-data="{ show: false }">
                            <input :type="show ? 'text' : 'password'" name="password_confirmation" id="password_confirmation" required x-model="confirmation"
                                   placeholder="Ulangi kata sandi baru"
                                   autocomplete="new-password"
                                   class="block w-full min-h-[44px] rounded-lg border-gray-300 text-sm pl-3.5 pr-11 py-2.5 focus:border-primary-500 focus:ring-primary-500 placeholder:text-gray-400">
                            <button type="button" @click="show = !show" aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi"
                                    class="absolute inset-y-0 right-0 w-11 flex items-center justify-center text-gray-400 hover:text-gray-600">
                                <svg x-show="!show" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                <svg x-show="show" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" /></svg>
                            </button>
                        </div>
                        <p x-show="confirmation.length > 0" x-cloak class="mt-1 text-xs font-medium"
                           :class="confirmation === password ? 'text-primary-700' : 'text-red-600'"
                           x-text="confirmation === password ? 'Kata sandi cocok' : 'Konfirmasi kata sandi belum sama'"></p>
                    </div>

                    <div class="pt-1 flex justify-end">
                        <button type="submit"
                                :disabled="submitting || (password.length > 0 && password !== confirmation)"
                                class="w-full sm:w-auto min-h-[44px] inline-flex items-center justify-center px-5 py-2.5 bg-gray-900 text-white rounded-lg text-sm font-semibold hover:bg-gray-800 active:scale-[0.98] transition disabled:opacity-60 disabled:cursor-not-allowed">
                            <svg x-show="submitting" x-cloak class="animate-spin -ml-0.5 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span x-show="!submitting">Perbarui Kata Sandi</span>
                            <span x-show="submitting" x-cloak>Memperbarui...</span>
                        </button>
                    </div>
                </form>
            </div>
        </x-member-section>
    @endif
</div>
@endsection
