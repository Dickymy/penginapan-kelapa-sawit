<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $defaultSeoTitle = \App\Models\Setting::get('seo', 'meta_title', '') ?: 'Penginapan Kelapa Sawit — Penginapan di Kota Bangun II';
        $defaultSeoDescription = \App\Models\Setting::get('seo', 'meta_description', '') ?: 'Penginapan Kelapa Sawit — penginapan satu lantai yang bersih dan tenang di Gunung Kelambu, SP 2, Kota Bangun II. Pesan kamar langsung tanpa perlu akun.';
        $tokoHargaUrl = \App\Support\TokoHargaUrl::url();
    @endphp
    <title>@yield('title', $defaultSeoTitle)</title>
    @yield('meta')
    <meta name="description" content="@yield('meta_description', $defaultSeoDescription)">
    <link rel="canonical" href="{{ url()->current() }}">

    {{-- Open Graph / WhatsApp / Facebook --}}
    @php $defaultOgImage = \App\Support\HeroImage::ogImageUrl(); @endphp
    <meta property="og:site_name" content="Penginapan Kelapa Sawit">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="@yield('title', 'Penginapan Kelapa Sawit — Penginapan Nyaman di Kota Bangun II')">
    <meta property="og:description" content="@yield('meta_description', 'Penginapan bersih, nyaman, dan terjangkau di Kota Bangun II, Kutai Kartanegara. Reservasi mudah langsung online.')">
    <meta property="og:image" content="@yield('og_image', $defaultOgImage)">

    {{-- Twitter Cards --}}
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('title', 'Penginapan Kelapa Sawit — Penginapan Nyaman di Kota Bangun II')">
    <meta name="twitter:description" content="@yield('meta_description', 'Penginapan bersih, nyaman, dan terjangkau di Kota Bangun II, Kutai Kartanegara.')">
    <meta name="twitter:image" content="@yield('og_image', $defaultOgImage)">

    <link rel="icon" href="{{ asset('images/logo.webp') }}" type="image/webp">
    <link rel="manifest" href="{{ asset('manifest.json') }}?v={{ file_exists(public_path('manifest.json')) ? filemtime(public_path('manifest.json')) : '1' }}">
    <link rel="preload" as="image" href="{{ asset('images/logo.webp') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500..700&family=Plus+Jakarta+Sans:ital,wght@0,300..800;1,300..800&display=swap" rel="stylesheet">
    <meta name="theme-color" content="#16a34a">
    {{-- x-cloak harus aktif sebelum Alpine init agar tidak ada flash of unstyled Alpine elements --}}
    <style>[x-cloak] { display: none !important; }</style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @yield('head')
