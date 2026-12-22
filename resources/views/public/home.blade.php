@extends('layouts.public')

@section('title', $propertyName . ' — Penginapan di Kota Bangun II')
@section('meta_description', 'Penginapan Kelapa Sawit — penginapan satu lantai yang bersih dan tenang di Gunung Kelambu, SP 2, Kota Bangun II. Pesan kamar langsung tanpa akun.')

@section('content')
@php
    $heroWords = preg_split('/\s+/u', trim((string) $propertyName), -1, PREG_SPLIT_NO_EMPTY) ?: [$propertyName];
@endphp

{{-- Hero Beranda: Latar Hijau Tenang (tanpa motif/parallax) + Fokus Harga Kamar --}}
<section class="relative isolate bg-[#174d38] text-white pt-14 pb-24 sm:pt-20 sm:pb-28 lg:pt-24 lg:pb-32 overflow-hidden">
    <x-hero-background />

    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="max-w-2xl hero-stagger">
            <div class="flex items-center gap-2.5 mb-4" style="--stagger: 0;">
                <span class="w-7 h-[1.5px] bg-earth-300 shrink-0 eyebrow-rule" aria-hidden="true"></span>
                <p class="text-xs sm:text-sm font-medium tracking-[0.08em] uppercase text-[#f3dfc1]">
                    Kota Bangun II &middot; Kutai Kartanegara, Kalimantan Timur
                </p>
            </div>

            <h1 class="font-display text-3xl sm:text-5xl lg:text-[3.6rem] font-semibold tracking-[-0.02em] leading-[1.12] text-sand-50 text-balance" style="--stagger: 1;">
                <span class="sr-only">{{ $propertyName }}</span>
                <span aria-hidden="true">
                    @foreach($heroWords as $wIndex => $word)
                        <span class="title-word-mask"><span class="title-word" style="--word-index: {{ $wIndex }};">{{ $word }}</span></span>{{ !$loop->last ? ' ' : '' }}
                    @endforeach
                </span>
            </h1>

            <p class="mt-4 text-sm sm:text-base lg:text-lg text-sand-100/90 max-w-xl leading-relaxed text-pretty" style="--stagger: 2;">
                @if(filled($shortDescription))
                    {{ $shortDescription }}
                @else
                    Penginapan satu lantai yang tenang dan bersih di Gunung Kelambu, SP 2, Kota Bangun II. Parkir langsung di halaman, sebelah Toko Sembako Arkhan.
                @endif
            </p>

            {{-- Hanya Menampilkan Harga Kamar Mulai Dari --}}
            @if($cheapestPrice)
                <div class="mt-6" style="--stagger: 3;">
                    <div class="hero-price-badge inline-flex flex-col gap-0.5 pl-3.5 py-0.5">
                        <span class="text-[11px] sm:text-xs font-semibold uppercase tracking-[0.12em] text-[#f3dfc1]">Mulai dari</span>
                        <div class="flex items-baseline gap-1.5 flex-wrap">
                            <strong class="font-display text-3xl sm:text-4xl font-semibold text-white tracking-tight leading-none tabular-nums">Rp{{ number_format($cheapestPrice, 0, ',', '.') }}</strong>
                            <span class="text-xs sm:text-sm font-medium text-sand-100/80">/ malam</span>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Hero CTA Buttons --}}
            <div class="mt-7 sm:mt-8 flex flex-col sm:flex-row items-stretch sm:items-center gap-3" style="--stagger: 4;">
                <a href="#cari-kamar"
                   class="inline-flex items-center justify-center gap-2 min-h-[46px] px-7 py-3 bg-primary-600 text-white rounded-xl text-sm sm:text-base font-semibold hover:bg-primary-500 active:scale-[0.98] transition">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <span>Cari Kamar</span>
                </a>
                <a href="{{ route('location') }}"
                   class="inline-flex items-center justify-center gap-2 min-h-[46px] px-7 py-3 border border-[#f3dfc1]/35 bg-white/[0.07] text-sand-50 rounded-xl text-sm sm:text-base font-semibold hover:bg-white/[0.14] hover:border-[#f3dfc1]/55 active:scale-[0.98] transition">
                    <svg class="w-4 h-4 text-[#f3dfc1] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>Lihat Lokasi</span>
                </a>
            </div>
        </div>
    </div>

    {{-- Pembatas Lengkung Halus Menyatu ke Kanvas Hangat Beranda (#f6f3eb) --}}
    <div class="absolute inset-x-0 bottom-0 z-10 pointer-events-none select-none overflow-hidden leading-none" aria-hidden="true">
        <svg class="block w-full h-8 sm:h-11 lg:h-14 -mb-px" viewBox="0 0 1440 64" fill="none" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M0 24C340 56 1100 56 1440 24V64H0V24Z" fill="#f6f3eb"/>
        </svg>
    </div>
</section>

{{-- Kanvas Halaman Utama Bernuansa Hangat & Teduh (Bebas Silau Putih Polos) --}}
<div class="home-canvas">
    <div class="home-search-aura pb-10 sm:pb-14">
        {{-- Search Availability --}}
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-10 sm:-mt-14 relative z-20 scroll-mt-20 md:scroll-mt-28"
                 id="cari-kamar"
                 x-data="{ highlight: false }"
                 @click.document="if ($event.target.closest('a[href$=\'#cari-kamar\']')) { highlight = false; setTimeout(() => highlight = true, 50); setTimeout(() => highlight = false, 1800) }"
                 x-init="if(window.location.hash === '#cari-kamar') { setTimeout(() => highlight = true, 350); setTimeout(() => highlight = false, 2000) }">
            <div :class="highlight ? 'ring-2 ring-primary-600 ring-offset-2' : ''"
                 class="bg-white rounded-2xl p-5 sm:p-6 lg:p-7 border border-sand-200/95 shadow-[0_6px_18px_-6px_rgba(9,29,18,0.08),0_24px_52px_-18px_rgba(9,29,18,0.15)] transition-shadow duration-300">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4 pb-3.5 border-b border-sand-100">
                    <h2 class="text-base sm:text-lg font-semibold text-gray-900 flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-xl bg-primary-50 border border-primary-100 text-primary-700 inline-flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        </span>
                        <span>Cari Kamar Tersedia</span>
                    </h2>
                    <p class="text-xs text-gray-500">Pilih tanggal check-in dan check-out untuk cek kamar yang kosong</p>
                </div>
                <form action="{{ route('availability.search') }}" method="GET"
                      class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end"
                      x-data="{
                          submitting: false,
                          checkIn: @js((string) request('check_in', old('check_in', date('Y-m-d')))),
                          checkOut: @js((string) request('check_out', old('check_out', date('Y-m-d', strtotime('+1 day'))))),
                          guestCount: {{ max(1, min(4, (int) request('guest_count', old('guest_count', 1)))) }},
                          error: '',
                          get minCheckOut() {
                              if (!this.checkIn) return @js(date('Y-m-d', strtotime('+1 day')));
                              const next = new Date(this.checkIn + 'T00:00:00');
                              if (Number.isNaN(next.getTime())) return @js(date('Y-m-d', strtotime('+1 day')));
                              next.setDate(next.getDate() + 1);
                              return `${next.getFullYear()}-${String(next.getMonth() + 1).padStart(2, '0')}-${String(next.getDate()).padStart(2, '0')}`;
                          },
                          adjustCheckOut() {
                              if (!this.checkIn) return;
                              const minCheckOut = this.minCheckOut;
                              if (!this.checkOut || this.checkOut <= this.checkIn) {
                                  this.checkOut = minCheckOut;
                              }
                          },
                          increment() { if (this.guestCount < 4) this.guestCount++; },
                          decrement() { if (this.guestCount > 1) this.guestCount--; }
                      }"
                      @submit.prevent="
                          error = '';
                          if (!checkIn) { error = 'Pilih tanggal check-in terlebih dahulu.'; return; }
                          if (!checkOut) { error = 'Pilih tanggal check-out terlebih dahulu.'; return; }
                          if (checkOut <= checkIn) { error = 'Tanggal check-out harus setelah tanggal check-in.'; return; }
                          submitting = true;
                          window.pksSubmit($el);
                      "
                      @pageshow.window="submitting = false"
                      x-init="$watch('checkIn', () => adjustCheckOut())">
                    <template x-if="error">
                        <p class="md:col-span-4 text-sm text-red-700 bg-red-50 border border-red-200 rounded-xl px-3.5 py-2.5" x-text="error"></p>
                    </template>
                    <div>
                        <label for="check_in" class="block text-sm font-medium text-gray-700 mb-1.5">Check-in <span class="text-red-500">*</span></label>
                        <input type="date" name="check_in" id="check_in" min="{{ date('Y-m-d') }}" required
                               x-model="checkIn"
                               class="w-full min-h-[44px] py-2.5 px-3.5 text-base sm:text-sm border-gray-300 rounded-xl shadow-xs focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                    </div>
                    <div>
                        <label for="check_out" class="block text-sm font-medium text-gray-700 mb-1.5">Check-out <span class="text-red-500">*</span></label>
                        <input type="date" name="check_out" id="check_out" :min="minCheckOut" required
                               x-model="checkOut"
                               class="w-full min-h-[44px] py-2.5 px-3.5 text-base sm:text-sm border-gray-300 rounded-xl shadow-xs focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                    </div>
                    <div>
                        <label for="guest_count" class="block text-sm font-medium text-gray-700 mb-1.5">Jumlah Tamu</label>
                        <div class="flex items-center min-h-[44px] border border-gray-300 rounded-xl shadow-xs overflow-hidden bg-white">
                            <button type="button" @click="decrement()"
                                    class="min-w-[44px] min-h-[44px] inline-flex items-center justify-center text-gray-700 hover:bg-gray-100 active:bg-gray-200 transition text-lg font-bold"
                                    :class="guestCount <= 1 && 'opacity-40 cursor-not-allowed'"
                                    :disabled="guestCount <= 1" aria-label="Kurangi tamu">−</button>
                            <input type="number" id="guest_count" name="guest_count" x-model="guestCount" min="1" max="4" readonly
                                   class="flex-1 text-center border-0 focus:ring-0 text-base sm:text-sm font-semibold py-2.5 bg-transparent [-moz-appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                            <button type="button" @click="increment()"
                                    class="min-w-[44px] min-h-[44px] inline-flex items-center justify-center text-gray-700 hover:bg-gray-100 active:bg-gray-200 transition text-lg font-bold"
                                    :class="guestCount >= 4 && 'opacity-40 cursor-not-allowed'"
                                    :disabled="guestCount >= 4" aria-label="Tambah tamu">+</button>
                        </div>
                    </div>
                    <div>
                        <button type="submit"
                                :disabled="submitting"
                                class="w-full min-h-[44px] px-4 py-2.5 bg-primary-600 text-white rounded-xl text-sm font-semibold hover:bg-primary-700 active:scale-[0.98] transition disabled:opacity-60 disabled:cursor-not-allowed inline-flex items-center justify-center shadow-[0_4px_14px_-4px_rgba(22,163,74,0.45)]">
                            <svg x-show="submitting" x-cloak class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span x-show="!submitting">Cari Kamar</span>
                            <span x-show="submitting" x-cloak>Mencari...</span>
                        </button>
                    </div>
                    <p x-show="guestCount > 2" x-cloak
                       class="md:col-span-4 text-xs text-amber-900 bg-amber-50 border border-amber-200/80 rounded-xl px-3.5 py-2 leading-relaxed">
                        Untuk jumlah tamu yang melebihi kapasitas standar kamar, kamar yang tersedia tetap dapat dipesan dengan tambahan <strong>Extra Bed</strong> di halaman pemesanan.
                    </p>
                </form>
            </div>
        </section>

        {{-- Booking Options --}}
        @guest
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-12 sm:pt-16">
            <div class="mb-5 sm:mb-6 reveal-heading">
                <h2 class="font-display text-xl sm:text-2xl font-semibold text-gray-900">Pesan langsung atau pakai akun member</h2>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5">
                <div class="bg-white border border-sand-200/95 rounded-2xl p-5 sm:p-6 flex flex-col justify-between shadow-[0_4px_18px_-8px_rgba(9,29,18,0.08)] reveal-card" style="--card-index: 0;">
                    <div>
                        <span class="text-xs font-semibold uppercase tracking-[0.12em] text-earth-700">Tanpa Akun</span>
                        <h3 class="text-lg font-semibold text-gray-900 mt-1">Pesan Langsung</h3>
                        <p class="text-sm text-gray-600 mt-1.5 leading-relaxed">Tidak perlu daftar. Pilih tanggal, isi nama dan nomor WhatsApp, lalu bayar.</p>
                    </div>
                    <div class="mt-5">
                        <a href="#cari-kamar" class="inline-flex items-center justify-center w-full sm:w-auto min-h-[44px] px-5 py-2.5 bg-primary-600 text-white rounded-xl text-sm font-semibold hover:bg-primary-700 active:scale-[0.98] transition">
                            Cari Kamar
                        </a>
                    </div>
                </div>
                <div class="bg-white/85 border border-sand-200/95 rounded-2xl p-5 sm:p-6 flex flex-col justify-between shadow-[0_4px_18px_-8px_rgba(9,29,18,0.06)] reveal-card" style="--card-index: 1;">
                    <div>
                        <span class="text-xs font-semibold uppercase tracking-[0.12em] text-primary-700">Member &amp; Poin</span>
                        <h3 class="text-lg font-semibold text-gray-900 mt-1">Masuk sebagai Member</h3>
                        <p class="text-sm text-gray-600 mt-1.5 leading-relaxed">Riwayat booking dan invoice selalu tersimpan, plus kumpulkan poin potongan harga setiap kali menginap.</p>
                    </div>
                    <div class="mt-5">
                        <a href="{{ route('login') }}" class="inline-flex items-center justify-center w-full sm:w-auto min-h-[44px] px-5 py-2.5 bg-white border border-sand-300 text-gray-800 rounded-xl text-sm font-semibold hover:bg-sand-50 active:scale-[0.98] transition">
                            Masuk / Daftar
                        </a>
                    </div>
                </div>
            </div>
        </section>
        @endguest
    </div>

    {{-- Room Types: Pita Sage-Linen Teduh + Hanya Nama Kamar & Harga --}}
    @if($roomTypes->isNotEmpty())
    <section class="relative home-band-sage border-y border-[#d6e3da]/90 py-12 sm:py-16 overflow-hidden">
        <div class="absolute inset-0 surface-grain opacity-[0.03] pointer-events-none" aria-hidden="true"></div>
        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-6 sm:mb-8 reveal-heading">
                <div>
                    <div class="flex items-center gap-2.5 mb-2">
                        <span class="w-5 h-px bg-earth-600" aria-hidden="true"></span>
                        <span class="text-xs font-semibold uppercase tracking-[0.14em] text-earth-700">Kamar Kami</span>
                    </div>
                    <h2 class="font-display text-2xl sm:text-3xl font-semibold text-gray-900">Pilihan Kamar</h2>
                    <p class="text-sm sm:text-base text-gray-600 mt-1">Semua kamar di lantai satu, tinggal pilih ukuran tempat tidur yang pas.</p>
                </div>
                <a href="{{ route('rooms.index') }}" class="inline-flex items-center gap-1.5 min-h-[44px] sm:min-h-0 text-sm font-semibold text-primary-700 hover:text-primary-800 hover:underline underline-offset-4 shrink-0">
                    <span>Lihat Semua Kamar</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5 sm:gap-6">
                @foreach($roomTypes as $type)
                <article class="bg-white rounded-2xl border border-sand-200/90 shadow-[0_4px_14px_-4px_rgba(9,29,18,0.06),0_16px_32px_-18px_rgba(9,29,18,0.12)] hover:border-primary-700/25 hover:shadow-[0_8px_22px_-6px_rgba(9,29,18,0.10),0_20px_38px_-18px_rgba(9,29,18,0.15)] overflow-hidden transition-all group flex flex-col reveal-card" style="--card-index: {{ $loop->index }};">
                    @php $cover = $type->cover_image ?? $type->images->first(); @endphp
                    <a href="{{ route('rooms.show', $type->slug) }}" class="block aspect-[4/3] overflow-hidden bg-gray-100 reveal-photo">
                        @if($cover)
                            <x-lazy-image
                                :src="$cover->medium_url"
                                :srcset="$cover->thumb_url . ' 480w, ' . $cover->medium_url . ' 960w, ' . $cover->large_url . ' 1920w'"
                                sizes="(max-width: 768px) 100vw, (max-width: 1024px) 50vw, 33vw"
                                :alt="'Kamar ' . $type->name"
                                width="960" height="720"
                                class="w-full h-full object-cover group-hover:scale-[1.03] transition duration-500 ease-out"
                                container-class="w-full h-full"
                                fallback-icon="room"
                                :fallback-text="'Kamar ' . $type->name"
                            />
                        @else
                            <div class="w-full h-full flex flex-col items-center justify-center bg-sand-50">
                                <svg class="w-12 h-12 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                <span class="text-gray-500 text-sm mt-2">Foto belum tersedia</span>
                            </div>
                        @endif
                    </a>
                    <div class="p-4 sm:p-5 flex-1 flex flex-col justify-between">
                        <div>
                            <h3 class="font-display text-lg sm:text-xl font-semibold text-gray-900">
                                <a href="{{ route('rooms.show', $type->slug) }}" class="hover:text-primary-700 transition-colors">{{ $type->name }}</a>
                            </h3>
                            @if($type->facilities->isNotEmpty())
                                <div class="mt-2.5 flex flex-wrap gap-1.5">
                                    @foreach($type->facilities->take(3) as $facility)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-medium bg-sand-50 text-gray-700 border border-sand-200/80">{{ $facility->name }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                        <div class="mt-4 pt-3.5 border-t border-sand-100 flex items-center justify-between gap-2.5">
                            <div class="min-w-0 flex items-baseline gap-1 flex-wrap">
                                <span class="text-gray-900 font-bold text-lg tabular-nums whitespace-nowrap">Rp{{ number_format($type->base_price, 0, ',', '.') }}</span>
                                <span class="text-xs sm:text-sm text-gray-500 whitespace-nowrap">/ malam</span>
                            </div>
                            <a href="{{ route('rooms.show', $type->slug) }}" class="shrink-0 inline-flex items-center justify-center gap-1.5 min-h-[44px] px-3.5 sm:px-4 py-2.5 bg-primary-600 text-white rounded-xl text-sm font-semibold hover:bg-primary-700 transition active:scale-[0.98] whitespace-nowrap">
                                Lihat Detail
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </a>
                        </div>
                    </div>
                </article>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    {{-- Guest Reviews Widget --}}
    @if(isset($reviews) && $reviews->isNotEmpty())
    <section class="py-12 sm:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="mb-6 sm:mb-8 reveal-heading">
                <div class="flex items-center gap-2.5 mb-2">
                    <span class="w-5 h-px bg-earth-600" aria-hidden="true"></span>
                    <span class="text-xs font-semibold uppercase tracking-[0.14em] text-earth-700">Ulasan Tamu</span>
                </div>
                <h2 class="font-display text-2xl sm:text-3xl font-semibold text-gray-900">Kata Tamu yang Sudah Menginap</h2>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-6">
                @foreach($reviews as $review)
                <div class="bg-white p-5 sm:p-6 rounded-2xl border border-sand-200/95 shadow-[0_4px_18px_-8px_rgba(9,29,18,0.07)] flex flex-col h-full reveal-card" style="--card-index: {{ $loop->index }};">
                    <div class="mb-3">
                        <x-star-rating :rating="$review->rating" size="4" />
                    </div>
                    @if($review->title)
                        <h3 class="font-semibold text-gray-900 text-sm sm:text-base mb-1.5">{{ $review->title }}</h3>
                    @endif
                    <p class="text-gray-700 text-sm leading-relaxed flex-1">“{{ $review->comment }}”</p>
                    <div class="mt-5 pt-3.5 border-t border-sand-100 flex items-center justify-between gap-3 text-xs text-gray-500">
                        <span class="font-semibold text-gray-800 truncate">{{ $review->user?->name ?? 'Tamu' }}</span>
                        <span class="shrink-0">{{ $review->booking?->room_type_name_snapshot ?? 'Kamar' }} &middot; {{ $review->created_at->translatedFormat('M Y') }}</span>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    {{-- Nearby Places / Toko Sembako Preview --}}
    @php
        $tokoHargaUrl = \App\Support\TokoHargaUrl::url();
        $tokoQuickCats = ['Minuman', 'Makanan Ringan', 'Mie & Instan', 'Kopi & Teh', 'Beras', 'Sabun & Deterjen'];
    @endphp
    @if((isset($nearbyPlaces) && $nearbyPlaces->isNotEmpty()) || $tokoHargaUrl !== '')
    <section class="relative home-band-warm border-y border-sand-200/90 py-12 sm:py-14 overflow-hidden">
        <div class="absolute inset-0 surface-grain opacity-[0.03] pointer-events-none" aria-hidden="true"></div>
        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-6 reveal-heading">
                <div>
                    <div class="flex items-center gap-2.5 mb-2">
                        <span class="w-5 h-px bg-earth-600" aria-hidden="true"></span>
                        <span class="text-xs font-semibold uppercase tracking-[0.14em] text-earth-700">Toko &amp; Sekitar</span>
                    </div>
                    <h2 class="font-display text-2xl sm:text-3xl font-semibold text-gray-900">Toko Sembako Arkhan</h2>
                    <p class="text-sm sm:text-base text-gray-600 mt-1 max-w-xl">Air minum, mie instan, camilan, sampai perlengkapan mandi ada tepat di sebelah penginapan.</p>
                </div>
                <a href="{{ route('nearby-places') }}" class="inline-flex items-center gap-1.5 min-h-[44px] sm:min-h-0 text-sm font-semibold text-primary-700 hover:text-primary-800 hover:underline underline-offset-4 shrink-0">
                    <span>Lihat Katalog Toko &amp; Sekitar</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            @if($tokoHargaUrl !== '')
            <div class="bg-white border border-sand-200/95 rounded-2xl p-5 sm:p-6 shadow-[0_4px_18px_-8px_rgba(9,29,18,0.08)] mb-6 reveal-card">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-primary-700">
                            Buka setiap hari, 07.00 &ndash; 22.00 WITA &middot; Tepat di sebelah penginapan
                        </p>
                        <h3 class="font-display text-lg sm:text-xl font-semibold text-gray-900 mt-1">
                            Cek harga barang toko langsung dari HP
                        </h3>
                        <p class="text-sm text-gray-600 mt-1.5 leading-relaxed max-w-2xl">
                            Cari nama barang atau pilih kategori untuk melihat harga eceran dan grosir sebelum belanja ke toko.
                        </p>
                    </div>
                    <div class="shrink-0">
                        <a href="{{ $tokoHargaUrl }}" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center justify-center gap-2 w-full sm:w-auto min-h-[44px] px-5 py-2.5 bg-primary-600 text-white rounded-xl text-sm font-semibold hover:bg-primary-700 active:scale-[0.98] transition whitespace-nowrap">
                            <span>Buka Daftar Harga</span>
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        </a>
                    </div>
                </div>

                <div class="mt-4 pt-3.5 border-t border-sand-200/80 flex items-center gap-2 overflow-x-auto no-scrollbar -mx-1 px-1 sm:flex-wrap sm:overflow-visible">
                    <span class="text-xs font-medium text-gray-500 shrink-0 mr-0.5">Kategori:</span>
                    @foreach($tokoQuickCats as $kat)
                        <a href="{{ \App\Support\TokoHargaUrl::url($kat) }}" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center min-h-[44px] sm:min-h-[36px] px-3.5 sm:px-3 py-2 sm:py-1.5 rounded-lg text-xs font-semibold bg-sand-50 border border-sand-200 text-gray-800 hover:border-primary-600 hover:bg-primary-50 hover:text-primary-800 active:scale-[0.98] transition whitespace-nowrap shrink-0">
                            {{ $kat }}
                        </a>
                    @endforeach
                </div>
            </div>
            @endif

            @if(isset($nearbyPlaces) && $nearbyPlaces->isNotEmpty())
            <div class="flex overflow-x-auto snap-x snap-mandatory gap-4 pb-3 -mx-4 px-4 no-scrollbar sm:mx-0 sm:px-0 sm:pb-0 sm:grid sm:grid-cols-2 lg:grid-cols-4 sm:gap-5 sm:overflow-visible">
                @foreach($nearbyPlaces as $place)
                <div class="w-[72vw] max-w-[260px] shrink-0 snap-start sm:w-auto sm:max-w-none bg-white rounded-2xl border border-sand-200/95 shadow-[0_4px_16px_-8px_rgba(9,29,18,0.08)] overflow-hidden flex flex-col h-full group hover:border-sand-300 transition-colors reveal-card" style="--card-index: {{ $loop->index }};">
                    <div class="aspect-[4/3] overflow-hidden bg-gray-100 relative">
                        @if($place->image)
                            <x-lazy-image
                                :src="$place->image_url"
                                :alt="$place->name"
                                class="w-full h-full object-cover group-hover:scale-[1.03] transition duration-500 ease-out"
                                container-class="w-full h-full"
                                fallback-icon="photo"
                                :fallback-text="$place->name"
                            />
                        @else
                            <div class="w-full h-full flex flex-col items-center justify-center bg-sand-50">
                                <svg class="h-8 w-8 text-gray-400 mb-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                                <span class="text-xs text-gray-500 font-medium">Belum Ada Foto</span>
                            </div>
                        @endif
                        <span class="absolute top-2.5 left-2.5 bg-white/95 px-2.5 py-0.5 rounded-md text-xs font-medium text-gray-800 border border-gray-200/70">
                            {{ $place->category }}
                        </span>
                    </div>
                    <div class="p-4 flex flex-col flex-grow">
                        <h3 class="font-semibold text-gray-900 text-sm sm:text-base mb-1 leading-snug">{{ $place->name }}</h3>
                        @if($place->distance)
                            <p class="text-xs text-primary-700 font-medium mb-1.5">{{ $place->distance }}</p>
                        @endif
                        <p class="text-xs sm:text-sm text-gray-600 line-clamp-2 leading-relaxed flex-grow">{{ $place->description }}</p>
                    </div>
                </div>
                @endforeach
            </div>
            @endif
        </div>
    </section>
    @endif

    {{-- Gallery Preview --}}
    @if($galleryPhotos->isNotEmpty())
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-12 sm:pt-14 pb-4">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-6 reveal-heading">
            <div>
                <div class="flex items-center gap-2.5 mb-2">
                    <span class="w-5 h-px bg-earth-600" aria-hidden="true"></span>
                    <span class="text-xs font-semibold uppercase tracking-[0.14em] text-earth-700">Galeri</span>
                </div>
                <h2 class="font-display text-2xl sm:text-3xl font-semibold text-gray-900">Foto Area &amp; Kamar</h2>
            </div>
            <a href="{{ route('gallery') }}" class="inline-flex items-center gap-1.5 min-h-[44px] sm:min-h-0 text-sm font-semibold text-primary-700 hover:text-primary-800 hover:underline underline-offset-4 shrink-0">
                <span>Lihat Semua Foto</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </a>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 md:gap-4">
            @foreach($galleryPhotos as $photo)
            <a href="{{ route('gallery') }}" class="block aspect-[4/3] overflow-hidden rounded-xl bg-white p-1 border border-sand-200/95 shadow-[0_4px_14px_-6px_rgba(9,29,18,0.08)] active:scale-[0.98] transition-transform reveal-photo">
                <x-lazy-image
                    :src="$photo->medium_url"
                    :srcset="$photo->thumb_url . ' 480w, ' . $photo->medium_url . ' 960w'"
                    sizes="(max-width: 640px) 50vw, (max-width: 1024px) 33vw, 25vw"
                    :alt="$photo->alt_text ?? $photo->title ?? 'Foto Penginapan Kelapa Sawit'"
                    width="480" height="360"
                    class="w-full h-full object-cover rounded-lg hover:scale-[1.03] transition duration-500 ease-out"
                    container-class="w-full h-full overflow-hidden rounded-lg"
                    fallback-icon="photo"
                    :fallback-text="$photo->title ?? 'Foto Galeri'"
                />
            </a>
            @endforeach
        </div>
    </section>
    @endif

    {{-- Property Info --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14">
        <div class="relative home-about-surface border border-sand-300/75 rounded-2xl p-5 sm:p-8 lg:p-10 shadow-[0_6px_24px_-12px_rgba(9,29,18,0.08)] overflow-hidden reveal-card">
            <div class="absolute inset-0 surface-grain opacity-[0.035] pointer-events-none" aria-hidden="true"></div>
            <div class="relative lg:grid lg:grid-cols-12 lg:gap-10 items-start">
                <div class="lg:col-span-5 mb-6 lg:mb-0">
                    <div class="flex items-center gap-2.5 mb-2">
                        <span class="w-5 h-px bg-earth-600" aria-hidden="true"></span>
                        <span class="text-xs font-semibold uppercase tracking-[0.14em] text-earth-700">Kenal Lebih Dekat</span>
                    </div>
                    <h2 class="font-display text-2xl sm:text-3xl font-semibold text-gray-900 mb-3">Tentang Penginapan</h2>
                    <div class="space-y-3 text-sm sm:text-base text-gray-700 leading-relaxed">
                        <p>
                            Semua kamar kami berada di lantai satu, jadi keluar-masuk gampang tanpa tangga. Ada <strong class="text-gray-900 font-semibold">{{ $activeRoomCount }} kamar siap pakai</strong> di Kota Bangun II untuk tamu dinas, pekerja lapangan, maupun keluarga.
                        </p>
                        @if($shortDescription)
                            <p>{{ $shortDescription }}</p>
                        @endif
                    </div>
                    <a href="{{ route('about') }}" class="inline-flex items-center gap-1.5 mt-4 min-h-[44px] text-sm font-semibold text-primary-700 hover:text-primary-800 hover:underline underline-offset-4">
                        <span>Selengkapnya tentang kami</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </a>
                </div>

                <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
                    <div class="bg-white/95 border border-sand-200/90 p-4 sm:p-5 rounded-xl shadow-[0_2px_10px_-4px_rgba(9,29,18,0.06)]">
                        <h3 class="font-semibold text-gray-900 text-sm mb-1">Resepsionis Mudah Dihubungi</h3>
                        <p class="text-sm text-gray-600 leading-relaxed">Staf ada di lokasi untuk bantu saat datang maupun kalau butuh apa-apa selama menginap.</p>
                    </div>
                    <div class="bg-white/95 border border-sand-200/90 p-4 sm:p-5 rounded-xl shadow-[0_2px_10px_-4px_rgba(9,29,18,0.06)]">
                        <h3 class="font-semibold text-gray-900 text-sm mb-1">Semua di Lantai Satu</h3>
                        <p class="text-sm text-gray-600 leading-relaxed">Tanpa tangga, praktis saat bawa koper atau menginap bareng orang tua dan anak.</p>
                    </div>
                    <div class="bg-white/95 border border-sand-200/90 p-4 sm:p-5 rounded-xl shadow-[0_2px_10px_-4px_rgba(9,29,18,0.06)]">
                        <h3 class="font-semibold text-gray-900 text-sm mb-1">Harga Jelas di Awal</h3>
                        <p class="text-sm text-gray-600 leading-relaxed">Tarif per malam dan kamar yang kosong langsung terlihat sebelum bayar.</p>
                    </div>
                    <div class="bg-white/95 border border-sand-200/90 p-4 sm:p-5 rounded-xl shadow-[0_2px_10px_-4px_rgba(9,29,18,0.06)]">
                        <h3 class="font-semibold text-gray-900 text-sm mb-1">Parkir di Halaman</h3>
                        <p class="text-sm text-gray-600 leading-relaxed">Halaman parkir langsung di area penginapan, aman untuk mobil maupun motor.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Location Preview --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-12 sm:pb-14">
        <div class="bg-white border border-sand-200/95 rounded-2xl p-5 sm:p-6 shadow-[0_4px_18px_-8px_rgba(9,29,18,0.07)]">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-start gap-3.5 flex-1 min-w-0">
                    <span class="w-10 h-10 rounded-xl bg-primary-50 border border-primary-100 text-primary-700 inline-flex items-center justify-center shrink-0 mt-0.5">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </span>
                    <div class="min-w-0">
                        <h2 class="font-display text-lg sm:text-xl font-semibold text-gray-900">Lokasi {{ $propertyName }}</h2>
                        @if($address)
                            <p class="text-sm text-gray-600 mt-1 leading-relaxed">{{ $address }}</p>
                        @else
                            <p class="text-sm text-gray-600 mt-1 leading-relaxed">Kota Bangun II, Kec. Kota Bangun, Kab. Kutai Kartanegara, Kalimantan Timur</p>
                        @endif
                    </div>
                </div>
                <div class="flex flex-col sm:flex-row gap-2.5 shrink-0">
                    @php $googleLink = $mapLink ?: $mapUrl; @endphp
                    @if($googleLink)
                    <a href="{{ $googleLink }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center w-full sm:w-auto min-h-[44px] px-4 py-2.5 bg-primary-600 text-white rounded-xl text-sm font-semibold hover:bg-primary-700 active:scale-[0.98] transition">
                        <svg class="w-4 h-4 mr-1.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        Buka di Google Maps
                    </a>
                    @endif
                    <a href="{{ route('location') }}" class="inline-flex items-center justify-center w-full sm:w-auto min-h-[44px] px-4 py-2.5 border border-sand-300 text-gray-700 rounded-xl text-sm font-semibold hover:bg-sand-50 active:scale-[0.98] transition">
                        Lihat Detail Lokasi
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- Policy & FAQ Summary --}}
    @if($policy || (isset($faqs) && $faqs->isNotEmpty()))
    <section class="relative home-band-sage border-t border-[#d6e3da]/90 py-12 sm:py-14 overflow-hidden">
        <div class="absolute inset-0 surface-grain opacity-[0.03] pointer-events-none" aria-hidden="true"></div>
        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6 items-start">
                @if($policy)
                <div class="{{ (isset($faqs) && $faqs->isNotEmpty()) ? 'lg:col-span-5' : 'lg:col-span-12' }} bg-white border border-sand-200/95 rounded-2xl p-5 sm:p-6 shadow-[0_4px_16px_-8px_rgba(9,29,18,0.07)]">
                    <h2 class="font-display text-lg sm:text-xl font-semibold text-gray-900 mb-2">Aturan Menginap</h2>
                    <p class="text-sm text-gray-600 leading-relaxed">
                        @if($checkInTime)
                            Check-in mulai jam {{ \App\Support\StayTimes::formatDot($checkInTime) }} WITA dan check-out paling lambat jam {{ \App\Support\StayTimes::formatDot($checkOutTime) }} WITA.
                        @else
                            Check-in fleksibel kapan saja asal kamar siap, dan check-out paling lambat jam {{ \App\Support\StayTimes::formatDot($checkOutTime) }} WITA.
                        @endif
                        Tidak perlu menunjukkan kartu identitas saat datang.
                    </p>
                    <a href="{{ route('policy') }}" class="inline-flex items-center mt-3 py-2 min-h-[44px] text-sm text-primary-700 hover:text-primary-800 hover:underline underline-offset-4 font-semibold">
                        Baca aturan selengkapnya
                        <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </a>
                </div>
                @endif

                @if(isset($faqs) && $faqs->isNotEmpty())
                <div class="{{ $policy ? 'lg:col-span-7' : 'lg:col-span-12' }} bg-white border border-sand-200/95 rounded-2xl p-5 sm:p-6 shadow-[0_4px_16px_-8px_rgba(9,29,18,0.07)]">
                    <h2 class="font-display text-lg sm:text-xl font-semibold text-gray-900 mb-4">Pertanyaan yang Sering Diajukan</h2>
                    <div class="divide-y divide-sand-100">
                        @foreach($faqs as $faq)
                            <div class="py-3 first:pt-0 last:pb-0">
                                <h3 class="text-sm font-semibold text-gray-900">{{ $faq->question }}</h3>
                                <p class="text-sm text-gray-600 mt-1 leading-relaxed line-clamp-2">{{ $faq->answer }}</p>
                            </div>
                        @endforeach
                    </div>
                    <a href="{{ route('faq') }}" class="inline-flex items-center mt-3 py-2 min-h-[44px] text-sm text-primary-700 hover:text-primary-800 hover:underline underline-offset-4 font-semibold">
                        Lihat Semua FAQ
                        <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </a>
                </div>
                @endif
            </div>
        </div>
    </section>
    @endif
</div>

{{-- WhatsApp CTA (Seragam dengan Latar Atmosferik Hero) --}}
@php $waUrl = \App\Support\WhatsApp::url($whatsapp, 'Halo, saya ingin bertanya tentang ketersediaan kamar di Penginapan Kelapa Sawit.'); @endphp
@if($waUrl)
<section class="relative isolate bg-[#124231] text-white py-12 sm:py-14 overflow-hidden reveal-calm">
    <x-hero-background variant="cta" />
    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row sm:items-center justify-between gap-6">
        <div class="max-w-2xl">
            <div class="flex items-center gap-2 mb-2">
                <span class="w-5 h-[1.5px] bg-earth-300 shrink-0" aria-hidden="true"></span>
                <span class="text-xs font-semibold uppercase tracking-[0.14em] text-[#f3dfc1]">Bantuan Langsung</span>
            </div>
            <h2 class="font-display text-xl sm:text-2xl font-semibold text-sand-50">Mau tanya dulu sebelum pesan?</h2>
            <p class="text-sand-100/85 text-sm sm:text-base mt-1.5 leading-relaxed">Langsung chat resepsionis lewat WhatsApp kalau mau cek kamar kosong, tanya arah jalan, atau datang malam.</p>
        </div>
        <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer"
           class="shrink-0 inline-flex items-center justify-center w-full sm:w-auto min-h-[46px] px-6 py-3 bg-primary-600 text-white rounded-xl text-sm font-semibold hover:bg-primary-500 shadow-[0_10px_26px_-8px_rgba(22,163,74,0.6)] active:scale-[0.98] transition">
            <svg class="w-5 h-5 mr-2 shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/><path d="M12 0C5.373 0 0 5.373 0 12c0 2.625.846 5.059 2.284 7.034L.789 23.492l4.614-1.46A11.93 11.93 0 0012 24c6.627 0 12-5.373 12-12S18.627 0 12 0zm0 21.75c-2.115 0-4.107-.57-5.82-1.563l-.418-.248-4.327 1.37 1.394-4.212-.273-.433A9.708 9.708 0 012.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75z"/></svg>
            Chat Penginapan via WhatsApp
        </a>
    </div>
</section>
@endif
@endsection
