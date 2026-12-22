<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#16a34a">
    <title>@yield('title', 'Member - Penginapan Kelapa Sawit')</title>
    <link rel="icon" href="{{ asset('images/logo.webp') }}" type="image/webp">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500..700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>[x-cloak] { display: none !important; }</style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $memberUser = auth()->user();
    $memberInitial = mb_strtoupper(mb_substr($memberUser->name, 0, 1));
    $navBadges = $memberNavBadges ?? ['bookings' => false, 'profile' => false];
    $activeMemberTab = trim($__env->yieldContent('member_tab'));
    $isMemberShellPage = in_array($activeMemberTab, ['summary', 'bookings', 'points', 'profile'], true);
    $memberTabUrls = [
        'summary' => route('member.dashboard'),
        'bookings' => route('member.bookings.index'),
        'points' => route('member.points.index'),
        'profile' => route('member.profile.edit'),
    ];
    $navItems = [
        [
            'key' => 'summary',
            'label' => 'Ringkasan',
            'href' => $memberTabUrls['summary'],
            'active' => request()->routeIs('member.dashboard'),
            'has_badge_slot' => false,
            'badge' => false,
            'badge_label' => null,
        ],
        [
            'key' => 'bookings',
            'label' => 'Booking',
            'href' => $memberTabUrls['bookings'],
            'active' => request()->routeIs('member.bookings.*', 'member.booking-changes.*', 'member.booking-cancellations.*', 'member.reviews.*', 'member.claim.*'),
            'has_badge_slot' => true,
            'badge' => (bool) ($navBadges['bookings'] ?? false),
            'badge_label' => 'Ada booking yang perlu diperhatikan',
        ],
        [
            'key' => 'points',
            'label' => 'Poin',
            'href' => $memberTabUrls['points'],
            'active' => request()->routeIs('member.points.*'),
            'has_badge_slot' => false,
            'badge' => false,
            'badge_label' => null,
        ],
        [
            'key' => 'profile',
            'label' => 'Profil',
            'href' => $memberTabUrls['profile'],
            'active' => request()->routeIs('member.profile.*'),
            'has_badge_slot' => true,
            'badge' => (bool) ($navBadges['profile'] ?? false),
            'badge_label' => 'Profil belum lengkap',
        ],
    ];
