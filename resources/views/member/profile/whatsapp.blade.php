@extends('layouts.member')

@section('title', $user->whatsapp ? 'Ubah Nomor WhatsApp' : 'Tambah Nomor WhatsApp')

@section('content')
<div class="max-w-xl space-y-5">
    <x-page-header
        variant="member"
        :title="$user->whatsapp ? 'Ubah Nomor WhatsApp' : 'Tambah Nomor WhatsApp'"
        subtitle="Nomor ini terisi otomatis saat Anda memesan kamar dan dipakai resepsionis untuk konfirmasi."
        :breadcrumbs="[
            ['label' => 'Akun', 'url' => route('member.dashboard')],
            ['label' => 'Ringkasan', 'url' => route('member.dashboard')],
            ['label' => 'Nomor WhatsApp'],
        ]"
    />

    <section class="bg-white rounded-xl border border-gray-200/90 overflow-hidden">
        <form method="POST" action="{{ route('member.profile.update-whatsapp') }}"
              class="p-4 sm:p-6 space-y-5"
              x-data="{ submitting: false }" @submit="submitting = true" @pageshow.window="submitting = false">
            @csrf
            @method('PUT')

            <div>
                <label for="whatsapp" class="block text-sm font-medium text-gray-800 mb-1.5">
                    Nomor WhatsApp aktif
                </label>
                <input id="whatsapp"
                       type="tel"
                       name="whatsapp"
                       inputmode="tel"
                       autocomplete="tel"
                       autofocus
                       required
                       placeholder="Contoh: 081234567890"
                       value="{{ old('whatsapp', $user->whatsapp) }}"
                       class="block w-full min-h-[46px] rounded-lg border-gray-300 text-sm sm:text-base px-3.5 py-2.5 placeholder:text-gray-400 focus:border-primary-500 focus:ring-primary-500 @error('whatsapp') border-red-300 focus:border-red-500 focus:ring-red-500 @enderror">
                <p class="mt-1.5 text-xs text-gray-500 leading-relaxed">
                    Gunakan nomor yang terhubung dengan WhatsApp agar info check-in mudah Anda terima.
                </p>
                <x-form-error field="whatsapp" />
            </div>

            <div class="pt-1 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5">
                <a href="{{ route('member.dashboard') }}"
                   class="min-h-[44px] inline-flex items-center justify-center px-4 py-2.5 border border-gray-300 bg-white text-gray-700 rounded-lg text-sm font-semibold hover:bg-gray-50 transition">
                    Nanti Saja
                </a>
                <button type="submit"
                        :disabled="submitting"
                        class="min-h-[44px] inline-flex items-center justify-center px-5 py-2.5 bg-primary-600 text-white rounded-lg text-sm font-semibold hover:bg-primary-700 active:scale-[0.98] transition disabled:opacity-60 disabled:cursor-not-allowed">
                    <svg x-show="submitting" x-cloak class="animate-spin -ml-0.5 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span x-show="!submitting">Simpan Nomor</span>
                    <span x-show="submitting" x-cloak>Menyimpan...</span>
                </button>
            </div>
        </form>
    </section>
</div>
@endsection