</head>
<body class="min-h-screen flex flex-col bg-white text-gray-800 font-sans" x-data="{ scrollY: 0 }" @scroll.window.passive="scrollY = window.pageYOffset">
    <div id="page-progress-bar"></div>

    {{-- Indikator Status Koneksi (tanpa Mode Offline) --}}
    <div x-data="{
            disconnected: false,
            reconnected: false,
            checking: false,
            dismissed: false,
            reconnectTimer: null,
            async checkServer() {
                if (this.checking) return;
                this.checking = true;
                try {
                    const ctrl = new AbortController();
                    const timer = setTimeout(() => ctrl.abort(), 4500);
                    const res = await fetch('/up?t=' + Date.now(), { method: 'HEAD', cache: 'no-store', signal: ctrl.signal });
                    clearTimeout(timer);
                    if (res.ok) {
                        if (this.disconnected) {
                            this.disconnected = false;
                            this.dismissed = false;
                            this.reconnected = true;
                            clearTimeout(this.reconnectTimer);
                            this.reconnectTimer = setTimeout(() => { this.reconnected = false; }, 2800);
                        }
                        return true;
                    }
                } catch (_) {
                } finally {
                    this.checking = false;
                }
                this.disconnected = true;
                return false;
            },
            init() {
                window.addEventListener('offline', () => {
                    this.dismissed = false;
                    setTimeout(() => {
                        if (!navigator.onLine) this.checkServer();
                    }, 600);
                });
                window.addEventListener('online', () => {
                    this.checkServer();
                });
            }
         }"
         x-cloak
         class="fixed bottom-20 lg:bottom-6 left-4 right-4 sm:right-auto sm:left-6 sm:w-[390px] z-50 pointer-events-none">

        {{-- Pemberitahuan Koneksi Terputus --}}
        <div x-show="disconnected && !dismissed"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="translate-y-3 opacity-0"
             x-transition:enter-end="translate-y-0 opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="translate-y-0 opacity-100"
             x-transition:leave-end="translate-y-3 opacity-0"
             role="status"
             aria-live="polite"
             class="pointer-events-auto bg-white border border-gray-200/95 rounded-xl shadow-[0_8px_28px_rgba(15,23,42,0.10)] p-3.5 sm:p-4 flex items-start gap-3">
            <div class="mt-0.5 text-gray-500 shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M3 3l18 18M8.53 16.11a6 6 0 016.95 0M5 12.55a10.94 10.94 0 015.17-2.39m6.55.9a10.94 10.94 0 012.28 1.49M1.42 9a15.91 15.91 0 014.7-2.88m4.59-1.07A16 16 0 0122.58 9M12 20h.01"/>
                </svg>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-sm font-semibold text-gray-900 leading-snug">Koneksi internet terputus</p>
                <p class="text-xs text-gray-600 mt-0.5 leading-relaxed">Periksa jaringan Wi-Fi atau data seluler Anda sebelum melanjutkan.</p>
                <div class="mt-2.5 flex items-center gap-2">
                    <button type="button"
                            @click="checkServer()"
                            :disabled="checking"
                            class="inline-flex items-center justify-center min-h-[44px] sm:min-h-[36px] px-3.5 py-2 sm:py-1.5 rounded-lg bg-gray-900 hover:bg-gray-800 active:scale-[0.98] text-white text-xs font-semibold transition disabled:opacity-60 cursor-pointer">
                        <span x-show="!checking">Coba lagi</span>
                        <span x-show="checking" x-cloak>Memeriksa...</span>
                    </button>
                    <button type="button"
                            @click="dismissed = true"
                            class="inline-flex items-center justify-center min-h-[44px] sm:min-h-[36px] px-3 py-2 sm:py-1.5 rounded-lg text-xs font-medium text-gray-500 hover:text-gray-800 hover:bg-gray-100 active:bg-gray-200 transition cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>

        {{-- Pemberitahuan Terhubung Kembali --}}
        <div x-show="reconnected && !disconnected"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="translate-y-2 opacity-0"
             x-transition:enter-end="translate-y-0 opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="translate-y-0 opacity-100"
             x-transition:leave-end="translate-y-2 opacity-0"
             role="status"
             aria-live="polite"
             class="pointer-events-auto inline-flex items-center gap-2 bg-gray-900 text-white rounded-xl px-3.5 py-2.5 shadow-lg text-xs sm:text-sm font-medium">
            <svg class="w-4 h-4 text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            <span>Koneksi kembali terhubung</span>
        </div>
    </div>
    {{-- Header (100% Solid White — Tidak Tembus ke Background) --}}
    <header class="site-header-persist bg-white sticky top-0 z-40 border-b border-gray-200/85 transition-shadow duration-200"
            x-data="{ scrolled: false }"
            x-init="scrolled = (window.pageYOffset > 16)"
            @scroll.window.passive="scrolled = (window.pageYOffset > 16)"
            :class="scrolled ? 'shadow-sm' : ''"
            @keydown.escape.window="$store.mobileNav.close()">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                {{-- Logo --}}
                <a href="{{ route('home') }}"
                   class="text-base sm:text-xl font-bold text-primary-800 flex items-center gap-2.5 min-w-0 py-1.5 min-h-[44px]">
                    <img src="{{ asset('images/logo.webp') }}" alt="Logo Penginapan Kelapa Sawit" class="h-8 w-auto object-contain shrink-0">
                    <span class="truncate">Penginapan Kelapa Sawit</span>
                </a>

                {{-- Desktop Nav --}}
                <nav class="hidden lg:flex items-center space-x-1.5 text-sm font-medium" aria-label="Navigasi Utama">
                    <a href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif
                       class="flex items-center gap-1.5 px-3 py-2 rounded-lg transition border-b-2 {{ request()->routeIs('home') ? 'border-primary-600 text-primary-700 bg-primary-50' : 'border-transparent text-gray-700 hover:text-primary-700 hover:bg-gray-50' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        Beranda
                    </a>
                    <a href="{{ route('rooms.index') }}" @if(request()->routeIs('rooms.*')) aria-current="page" @endif
                       class="flex items-center gap-1.5 px-3 py-2 rounded-lg transition border-b-2 {{ request()->routeIs('rooms.*') ? 'border-primary-600 text-primary-700 bg-primary-50' : 'border-transparent text-gray-700 hover:text-primary-700 hover:bg-gray-50' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        Kamar
                    </a>
                    <a href="{{ route('gallery') }}" @if(request()->routeIs('gallery')) aria-current="page" @endif
                       class="flex items-center gap-1.5 px-3 py-2 rounded-lg transition border-b-2 {{ request()->routeIs('gallery') ? 'border-primary-600 text-primary-700 bg-primary-50' : 'border-transparent text-gray-700 hover:text-primary-700 hover:bg-gray-50' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        Galeri
                    </a>
                    @if($tokoHargaUrl !== '')
                    <a href="{{ $tokoHargaUrl }}" target="_blank" rel="noopener noreferrer"
                       class="flex items-center gap-1.5 px-3 py-2 rounded-lg transition border-b-2 border-transparent text-gray-700 hover:text-primary-700 hover:bg-gray-50 whitespace-nowrap">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                        <span>Cek Harga</span>
                    </a>
                    @endif
                    @guest
                    <a href="{{ route('booking.my') }}" @if(request()->routeIs('booking.my') || request()->routeIs('booking.verify*') || request()->routeIs('booking.guest.detail')) aria-current="page" @endif
                       class="flex items-center gap-1.5 px-3 py-2 rounded-lg transition border-b-2 {{ request()->routeIs('booking.my') || request()->routeIs('booking.verify*') || request()->routeIs('booking.guest.detail') ? 'border-primary-600 text-primary-700 bg-primary-50' : 'border-transparent text-gray-700 hover:text-primary-700 hover:bg-gray-50' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                        Booking Saya
                    </a>
                    @endguest

                    {{-- Dropdown Lainnya --}}
                    @php
                        $isLainnyaActive = request()->routeIs('nearby-places') || request()->routeIs('faq') || request()->routeIs('location') || request()->routeIs('contact.*') || request()->routeIs('about') || request()->routeIs('policy');
                    @endphp
                    <div x-data="{ dropdownOpen: false, closeTimeout: null }"
                         class="relative h-full flex items-center"
                         @mouseenter="clearTimeout(closeTimeout); dropdownOpen = true"
                         @mouseleave="closeTimeout = setTimeout(() => dropdownOpen = false, 200)"
                         @click.outside="dropdownOpen = false"
                         @keydown.escape.window="dropdownOpen = false">
                        <button type="button" @click="dropdownOpen = !dropdownOpen" :aria-expanded="dropdownOpen"
                                class="flex items-center gap-1 px-3 py-2 rounded-lg transition border-b-2 cursor-pointer {{ $isLainnyaActive ? 'border-primary-600 text-primary-700 bg-primary-50' : 'border-transparent text-gray-700 hover:text-primary-700 hover:bg-gray-50' }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h.01M12 12h.01M19 12h.01M6 12a1 1 0 11-2 0 1 1 0 012 0zm7 0a1 1 0 11-2 0 1 1 0 012 0zm7 0a1 1 0 11-2 0 1 1 0 012 0z"/></svg>
                            Lainnya
                            <svg class="w-3.5 h-3.5 opacity-70 transition-transform duration-200" :class="dropdownOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>

                        <div x-show="dropdownOpen" x-cloak
                             x-transition:enter="transition ease-out duration-100"
                             x-transition:enter-start="opacity-0 scale-95"
                             x-transition:enter-end="opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-75"
                             x-transition:leave-start="opacity-100 scale-100"
                             x-transition:leave-end="opacity-0 scale-95"
                             class="absolute left-0 top-full pt-1 w-52 z-50">
                            <div class="bg-white rounded-xl shadow-lg border border-gray-100 py-2">
                            
                            <a href="{{ route('nearby-places') }}" @if(request()->routeIs('nearby-places')) aria-current="page" @endif class="flex items-center gap-2 px-4 py-2 text-sm {{ request()->routeIs('nearby-places') ? 'text-primary-700 bg-primary-50 font-semibold' : 'text-gray-700 hover:bg-gray-50 hover:text-primary-600' }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                                Toko &amp; Sekitar
                            </a>
                            @if($tokoHargaUrl !== '')
                            <a href="{{ $tokoHargaUrl }}" target="_blank" rel="noopener noreferrer" class="flex items-center justify-between gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 hover:text-primary-600">
                                <span class="flex items-center gap-2">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                                    Cek Harga Toko
                                </span>
                                <svg class="w-3.5 h-3.5 opacity-55 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                            </a>
                            @endif
                            <a href="{{ route('location') }}" @if(request()->routeIs('location')) aria-current="page" @endif class="flex items-center gap-2 px-4 py-2 text-sm {{ request()->routeIs('location') ? 'text-primary-700 bg-primary-50 font-semibold' : 'text-gray-700 hover:bg-gray-50 hover:text-primary-600' }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                Lokasi
                            </a>
                            <a href="{{ route('faq') }}" @if(request()->routeIs('faq')) aria-current="page" @endif class="flex items-center gap-2 px-4 py-2 text-sm {{ request()->routeIs('faq') ? 'text-primary-700 bg-primary-50 font-semibold' : 'text-gray-700 hover:bg-gray-50 hover:text-primary-600' }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                FAQ
                            </a>
                            <a href="{{ route('contact.create') }}" @if(request()->routeIs('contact.*')) aria-current="page" @endif class="flex items-center gap-2 px-4 py-2 text-sm {{ request()->routeIs('contact.*') ? 'text-primary-700 bg-primary-50 font-semibold' : 'text-gray-700 hover:bg-gray-50 hover:text-primary-600' }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                Hubungi Kami
                            </a>
                            <div class="border-t border-gray-100 my-1"></div>
                            <a href="{{ route('about') }}" @if(request()->routeIs('about')) aria-current="page" @endif class="flex items-center gap-2 px-4 py-2 text-sm {{ request()->routeIs('about') ? 'text-primary-700 bg-primary-50 font-semibold' : 'text-gray-700 hover:bg-gray-50 hover:text-primary-600' }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                Tentang Kami
                            </a>
                            <a href="{{ route('policy') }}" @if(request()->routeIs('policy')) aria-current="page" @endif class="flex items-center gap-2 px-4 py-2 text-sm {{ request()->routeIs('policy') ? 'text-primary-700 bg-primary-50 font-semibold' : 'text-gray-700 hover:bg-gray-50 hover:text-primary-600' }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                Kebijakan
                            </a>
                        </div>
                        </div>
                    </div>

                    <a href="{{ route('home') }}#cari-kamar" class="ml-2 flex items-center gap-1.5 px-4 py-2 bg-primary-600 text-white rounded-lg text-sm font-semibold hover:bg-primary-700 active:scale-[0.98] transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        Cari Kamar
                    </a>
                </nav>

                {{-- Desktop Account --}}
                <div class="hidden lg:flex items-center gap-3">
                    @auth
                        <div x-data="{ accountOpen: false, closeTimeout: null }"
                             class="relative h-full flex items-center"
                             @mouseenter="clearTimeout(closeTimeout); accountOpen = true"
                             @mouseleave="closeTimeout = setTimeout(() => accountOpen = false, 200)"
                             @click.outside="accountOpen = false"
                             @keydown.escape.window="accountOpen = false">
                            <button @click="accountOpen = !accountOpen"
                                    class="flex items-center gap-2 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 rounded-lg transition cursor-pointer">
                                @if(auth()->user()->avatar_url)
                                    <img src="{{ auth()->user()->avatar_url }}" alt="" referrerpolicy="no-referrer" class="w-8 h-8 rounded-full object-cover">
                                @else
                                    <div class="w-8 h-8 rounded-full bg-primary-100 flex items-center justify-center">
                                        <span class="text-sm font-bold text-primary-700">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                                    </div>
                                @endif
                                <span class="hidden xl:inline max-w-[120px] truncate">{{ auth()->user()->name }}</span>
                                <svg :class="accountOpen ? 'rotate-180' : ''" class="w-4 h-4 text-gray-400 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div x-show="accountOpen" x-cloak
                                 x-transition:enter="transition ease-out duration-100"
                                 x-transition:enter-start="opacity-0 scale-95"
                                 x-transition:enter-end="opacity-100 scale-100"
                                 x-transition:leave="transition ease-in duration-75"
                                 x-transition:leave-start="opacity-100 scale-100"
                                 x-transition:leave-end="opacity-0 scale-95"
                                 class="absolute top-full right-0 mt-2 w-52 bg-white rounded-xl shadow-lg border border-gray-100 py-2 z-50 origin-top-right">
                                <a href="{{ route('member.dashboard') }}" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                                    Dashboard
                                </a>
                                <a href="{{ route('member.bookings.index') }}" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                                    Booking Saya
                                </a>
                                <a href="{{ route('member.points.index') }}" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    Poin Saya
                                </a>
                                <a href="{{ route('member.profile.edit') }}" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                    Profil
                                </a>
                                <div class="border-t border-gray-100 my-1"></div>
                                <button type="button" @click="$dispatch('open-confirm', { id: 'member-logout' })"
                                        class="flex items-center gap-2 w-full px-4 py-2 text-sm text-red-600 hover:bg-red-50">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                                    Keluar
                                </button>
                            </div>
                        </div>
                    @else
                        <a href="{{ route('login') }}"
                           class="px-4 py-2 text-sm font-semibold bg-primary-600 text-white hover:bg-primary-700 rounded-lg transition">
                            Masuk
                        </a>
                    @endauth
                </div>

                {{-- Mobile Hamburger --}}
                <button type="button" @click="$store.mobileNav.toggle()" :aria-expanded="$store.mobileNav.open"
                        class="lg:hidden min-w-[44px] min-h-[44px] inline-flex items-center justify-center rounded-xl text-gray-700 hover:bg-gray-100 active:bg-gray-200 transition shrink-0" aria-label="Buka menu navigasi">
                    <svg x-show="!$store.mobileNav.open" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                    <svg x-show="$store.mobileNav.open" x-cloak class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- Mobile Drawer Overlay --}}
        <template x-teleport="body">
            <div x-show="$store.mobileNav.open" x-cloak class="fixed inset-0 z-50 lg:hidden">
            {{-- Backdrop --}}
            <div x-show="$store.mobileNav.open"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @click="$store.mobileNav.close()"
                 class="fixed inset-0 bg-black/50 backdrop-blur-sm"></div>

            {{-- Drawer Panel --}}
            <div x-show="$store.mobileNav.open"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="translate-x-full"
                 x-transition:enter-end="translate-x-0"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="translate-x-0"
                 x-transition:leave-end="translate-x-full"
                 class="fixed inset-y-0 right-0 w-[84vw] max-w-[320px] bg-white shadow-2xl flex flex-col"
                 x-effect="document.body.style.overflow = $store.mobileNav.open ? 'hidden' : ''"
                 x-data="{
                     canScrollDown: false,
                     canScrollUp: false,
                     checkScroll(el) {
                         if (!el) return;
                         this.canScrollDown = (el.scrollHeight - el.scrollTop - el.clientHeight > 15);
                         this.canScrollUp = (el.scrollTop > 15);
                     }
                 }"
                 x-init="
                     $watch('$store.mobileNav.open', val => {
                         if (val) {
                             setTimeout(() => {
                                 checkScroll($refs.navContent);
                             }, 150);
                         }
                     });
                 ">
                {{-- Drawer Header --}}
                <div class="flex items-center justify-between gap-2 px-5 py-3.5 border-b border-gray-100 bg-white shrink-0">
                    <a href="{{ route('home') }}" class="flex items-center gap-2 min-w-0 text-[15px] font-bold text-primary-700">
                        <img src="{{ asset('images/logo.webp') }}" alt="Logo Penginapan Kelapa Sawit" class="h-6 w-auto object-contain shrink-0">
                        <span class="truncate">Penginapan Kelapa Sawit</span>
                    </a>
                    <button type="button" @click="$store.mobileNav.close()" class="min-w-[44px] min-h-[44px] -mr-2 inline-flex items-center justify-center rounded-xl text-gray-500 hover:bg-gray-100 active:bg-gray-200 shrink-0" aria-label="Tutup menu">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                {{-- Relative wrapper for Nav + Scroll indicators --}}
                <div class="relative flex-1 min-h-0 flex flex-col bg-gray-50/50">
                    {{-- Top Scroll Shadow --}}
                    <div x-show="canScrollUp" x-cloak
                         x-transition.opacity.duration.200ms
                         class="pointer-events-none absolute top-0 inset-x-0 h-6 bg-gradient-to-b from-gray-200/60 to-transparent z-10"></div>

                    {{-- Drawer Navigation --}}
                    <nav x-ref="navContent"
                         aria-label="Navigasi Mobile"
                         @scroll="checkScroll($event.target)"
                         class="flex-1 overflow-y-auto px-4 pt-4 pb-12 space-y-1 custom-scrollbar overscroll-contain">
                        {{-- CTA Utama --}}
                        <div class="mb-4 px-1">
                            <a href="{{ route('home') }}#cari-kamar" @click="$store.mobileNav.close()" class="flex items-center justify-center gap-2 w-full min-h-[44px] px-4 py-2.5 bg-primary-600 text-white rounded-xl text-sm font-semibold hover:bg-primary-700 active:scale-[0.98] transition shadow-sm">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                Cari Kamar
                            </a>
                        </div>

                        <p class="px-3 py-1 text-xs font-bold text-primary-700 uppercase tracking-wider">Menu</p>
                        <a href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif @click="$store.mobileNav.close()" class="flex items-center gap-3 px-3 py-2.5 min-h-[44px] rounded-xl text-sm font-medium active:bg-gray-200/70 transition {{ request()->routeIs('home') ? 'text-primary-700 bg-primary-100/60 font-semibold' : 'text-gray-700 hover:bg-gray-100 hover:text-primary-600' }}">
                            <svg class="w-5 h-5 opacity-75 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                            Beranda
                        </a>
                        <a href="{{ route('rooms.index') }}" @if(request()->routeIs('rooms.*')) aria-current="page" @endif @click="$store.mobileNav.close()" class="flex items-center gap-3 px-3 py-2.5 min-h-[44px] rounded-xl text-sm font-medium active:bg-gray-200/70 transition {{ request()->routeIs('rooms.*') ? 'text-primary-700 bg-primary-100/60 font-semibold' : 'text-gray-700 hover:bg-gray-100 hover:text-primary-600' }}">
                            <svg class="w-5 h-5 opacity-75 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                            Kamar
                        </a>
                        <a href="{{ route('gallery') }}" @if(request()->routeIs('gallery')) aria-current="page" @endif @click="$store.mobileNav.close()" class="flex items-center gap-3 px-3 py-2.5 min-h-[44px] rounded-xl text-sm font-medium active:bg-gray-200/70 transition {{ request()->routeIs('gallery') ? 'text-primary-700 bg-primary-100/60 font-semibold' : 'text-gray-700 hover:bg-gray-100 hover:text-primary-600' }}">
                            <svg class="w-5 h-5 opacity-75 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            Galeri
                        </a>
                        <a href="{{ route('nearby-places') }}" @if(request()->routeIs('nearby-places')) aria-current="page" @endif @click="$store.mobileNav.close()" class="flex items-center gap-3 px-3 py-2.5 min-h-[44px] rounded-xl text-sm font-medium active:bg-gray-200/70 transition {{ request()->routeIs('nearby-places') ? 'text-primary-700 bg-primary-100/60 font-semibold' : 'text-gray-700 hover:bg-gray-100 hover:text-primary-600' }}">
                            <svg class="w-5 h-5 opacity-75 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                            Toko &amp; Sekitar
                        </a>
                        @if($tokoHargaUrl !== '')
                        <a href="{{ $tokoHargaUrl }}" target="_blank" rel="noopener noreferrer" @click="$store.mobileNav.close()" class="flex items-center justify-between gap-3 px-3 py-2.5 min-h-[44px] rounded-xl text-sm font-medium text-gray-700 hover:bg-gray-100 hover:text-primary-600 active:bg-gray-200/70 transition">
                            <span class="flex items-center gap-3">
                                <svg class="w-5 h-5 opacity-75 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                                Cek Harga Toko
                            </span>
                            <svg class="w-4 h-4 opacity-50 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                        </a>
                        @endif
                        <a href="{{ route('location') }}" @if(request()->routeIs('location')) aria-current="page" @endif @click="$store.mobileNav.close()" class="flex items-center gap-3 px-3 py-2.5 min-h-[44px] rounded-xl text-sm font-medium active:bg-gray-200/70 transition {{ request()->routeIs('location') ? 'text-primary-700 bg-primary-100/60 font-semibold' : 'text-gray-700 hover:bg-gray-100 hover:text-primary-600' }}">
                            <svg class="w-5 h-5 opacity-75 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            Lokasi
                        </a>

                        @guest
                        <p class="px-3 py-1 pt-5 text-xs font-bold text-primary-700 uppercase tracking-wider">Pesanan Tamu</p>
                        <a href="{{ route('booking.my') }}" @if(request()->routeIs('booking.my') || request()->routeIs('booking.verify*') || request()->routeIs('booking.guest.detail')) aria-current="page" @endif @click="$store.mobileNav.close()" class="flex items-center gap-3 px-3 py-2.5 min-h-[44px] rounded-xl text-sm font-medium active:bg-gray-200/70 transition {{ request()->routeIs('booking.my') || request()->routeIs('booking.verify*') || request()->routeIs('booking.guest.detail') ? 'text-primary-700 bg-primary-100/60 font-semibold' : 'text-gray-700 hover:bg-gray-100 hover:text-primary-600' }}">
                            <svg class="w-5 h-5 opacity-75 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                            Booking Saya
                        </a>
                        @endguest
                        
                        <p class="px-3 py-1 pt-5 text-xs font-bold text-primary-700 uppercase tracking-wider">Bantuan &amp; Info</p>
                        <a href="{{ route('faq') }}" @if(request()->routeIs('faq')) aria-current="page" @endif @click="$store.mobileNav.close()" class="flex items-center gap-3 px-3 py-2.5 min-h-[44px] rounded-xl text-sm font-medium active:bg-gray-200/70 transition {{ request()->routeIs('faq') ? 'text-primary-700 bg-primary-100/60 font-semibold' : 'text-gray-700 hover:bg-gray-100 hover:text-primary-600' }}">
                            <svg class="w-5 h-5 opacity-75 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            FAQ
                        </a>
                        <a href="{{ route('contact.create') }}" @if(request()->routeIs('contact.*')) aria-current="page" @endif @click="$store.mobileNav.close()" class="flex items-center gap-3 px-3 py-2.5 min-h-[44px] rounded-xl text-sm font-medium active:bg-gray-200/70 transition {{ request()->routeIs('contact.*') ? 'text-primary-700 bg-primary-100/60 font-semibold' : 'text-gray-700 hover:bg-gray-100 hover:text-primary-600' }}">
                            <svg class="w-5 h-5 opacity-75 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                            Hubungi Kami
                        </a>
                        <a href="{{ route('about') }}" @if(request()->routeIs('about')) aria-current="page" @endif @click="$store.mobileNav.close()" class="flex items-center gap-3 px-3 py-2.5 min-h-[44px] rounded-xl text-sm font-medium active:bg-gray-200/70 transition {{ request()->routeIs('about') ? 'text-primary-700 bg-primary-100/60 font-semibold' : 'text-gray-700 hover:bg-gray-100 hover:text-primary-600' }}">
                            <svg class="w-5 h-5 opacity-75 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            Tentang Kami
                        </a>
                        <a href="{{ route('policy') }}" @if(request()->routeIs('policy')) aria-current="page" @endif @click="$store.mobileNav.close()" class="flex items-center gap-3 px-3 py-2.5 min-h-[44px] rounded-xl text-sm font-medium active:bg-gray-200/70 transition {{ request()->routeIs('policy') ? 'text-primary-700 bg-primary-100/60 font-semibold' : 'text-gray-700 hover:bg-gray-100 hover:text-primary-600' }}">
                            <svg class="w-5 h-5 opacity-75 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            Kebijakan
                        </a>
                    </nav>

                    {{-- Bottom Scroll Fade --}}
                    <div x-show="canScrollDown" x-cloak
                         x-transition.opacity.duration.200ms
                         class="pointer-events-none absolute bottom-0 inset-x-0 h-14 bg-gradient-to-t from-white via-white/85 to-transparent z-10"></div>

                    {{-- Scroll Down Indicator Floating Pill --}}
                    <button type="button"
                         x-show="canScrollDown" x-cloak
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-150"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 translate-y-2"
                         @click="$refs.navContent.scrollBy({ top: 160, behavior: 'smooth' })"
                         class="absolute bottom-2.5 left-1/2 -translate-x-1/2 z-20 inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-white text-primary-700 text-xs font-semibold rounded-full shadow-md border border-primary-200 hover:bg-primary-50 active:scale-95 transition cursor-pointer select-none whitespace-nowrap">
                        <span>Lihat menu lain</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                </div>

                {{-- Drawer Footer (Account) --}}
                <div class="border-t border-gray-200/80 px-4 pt-3.5 pb-[calc(1.5rem+env(safe-area-inset-bottom,0px))] bg-white shrink-0">
                    @auth
                        <div x-data="{ accountMenuOpen: false }" class="bg-gray-50 rounded-xl overflow-hidden border border-gray-100 shadow-sm">
                            {{-- User Identity Button (Accordion trigger) --}}
                            <button type="button" @click="accountMenuOpen = !accountMenuOpen" :aria-expanded="accountMenuOpen" class="w-full flex items-center justify-between gap-2 p-3 transition hover:bg-gray-100 active:bg-gray-200/60">
                                <div class="flex items-center gap-3 text-left min-w-0 flex-1">
                                    @if(auth()->user()->avatar_url)
                                        <img src="{{ auth()->user()->avatar_url }}" alt="" referrerpolicy="no-referrer" class="w-10 h-10 rounded-full object-cover shadow-sm shrink-0">
                                    @else
                                        <div class="w-10 h-10 rounded-full bg-primary-100 flex items-center justify-center shadow-sm shrink-0">
                                            <span class="text-sm font-bold text-primary-700">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                                        </div>
                                    @endif
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-bold text-gray-900 truncate">{{ auth()->user()->name }}</p>
                                        <p class="text-xs text-gray-500 truncate">{{ auth()->user()->email }}</p>
                                    </div>
                                </div>
                                <svg :class="{'rotate-180': accountMenuOpen}" class="w-5 h-5 text-gray-400 transition-transform duration-200 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            
                            {{-- Collapsed Menu --}}
                            <div x-show="accountMenuOpen" x-cloak
                                 x-transition:enter="transition ease-out duration-200"
                                 x-transition:enter-start="opacity-0 -translate-y-2"
                                 x-transition:enter-end="opacity-100 translate-y-0"
                                 class="bg-white border-t border-gray-100">
                                <div class="p-2 space-y-1">
                                    <a href="{{ route('member.dashboard') }}" @click="$store.mobileNav.close()" class="flex items-center gap-3 px-3 py-2.5 min-h-[44px] rounded-lg text-sm font-medium text-gray-700 hover:bg-primary-50 hover:text-primary-700 transition-colors">
                                        <svg class="w-4 h-4 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                                        Dashboard
                                    </a>
                                    <a href="{{ route('member.bookings.index') }}" @click="$store.mobileNav.close()" class="flex items-center gap-3 px-3 py-2.5 min-h-[44px] rounded-lg text-sm font-medium text-gray-700 hover:bg-primary-50 hover:text-primary-700 transition-colors">
                                        <svg class="w-4 h-4 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                                        Booking Saya
                                    </a>
                                    <a href="{{ route('member.points.index') }}" @click="$store.mobileNav.close()" class="flex items-center gap-3 px-3 py-2.5 min-h-[44px] rounded-lg text-sm font-medium text-gray-700 hover:bg-primary-50 hover:text-primary-700 transition-colors">
                                        <svg class="w-4 h-4 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        Poin Saya
                                    </a>
                                    <a href="{{ route('member.profile.edit') }}" @click="$store.mobileNav.close()" class="flex items-center gap-3 px-3 py-2.5 min-h-[44px] rounded-lg text-sm font-medium text-gray-700 hover:bg-primary-50 hover:text-primary-700 transition-colors">
                                        <svg class="w-4 h-4 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                        Profil
                                    </a>
                                    <div class="border-t border-gray-100 my-1 mx-2"></div>
                                    <button type="button" @click="$store.mobileNav.close(); $dispatch('open-confirm', { id: 'member-logout' })"
                                            class="flex items-center gap-3 w-full px-3 py-2.5 min-h-[44px] rounded-lg text-sm font-medium text-red-600 hover:bg-red-50 transition-colors">
                                        <svg class="w-4 h-4 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                                        Keluar
                                    </button>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="space-y-2.5">
                            <p class="text-xs text-gray-500 leading-relaxed">Simpan riwayat booking dan kumpulkan poin diskon.</p>
                            <div class="grid grid-cols-2 gap-2.5">
                                <a href="{{ route('login') }}" @click="$store.mobileNav.close()" class="flex items-center justify-center min-h-[44px] px-4 py-2.5 text-sm font-semibold text-white bg-primary-600 rounded-xl hover:bg-primary-700 active:scale-[0.98] transition shadow-xs">
                                    Masuk
                                </a>
                                <a href="{{ route('register') }}" @click="$store.mobileNav.close()" class="flex items-center justify-center min-h-[44px] px-4 py-2.5 text-sm font-semibold text-gray-700 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 active:scale-[0.98] transition">
                                    Daftar
                                </a>
                            </div>
                        </div>
                    @endauth
                </div>
            </div>
            </div>
        </template>
    </header>

    {{-- Toast Component --}}
    <x-toast />

    {{-- Content --}}
    <main class="flex-1">
        @yield('content')
    </main>

    {{-- Footer --}}
    @php
        $footerPhone = \App\Models\Setting::get('contact', 'phone') ?: \App\Models\Setting::get('contact', 'whatsapp', '');
        $footerWaUrl = \App\Support\WhatsApp::url(\App\Models\Setting::get('contact', 'whatsapp', ''), 'Halo, saya ingin bertanya tentang Penginapan Kelapa Sawit.');
        $footerEmail = \App\Models\Setting::get('contact', 'email', 'penginapankelapasawit@gmail.com');
        $footerAddress = \App\Models\Setting::get('contact', 'address', 'Kota Bangun II, Kec. Kota Bangun, Kab. Kutai Kartanegara, Kalimantan Timur');
    @endphp
    <footer class="bg-gray-900 border-t border-gray-800 text-gray-400 safe-area-bottom @yield('footer_class')">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 lg:py-16">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8 text-sm">
                {{-- Property Branding --}}
                <div>
                    <a href="{{ route('home') }}" class="text-xl sm:text-2xl font-bold text-white flex items-center gap-2.5 mb-4">
                        <div class="bg-white p-1 rounded-lg flex items-center justify-center shrink-0">
                            <img src="{{ asset('images/logo.webp') }}" alt="Logo Penginapan Kelapa Sawit" class="h-8 w-auto object-contain">
                        </div>
                        <span>{{ \App\Models\Setting::get('general', 'property_name', 'Penginapan Kelapa Sawit') }}</span>
                    </a>
                    <p class="text-gray-400 mb-6 leading-relaxed">
                        Penginapan bersih dan tenang di Kota Bangun II, Kutai Kartanegara.
                    </p>
                    <div class="flex items-center gap-3">
                        <a href="https://www.instagram.com/penginapan_kelapa_sawit?igsi=cmt4djJmdjRpbHFw" target="_blank" rel="noopener noreferrer" aria-label="Instagram Penginapan Kelapa Sawit" class="w-11 h-11 rounded-full bg-gray-800 flex items-center justify-center text-gray-300 hover:bg-primary-600 hover:text-white transition-all duration-300">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
                        </a>
                        <a href="https://www.facebook.com/share/1TYA8LBaTt/?mibextid=wwXIfr" target="_blank" rel="noopener noreferrer" aria-label="Facebook Penginapan Kelapa Sawit" class="w-11 h-11 rounded-full bg-gray-800 flex items-center justify-center text-gray-300 hover:bg-primary-600 hover:text-white transition-all duration-300">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M22.675 0h-21.35c-.732 0-1.325.593-1.325 1.325v21.351c0 .731.593 1.324 1.325 1.324h11.495v-9.294h-3.128v-3.622h3.128v-2.671c0-3.1 1.893-4.788 4.659-4.788 1.325 0 2.463.099 2.795.143v3.24l-1.918.001c-1.504 0-1.795.715-1.795 1.763v2.313h3.587l-.467 3.622h-3.12v9.293h6.116c.73 0 1.323-.593 1.323-1.325v-21.35c0-.732-.593-1.325-1.325-1.325z"/></svg>
                        </a>
                    </div>
                </div>

                {{-- Quick Links --}}
                <div>
                    <h3 class="text-white font-semibold text-xs uppercase tracking-widest mb-4">Tautan Cepat</h3>
                    <nav class="flex flex-col gap-0.5" aria-label="Tautan Cepat">
                        <a href="{{ route('rooms.index') }}" class="group flex items-center justify-between px-2 py-2.5 -mx-2 min-h-[44px] rounded-lg hover:bg-gray-800/50 transition-colors">
                            <span class="text-sm text-gray-300 group-hover:text-white transition-colors">Kamar</span>
                            <svg class="w-4 h-4 text-gray-500 group-hover:text-primary-500 group-hover:translate-x-1 transition-all" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </a>
                        <a href="{{ route('gallery') }}" class="group flex items-center justify-between px-2 py-2.5 -mx-2 min-h-[44px] rounded-lg hover:bg-gray-800/50 transition-colors">
                            <span class="text-sm text-gray-300 group-hover:text-white transition-colors">Galeri</span>
                            <svg class="w-4 h-4 text-gray-500 group-hover:text-primary-500 group-hover:translate-x-1 transition-all" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </a>
                        <a href="{{ route('nearby-places') }}" class="group flex items-center justify-between px-2 py-2.5 -mx-2 min-h-[44px] rounded-lg hover:bg-gray-800/50 transition-colors">
                            <span class="text-sm text-gray-300 group-hover:text-white transition-colors">Toko &amp; Sekitar</span>
                            <svg class="w-4 h-4 text-gray-500 group-hover:text-primary-500 group-hover:translate-x-1 transition-all" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </a>
                        @if($tokoHargaUrl !== '')
                        <a href="{{ $tokoHargaUrl }}" target="_blank" rel="noopener noreferrer" class="group flex items-center justify-between px-2 py-2.5 -mx-2 min-h-[44px] rounded-lg hover:bg-gray-800/50 transition-colors">
                            <span class="text-sm text-gray-300 group-hover:text-white transition-colors">Cek Harga Toko</span>
                            <svg class="w-4 h-4 text-gray-500 group-hover:text-primary-500 group-hover:translate-x-1 transition-all" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                        </a>
                        @endif
                        <a href="{{ route('faq') }}" class="group flex items-center justify-between px-2 py-2.5 -mx-2 min-h-[44px] rounded-lg hover:bg-gray-800/50 transition-colors">
                            <span class="text-sm text-gray-300 group-hover:text-white transition-colors">FAQ</span>
                            <svg class="w-4 h-4 text-gray-500 group-hover:text-primary-500 group-hover:translate-x-1 transition-all" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </a>
                        <a href="{{ route('policy') }}" class="group flex items-center justify-between px-2 py-2.5 -mx-2 min-h-[44px] rounded-lg hover:bg-gray-800/50 transition-colors">
                            <span class="text-sm text-gray-300 group-hover:text-white transition-colors">Kebijakan</span>
                            <svg class="w-4 h-4 text-gray-500 group-hover:text-primary-500 group-hover:translate-x-1 transition-all" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    </nav>
                </div>

                {{-- Contact Info --}}
                <div>
                    <h3 class="text-white font-semibold text-xs uppercase tracking-widest mb-4">Hubungi Kami</h3>
                    <ul class="flex flex-col gap-2">
                        <li>
                            @if($footerWaUrl)
                            <a href="{{ $footerWaUrl }}" target="_blank" rel="noopener noreferrer" class="flex items-center gap-3 py-1.5 min-h-[44px] text-gray-300 hover:text-white transition-colors group">
                                <div class="w-9 h-9 rounded-full bg-gray-800/80 flex items-center justify-center group-hover:bg-primary-600 transition-colors shrink-0">
                                    <svg class="w-4 h-4 text-gray-300 group-hover:text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                </div>
                                <span class="text-sm">Telepon / WhatsApp</span>
                            </a>
                            @elseif($footerPhone)
                            <a href="tel:{{ $footerPhone }}" class="flex items-center gap-3 py-1.5 min-h-[44px] text-gray-300 hover:text-white transition-colors group">
                                <div class="w-9 h-9 rounded-full bg-gray-800/80 flex items-center justify-center group-hover:bg-primary-600 transition-colors shrink-0">
                                    <svg class="w-4 h-4 text-gray-300 group-hover:text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                </div>
                                <span class="text-sm">Telepon / WhatsApp</span>
                            </a>
                            @else
                            <a href="{{ route('contact.create') }}" class="flex items-center gap-3 py-1.5 min-h-[44px] text-gray-300 hover:text-white transition-colors group">
                                <div class="w-9 h-9 rounded-full bg-gray-800/80 flex items-center justify-center group-hover:bg-primary-600 transition-colors shrink-0">
                                    <svg class="w-4 h-4 text-gray-300 group-hover:text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                </div>
                                <span class="text-sm">Hubungi Penginapan</span>
                            </a>
                            @endif
                        </li>
                        <li>
                            <a href="mailto:{{ $footerEmail }}" class="flex items-center gap-3 py-1.5 min-h-[44px] text-gray-300 hover:text-white transition-colors group">
                                <div class="w-9 h-9 rounded-full bg-gray-800/80 flex items-center justify-center group-hover:bg-primary-600 transition-colors shrink-0">
                                    <svg class="w-4 h-4 text-gray-300 group-hover:text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                </div>
                                <span class="text-sm">Kirim Email</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('location') }}" class="flex items-start gap-3 py-1.5 text-gray-300 hover:text-white transition-colors group">
                                <div class="mt-0.5 w-9 h-9 rounded-full bg-gray-800/80 flex items-center justify-center group-hover:bg-primary-600 transition-colors shrink-0">
                                    <svg class="w-4 h-4 text-gray-300 group-hover:text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                </div>
                                <span class="text-xs leading-relaxed pt-1 min-w-0">{{ $footerAddress }}</span>
                            </a>
                        </li>
                    </ul>
                </div>
                
                {{-- Payments & Support --}}
                <div>
                    <h3 class="text-white font-semibold text-xs uppercase tracking-widest mb-4">Pembayaran &amp; Dukungan</h3>
                    <p class="text-gray-400 mb-4 leading-relaxed">Menerima pembayaran via Transfer Bank, QRIS, dan E-Wallet.</p>
                    <div class="flex flex-wrap gap-2 mb-5">
                        <div class="bg-gray-800 px-3 py-1.5 rounded-lg border border-gray-700 text-xs font-semibold text-gray-200">Transfer Bank</div>
                        <div class="bg-gray-800 px-3 py-1.5 rounded-lg border border-gray-700 text-xs font-semibold text-gray-200">QRIS</div>
                        <div class="bg-gray-800 px-3 py-1.5 rounded-lg border border-gray-700 text-xs font-semibold text-gray-200">E-Wallet</div>
                    </div>
                    <div class="p-4 bg-gray-800 rounded-xl border border-gray-700 flex items-start gap-3">
                        <svg class="w-6 h-6 text-green-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <div>
                            <h4 class="text-white font-medium text-sm">Resepsionis Setiap Hari</h4>
                            <p class="text-xs text-gray-300 mt-1">Staf di lokasi siap bantu kalau ada keperluan selama menginap.</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="mt-10 pt-6 border-t border-gray-800 text-center md:text-left">
                <div class="text-sm text-gray-400">
                    &copy; {{ date('Y') }} {{ \App\Models\Setting::get('general', 'property_name', 'Penginapan Kelapa Sawit') }}. Seluruh hak cipta dilindungi.
                </div>
            </div>
        </div>
    </footer>

    {{-- Member Logout Confirmation Modal --}}
    @auth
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
    @endauth

    {{-- Scroll-to-Top Floating Button --}}
    <button type="button"
            x-data
            x-show="scrollY > 350"
            x-cloak
            @click="window.scrollTo({ top: 0, behavior: 'smooth' })"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-4 scale-90"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 translate-y-4 scale-90"
            class="fixed right-4 md:right-6 @yield('scroll_top_bottom', 'bottom-6 md:bottom-8') z-30 w-11 h-11 rounded-full bg-white/95 hover:bg-white text-primary-700 shadow-lg border border-gray-100 backdrop-blur-xs flex items-center justify-center transition-transform hover:scale-110 active:scale-95 focus:outline-none focus:ring-2 focus:ring-primary-500/40 cursor-pointer"
            aria-label="Kembali ke atas">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 10l7-7m0 0l7 7m-7-7v18"/>
        </svg>
    </button>

    @stack('scripts')
    <script>
        (function () {
            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.getRegistrations().then(function (regs) {
                    regs.forEach(function (reg) {
                        reg.unregister();
                    });
                }).catch(function () {});
            }
            if ('caches' in window) {
                caches.keys().then(function (keys) {
                    keys.forEach(function (key) {
                        caches.delete(key);
                    });
                }).catch(function () {});
            }
        })();
    </script>
</body>
</html>