@endphp
<body class="min-h-screen flex flex-col bg-sand-50 text-gray-900 font-sans antialiased"
      x-data="{ accountSheetOpen: false }"
      @keydown.escape.window="accountSheetOpen = false">
    <div id="page-progress-bar"></div>

    {{-- Toast --}}
    <x-toast />

    {{-- Sticky Top Header + Mobile Tab Strip --}}
    <header class="bg-white border-b border-gray-200/90 sticky top-0 z-40">
        <div class="max-w-5xl mx-auto px-4 sm:px-6">
            <div class="flex items-center justify-between h-14 sm:h-16 gap-3">
                {{-- Brand --}}
                <a href="{{ route('home') }}" class="flex items-center gap-2 min-w-0 text-gray-900 hover:text-primary-700 transition-colors">
                    <img src="{{ asset('images/logo.webp') }}" alt="Penginapan Kelapa Sawit" class="h-7 w-auto object-contain shrink-0">
                    <span class="text-[15px] sm:text-base font-semibold tracking-tight truncate">Penginapan Kelapa Sawit</span>
                </a>

                {{-- Desktop Navigation --}}
                <nav class="hidden lg:flex items-center gap-1" aria-label="Navigasi area member">
                    @foreach($navItems as $item)
                        <a href="{{ $item['href'] }}"
                           data-member-tab="{{ $item['key'] }}"
                           class="group relative inline-flex items-center gap-1.5 px-3.5 py-2 text-sm rounded-lg transition-colors text-gray-600 font-medium hover:text-gray-900 hover:bg-gray-100/70 aria-[current=page]:text-primary-700 aria-[current=page]:font-semibold aria-[current=page]:bg-primary-50/70 aria-[current=page]:hover:text-primary-700 aria-[current=page]:hover:bg-primary-50/70"
                           @if($item['active']) aria-current="page" @endif>
                            <span>{{ $item['label'] }}</span>
                            @if($item['has_badge_slot'])
                                <span data-member-badge="{{ $item['key'] }}" @if(! $item['badge']) hidden @endif class="inline-flex items-center">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 shrink-0" aria-hidden="true"></span>
                                    @if($item['badge'])
                                        <span class="sr-only">({{ $item['badge_label'] }})</span>
                                    @endif
                                </span>
                            @endif
                        </a>
                    @endforeach
                </nav>

                {{-- Desktop Actions + Account Dropdown --}}
                <div class="hidden lg:flex items-center gap-2.5">
                    <a href="{{ route('home') }}#cari-kamar"
                       class="px-3.5 py-2 text-sm font-semibold text-white bg-primary-600 hover:bg-primary-700 rounded-lg transition-colors active:scale-[0.98]">
                        Cari Kamar
                    </a>

                    <div class="relative" x-data="{ accountOpen: false }" @keydown.escape.window="accountOpen = false">
                        <button type="button"
                                @click="accountOpen = !accountOpen"
                                @click.outside="accountOpen = false"
                                :aria-expanded="accountOpen.toString()"
                                aria-haspopup="menu"
                                class="flex items-center gap-2 pl-1.5 pr-2.5 py-1.5 text-sm font-medium text-gray-700 rounded-lg border border-transparent hover:bg-gray-100/80 hover:border-gray-200/80 transition-colors">
                            @if($memberUser->avatar_url)
                                <img src="{{ $memberUser->avatar_url }}" alt="" referrerpolicy="no-referrer" class="w-7 h-7 rounded-full object-cover border border-gray-200">
                            @else
                                <span class="w-7 h-7 rounded-full bg-sand-100 border border-sand-200 flex items-center justify-center text-xs font-semibold text-primary-800">
                                    {{ $memberInitial }}
                                </span>
                            @endif
                            <span class="max-w-[130px] truncate">{{ Str::before($memberUser->name, ' ') }}</span>
                            <svg :class="{ 'rotate-180': accountOpen }" class="w-4 h-4 text-gray-400 transition-transform duration-150" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        <div x-show="accountOpen" x-cloak
                             x-transition:enter="transition ease-out duration-100"
                             x-transition:enter-start="opacity-0 scale-95"
                             x-transition:enter-end="opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-75"
                             x-transition:leave-start="opacity-100 scale-100"
                             x-transition:leave-end="opacity-0 scale-95"
                             role="menu"
                             class="absolute top-full right-0 mt-2 w-60 bg-white rounded-xl border border-gray-200 shadow-lg py-1.5 z-50 origin-top-right">
                            <div class="px-3.5 py-2.5 border-b border-gray-100">
                                <p class="text-sm font-semibold text-gray-900 truncate">{{ $memberUser->name }}</p>
                                <p class="text-xs text-gray-500 truncate mt-0.5">{{ $memberUser->email }}</p>
                            </div>
                            <div class="py-1">
                                <a href="{{ route('member.claim.index') }}" role="menuitem"
                                   class="flex items-center gap-2.5 px-3.5 py-2 text-sm text-gray-700 hover:bg-gray-50 transition-colors">
                                    <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    <span>Klaim Booking</span>
                                </a>
                                <a href="{{ route('home') }}" role="menuitem"
                                   class="flex items-center gap-2.5 px-3.5 py-2 text-sm text-gray-700 hover:bg-gray-50 transition-colors">
                                    <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                    <span>Kembali ke Website</span>
                                </a>
                            </div>
                            <div class="border-t border-gray-100 pt-1">
                                <button type="button" role="menuitem"
                                        @click="accountOpen = false; $dispatch('open-confirm', { id: 'member-logout' })"
                                        class="flex items-center gap-2.5 w-full px-3.5 py-2 text-sm text-red-600 hover:bg-red-50 transition-colors">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                                    <span>Keluar</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Mobile/Tablet Account Menu Trigger --}}
                <button type="button"
                        @click="accountSheetOpen = !accountSheetOpen"
                        aria-label="Buka menu akun"
                        :aria-expanded="accountSheetOpen.toString()"
                        class="lg:hidden min-h-[44px] min-w-[44px] -mr-1.5 px-1.5 inline-flex items-center justify-end gap-1.5 rounded-lg active:bg-gray-100 transition-colors">
                    @if($memberUser->avatar_url)
                        <img src="{{ $memberUser->avatar_url }}" alt="{{ $memberUser->name }}" referrerpolicy="no-referrer" class="w-8 h-8 rounded-full object-cover border border-gray-200">
                    @else
                        <span class="w-8 h-8 rounded-full bg-sand-100 border border-sand-200 flex items-center justify-center text-sm font-semibold text-primary-800">
                            {{ $memberInitial }}
                        </span>
                    @endif
                    <svg :class="{ 'rotate-180': accountSheetOpen }" class="w-4 h-4 text-gray-500 transition-transform duration-150" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- Mobile/Tablet Tab Strip --}}
        <nav class="lg:hidden border-t border-gray-100 bg-white" aria-label="Navigasi area member">
            <div class="max-w-5xl mx-auto px-2 sm:px-6 grid grid-cols-4">
                @foreach($navItems as $item)
                    <a href="{{ $item['href'] }}"
                       data-member-tab="{{ $item['key'] }}"
                       class="group relative min-h-[44px] px-1 inline-flex items-center justify-center gap-1 text-sm whitespace-nowrap transition-colors text-gray-500 font-medium hover:text-gray-800 active:text-gray-900 aria-[current=page]:text-primary-700 aria-[current=page]:font-semibold aria-[current=page]:hover:text-primary-700"
                       @if($item['active']) aria-current="page" @endif>
                        <span class="truncate">{{ $item['label'] }}</span>
                        @if($item['has_badge_slot'])
                            <span data-member-badge="{{ $item['key'] }}" @if(! $item['badge']) hidden @endif class="inline-flex items-center">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 shrink-0" aria-hidden="true"></span>
                                @if($item['badge'])
                                    <span class="sr-only">({{ $item['badge_label'] }})</span>
                                @endif
                            </span>
                        @endif
                        <span class="hidden group-aria-[current=page]:block absolute bottom-0 inset-x-3 h-0.5 bg-primary-600 rounded-t-full" aria-hidden="true"></span>
                    </a>
                @endforeach
            </div>
        </nav>
    </header>

    {{-- Main Content --}}
    <main class="flex-1"
          @if($isMemberShellPage)
              data-member-shell
              data-initial-tab="{{ $activeMemberTab }}"
              data-server-time="{{ now()->toIso8601String() }}"
              data-tab-urls='@json($memberTabUrls)'
          @endif>
        <div id="member-tab-panel"
             class="max-w-5xl mx-auto px-4 sm:px-6 py-5 sm:py-7 outline-none"
             @if($isMemberShellPage) tabindex="-1" aria-live="polite" aria-busy="false" @endif>
            @yield('content')
        </div>

        @if($isMemberShellPage)
            <template data-member-skeleton="summary">
                <span class="sr-only">Memuat Ringkasan...</span>
                @include('member.skeletons.summary')
            </template>
            <template data-member-skeleton="bookings">
                <span class="sr-only">Memuat daftar booking...</span>
                @include('member.skeletons.bookings')
            </template>
            <template data-member-skeleton="points">
                <span class="sr-only">Memuat data poin...</span>
                @include('member.skeletons.points')
            </template>
            <template data-member-skeleton="profile">
                <span class="sr-only">Memuat profil...</span>
                @include('member.skeletons.profile')
            </template>
            <template data-member-error>
                <section class="bg-white rounded-xl border border-gray-200/90 px-5 py-8 sm:p-10 text-center max-w-lg mx-auto" role="alert">
                    <div class="w-11 h-11 rounded-full bg-red-50 text-red-600 inline-flex items-center justify-center mx-auto mb-3">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z"/>
                        </svg>
                    </div>
                    <h2 class="text-base font-semibold text-gray-900">Gagal memuat halaman</h2>
                    <p data-member-error-message class="mt-1.5 text-sm text-gray-600">
                        Periksa koneksi internet Anda lalu coba lagi.
                    </p>
                    <div class="mt-5 flex flex-col sm:flex-row items-stretch sm:items-center justify-center gap-2.5">
                        <button type="button"
                                data-member-retry
                                class="min-h-[44px] inline-flex items-center justify-center px-5 py-2.5 bg-primary-600 text-white rounded-lg text-sm font-semibold hover:bg-primary-700 active:scale-[0.98] transition">
                            Coba Lagi
                        </button>
                        <a href="#"
                           data-member-hard-reload
                           class="min-h-[44px] inline-flex items-center justify-center px-5 py-2.5 bg-white text-gray-700 border border-gray-300 rounded-lg text-sm font-semibold hover:bg-gray-50 transition">
                            Muat Ulang Halaman
                        </a>
                    </div>
                </section>
            </template>
        @endif
    </main>

    {{-- Subtle Footer --}}
    <footer class="border-t border-gray-200/70 bg-white/60 py-5 mt-auto">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-gray-500">
            <span>&copy; {{ date('Y') }} Penginapan Kelapa Sawit</span>
            <a href="{{ route('home') }}" class="hover:text-gray-800 transition-colors">Kembali ke halaman utama</a>
        </div>
    </footer>

    {{-- Mobile/Tablet Account Bottom Sheet --}}
    <div x-show="accountSheetOpen" x-cloak
         class="lg:hidden fixed inset-0 z-50 flex flex-col justify-end"
         role="dialog"
         aria-modal="true"
         aria-label="Menu akun">
        {{-- Backdrop --}}
        <div x-show="accountSheetOpen"
             x-transition:enter="ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="accountSheetOpen = false"
             class="fixed inset-0 bg-black/40"></div>

        {{-- Sheet --}}
        <div x-show="accountSheetOpen"
             x-transition:enter="ease-out duration-200"
             x-transition:enter-start="translate-y-full"
             x-transition:enter-end="translate-y-0"
             x-transition:leave="ease-in duration-150"
             x-transition:leave-start="translate-y-0"
             x-transition:leave-end="translate-y-full"
             x-trap.noscroll="accountSheetOpen"
             class="relative bg-white rounded-t-2xl border-t border-gray-200 shadow-xl pb-[max(1rem,env(safe-area-inset-bottom,0px))]">
            <div class="flex justify-center pt-2.5 pb-1" aria-hidden="true">
                <span class="w-10 h-1 rounded-full bg-gray-300"></span>
            </div>

            {{-- User Identity --}}
            <div class="flex items-center gap-3 px-5 py-3.5 border-b border-gray-100">
                @if($memberUser->avatar_url)
                    <img src="{{ $memberUser->avatar_url }}" alt="" referrerpolicy="no-referrer" class="w-10 h-10 rounded-full object-cover border border-gray-200 shrink-0">
                @else
                    <span class="w-10 h-10 rounded-full bg-sand-100 border border-sand-200 flex items-center justify-center text-sm font-semibold text-primary-800 shrink-0">
                        {{ $memberInitial }}
                    </span>
                @endif
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold text-gray-900 truncate">{{ $memberUser->name }}</p>
                    <p class="text-xs text-gray-500 truncate">{{ $memberUser->email }}</p>
                </div>
                <button type="button" @click="accountSheetOpen = false" aria-label="Tutup menu akun"
                        class="min-h-[44px] min-w-[44px] -mr-2 inline-flex items-center justify-center text-gray-400 hover:text-gray-700 rounded-lg">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            {{-- Actions --}}
            <div class="py-1.5">
                <a href="{{ route('home') }}#cari-kamar" @click="accountSheetOpen = false"
                   class="min-h-[48px] px-5 flex items-center gap-3 text-sm font-medium text-gray-800 active:bg-gray-50 transition-colors">
                    <svg class="w-5 h-5 text-primary-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <span>Cari Kamar</span>
                </a>
                <a href="{{ route('member.claim.index') }}" @click="accountSheetOpen = false"
                   class="min-h-[48px] px-5 flex items-center gap-3 text-sm font-medium text-gray-800 active:bg-gray-50 transition-colors">
                    <svg class="w-5 h-5 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Klaim Booking</span>
                </a>
                <a href="{{ route('home') }}" @click="accountSheetOpen = false"
                   class="min-h-[48px] px-5 flex items-center gap-3 text-sm font-medium text-gray-800 active:bg-gray-50 transition-colors">
                    <svg class="w-5 h-5 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    <span>Kembali ke Website</span>
                </a>
            </div>

            <div class="border-t border-gray-100 pt-1.5">
                <button type="button"
                        @click="accountSheetOpen = false; $dispatch('open-confirm', { id: 'member-logout' })"
                        class="w-full min-h-[48px] px-5 flex items-center gap-3 text-sm font-medium text-red-600 active:bg-red-50 transition-colors">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    <span>Keluar dari Akun</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Member Logout Confirmation Modal --}}
    <x-confirm-modal
        id="member-logout"
        title="Keluar dari akun?"
        message="Anda perlu masuk kembali untuk melihat booking dan poin member."
        confirm-text="Ya, Keluar"
        cancel-text="Batal"
        variant="danger"
        form-action="{{ route('logout') }}"
        method="POST"
    />

    @stack('scripts')
</body>
</html>
