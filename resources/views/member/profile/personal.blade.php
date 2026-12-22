@extends('layouts.member')

@section('title', 'Informasi Pribadi')

@section('content')
<div class="max-w-2xl space-y-5">
    <x-page-header
        variant="member"
        title="Informasi Pribadi"
        subtitle="Data ini terisi otomatis saat Anda memesan kamar."
        :breadcrumbs="[
            ['label' => 'Ringkasan', 'url' => route('member.dashboard')],
            ['label' => 'Profil & Akun', 'url' => route('member.profile.edit')],
            ['label' => 'Informasi Pribadi'],
        ]"
    />

    <x-member-section title="Data Tamu">
        <form method="POST" action="{{ route('member.profile.update') }}"
              class="p-4 sm:p-5 space-y-4"
              x-data="{ submitting: false }" @submit="submitting = true" @pageshow.window="submitting = false">
            @csrf
            @method('PUT')

            <div>
                <label for="name" class="block text-sm font-medium text-gray-700 mb-1.5">
                    Nama Lengkap <span class="text-red-500">*</span>
                </label>
                <input type="text" name="name" id="name" value="{{ old('name', $user->name) }}" required
                       placeholder="Nama lengkap"
                       autocomplete="name"
                       class="block w-full min-h-[44px] rounded-lg border-gray-300 text-sm px-3.5 py-2.5 focus:border-primary-500 focus:ring-primary-500 placeholder:text-gray-400 @error('name') border-red-300 focus:border-red-500 focus:ring-red-500 @enderror">
                <x-form-error field="name" />
            </div>

            <div>
                <label for="email" class="block text-sm font-medium text-gray-700 mb-1.5">Alamat Email</label>
                <input type="email" id="email" value="{{ $user->email }}" disabled
                       class="block w-full min-h-[44px] rounded-lg border-gray-200 bg-gray-50 text-sm px-3.5 py-2.5 text-gray-500 cursor-not-allowed">
                <p class="mt-1 text-xs text-gray-500">
                    @if($googleAccount)
                        Email terverifikasi dari akun Google dan tidak dapat diubah.
                    @else
                        Email dipakai untuk masuk dan tidak dapat diubah.
                    @endif
                </p>
            </div>

            <div>
                <label for="whatsapp" class="block text-sm font-medium text-gray-700 mb-1.5">
                    Nomor WhatsApp <span class="text-red-500">*</span>
                </label>
                <input type="tel" name="whatsapp" id="whatsapp" value="{{ old('whatsapp', $user->whatsapp) }}" required
                       placeholder="Contoh: 081234567890"
                       inputmode="tel"
                       autocomplete="tel"
                       class="block w-full min-h-[44px] rounded-lg border-gray-300 text-sm px-3.5 py-2.5 focus:border-primary-500 focus:ring-primary-500 placeholder:text-gray-400 @error('whatsapp') border-red-300 focus:border-red-500 focus:ring-red-500 @enderror">
                <p class="mt-1 text-xs text-gray-500">Dipakai resepsionis untuk konfirmasi kedatangan dan info booking.</p>
                <x-form-error field="whatsapp" />
            </div>

            <div class="pt-2 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
                <a href="{{ route('member.profile.edit') }}"
                   class="min-h-[44px] inline-flex items-center justify-center px-4 py-2.5 border border-gray-300 bg-white text-gray-700 rounded-lg text-sm font-semibold hover:bg-gray-50 transition">
                    Kembali
                </a>
                <button type="submit" :disabled="submitting"
                        class="min-h-[44px] inline-flex items-center justify-center px-5 py-2.5 bg-primary-600 text-white rounded-lg text-sm font-semibold hover:bg-primary-700 active:scale-[0.98] transition disabled:opacity-60 disabled:cursor-not-allowed">
                    <svg x-show="submitting" x-cloak class="animate-spin -ml-0.5 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span x-show="!submitting">Simpan Perubahan</span>
                    <span x-show="submitting" x-cloak>Menyimpan...</span>
                </button>
            </div>
        </form>
    </x-member-section>
</div>
@endsection
