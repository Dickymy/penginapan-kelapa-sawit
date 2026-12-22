@extends('layouts.member')

@section('title', 'Preferensi Email')

@section('content')
<div class="max-w-2xl space-y-5">
    <x-page-header
        variant="member"
        title="Preferensi Email"
        subtitle="Atur notifikasi email non-transaksi yang ingin Anda terima."
        :breadcrumbs="[
            ['label' => 'Ringkasan', 'url' => route('member.dashboard')],
            ['label' => 'Profil & Akun', 'url' => route('member.profile.edit')],
            ['label' => 'Preferensi Email'],
        ]"
    />

    <section class="bg-white rounded-xl border border-gray-200/90 overflow-hidden">
        <form method="POST" action="{{ route('member.profile.notifications.update') }}"
              class="divide-y divide-gray-100"
              x-data="{ submitting: false }" @submit="submitting = true" @pageshow.window="submitting = false">
            @csrf
            @method('PUT')

            <label for="email_reminders_enabled" class="px-4 py-4 sm:px-5 flex items-start justify-between gap-4 cursor-pointer hover:bg-gray-50/60 transition-colors">
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold text-gray-900">Pengingat check-in</p>
                    <p class="text-xs text-gray-500 mt-0.5 leading-relaxed">
                        Email pengingat menjelang tanggal kedatangan beserta informasi waktu check-in.
                    </p>
                </div>
                <input id="email_reminders_enabled"
                       type="checkbox"
                       name="email_reminders_enabled"
                       value="1"
                       @checked(old('email_reminders_enabled', $user->email_reminders_enabled ?? true))
                       class="mt-0.5 h-5 w-5 rounded border-gray-300 text-primary-600 focus:ring-primary-500 shrink-0">
            </label>

            <label for="email_review_requests_enabled" class="px-4 py-4 sm:px-5 flex items-start justify-between gap-4 cursor-pointer hover:bg-gray-50/60 transition-colors">
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold text-gray-900">Permintaan ulasan setelah menginap</p>
                    <p class="text-xs text-gray-500 mt-0.5 leading-relaxed">
                        Ajakan untuk memberikan ulasan setelah kunjungan Anda selesai.
                    </p>
                </div>
                <input id="email_review_requests_enabled"
                       type="checkbox"
                       name="email_review_requests_enabled"
                       value="1"
                       @checked(old('email_review_requests_enabled', $user->email_review_requests_enabled ?? true))
                       class="mt-0.5 h-5 w-5 rounded border-gray-300 text-primary-600 focus:ring-primary-500 shrink-0">
            </label>

            <div class="px-4 py-3.5 sm:px-5 bg-gray-50/60 text-xs text-gray-500 leading-relaxed">
                Email transaksi penting seperti konfirmasi pemesanan, bukti pembayaran, invoice, dan status pembatalan tetap dikirim ke <strong class="font-medium text-gray-700">{{ $user->email }}</strong>.
            </div>

            <div class="px-4 py-4 sm:px-5 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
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
                    <span x-show="!submitting">Simpan Preferensi</span>
                    <span x-show="submitting" x-cloak>Menyimpan...</span>
                </button>
            </div>
        </form>
    </section>
</div>
@endsection
