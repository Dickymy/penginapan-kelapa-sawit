@php
    if ($googleAccount && ! $hasPassword) {
        $securitySubtitle = 'Masuk lewat Google · Kata sandi belum diatur';
    } elseif ($googleAccount && $hasPassword) {
        $securitySubtitle = 'Google terhubung · Kata sandi aktif';
    } elseif ($hasPassword) {
        $securitySubtitle = 'Email & kata sandi · Google belum terhubung';
    } else {
        $securitySubtitle = 'Kelola metode masuk dan kata sandi';
    }

    $remindersOn = $user->email_reminders_enabled ?? true;
    $reviewsOn = $user->email_review_requests_enabled ?? true;
    if ($remindersOn && $reviewsOn) {
        $notificationSubtitle = 'Pengingat check-in & permintaan ulasan aktif';
    } elseif ($remindersOn) {
        $notificationSubtitle = 'Hanya pengingat check-in yang aktif';
    } elseif ($reviewsOn) {
        $notificationSubtitle = 'Hanya permintaan ulasan yang aktif';
    } else {
        $notificationSubtitle = 'Notifikasi non-transaksi dimatikan';
    }
@endphp

<div class="space-y-5">
    <x-page-header
        variant="member"
        title="Profil & Akun"
        :breadcrumbs="[
            ['label' => 'Ringkasan', 'url' => route('member.dashboard')],
            ['label' => 'Profil'],
        ]"
    />

    {{-- Identity Summary --}}
    <section class="bg-white rounded-xl border border-gray-200/90 p-4 sm:p-5 flex items-center gap-3.5 sm:gap-4">
        <div class="shrink-0">
            @if($user->avatar_url)
                <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" referrerpolicy="no-referrer" class="w-14 h-14 rounded-full object-cover border border-gray-200">
            @else
                <div class="w-14 h-14 rounded-full bg-sand-100 border border-sand-200 flex items-center justify-center">
                    <span class="font-display text-xl font-semibold text-primary-800">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                </div>
            @endif
        </div>
        <div class="min-w-0 flex-1">
            <h2 class="text-base sm:text-lg font-semibold text-gray-900 truncate">{{ $user->name }}</h2>
            <p class="text-sm text-gray-600 truncate">{{ $user->email }}</p>
            <div class="mt-1 flex items-center gap-2 flex-wrap text-xs text-gray-500">
                <span>Member sejak {{ $user->created_at->translatedFormat('F Y') }}</span>
                @if($googleAccount)
                    <span aria-hidden="true">&middot;</span>
                    <span class="inline-flex items-center gap-1 font-medium text-gray-700">
                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17z"/>
                            <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24z"/>
                            <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14z"/>
                            <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96z"/>
                        </svg>
                        <span>Akun Google</span>
                    </span>
                @endif
            </div>
        </div>
    </section>

    {{-- Pengaturan Akun --}}
    <x-member-section title="Pengaturan Akun">
        <a href="{{ route('member.profile.personal') }}"
           class="px-4 py-4 sm:px-5 min-h-[60px] flex items-center justify-between gap-3 hover:bg-gray-50/70 active:bg-gray-100/60 transition-colors">
            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-2 flex-wrap">
                    <p class="text-sm font-semibold text-gray-900">Informasi Pribadi</p>
                    @if($needsWhatsapp)
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-amber-50 text-amber-800 border border-amber-200">
                            Perlu dilengkapi
                        </span>
                    @endif
                </div>
                <p class="text-xs text-gray-500 mt-0.5 truncate">
                    @if($user->whatsapp)
                        Nama &amp; WhatsApp ({{ $user->whatsapp }})
                    @else
                        Lengkapi nomor WhatsApp untuk konfirmasi resepsionis
                    @endif
                </p>
            </div>
            <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
            </svg>
        </a>

        <a href="{{ route('member.profile.security') }}"
           class="px-4 py-4 sm:px-5 min-h-[60px] flex items-center justify-between gap-3 hover:bg-gray-50/70 active:bg-gray-100/60 transition-colors">
            <div class="min-w-0 flex-1">
                <p class="text-sm font-semibold text-gray-900">Keamanan &amp; Metode Masuk</p>
                <p class="text-xs text-gray-500 mt-0.5 truncate">{{ $securitySubtitle }}</p>
            </div>
            <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
            </svg>
        </a>

        <a href="{{ route('member.profile.notifications') }}"
           class="px-4 py-4 sm:px-5 min-h-[60px] flex items-center justify-between gap-3 hover:bg-gray-50/70 active:bg-gray-100/60 transition-colors">
            <div class="min-w-0 flex-1">
                <p class="text-sm font-semibold text-gray-900">Preferensi Email</p>
                <p class="text-xs text-gray-500 mt-0.5 truncate">{{ $notificationSubtitle }}</p>
            </div>
            <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
            </svg>
        </a>
    </x-member-section>

    {{-- Lainnya --}}
    <x-member-section title="Lainnya">
        <a href="{{ route('member.claim.index') }}"
           class="px-4 py-4 sm:px-5 min-h-[60px] flex items-center justify-between gap-3 hover:bg-gray-50/70 active:bg-gray-100/60 transition-colors">
            <div class="min-w-0 flex-1">
                <p class="text-sm font-semibold text-gray-900">Klaim Booking Tamu</p>
                <p class="text-xs text-gray-500 mt-0.5">Hubungkan pemesanan lama dengan email akun Anda</p>
            </div>
            <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
            </svg>
        </a>

        <button type="button"
                @click="$dispatch('open-confirm', { id: 'member-logout' })"
                class="w-full text-left px-4 py-3.5 sm:px-5 min-h-[52px] flex items-center justify-between gap-3 text-red-600 hover:bg-red-50/60 active:bg-red-50 transition-colors">
            <span class="text-sm font-semibold">Keluar dari Akun</span>
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
            </svg>
        </button>
    </x-member-section>
</div>
