@extends('layouts.public')

@section('title', 'Lokasi & Petunjuk Arah — Penginapan Kelapa Sawit')
@section('meta_description', 'Lokasi dan petunjuk arah ke Penginapan Kelapa Sawit di Gunung Kelambu, SP 2, Kota Bangun II. Jalan aspal dan parkir langsung di halaman.')

@section('content')
@php
    $googleLink = $mapLink ?: $mapUrl;
    $fullAddress = $address ?: 'Gunung Kelambu, SP 2, Kota Bangun II, Kec. Kota Bangun, Kab. Kutai Kartanegara, Kalimantan Timur';
    $waDirectionsUrl = $whatsapp
        ? \App\Support\WhatsApp::url($whatsapp, 'Halo Penginapan Kelapa Sawit, saya ingin minta petunjuk arah menuju lokasi penginapan.')
        : null;
@endphp

<x-page-header
    variant="plain"
    eyebrow="Peta & Akses"
    title="Lokasi Penginapan"
    subtitle="Berlokasi di Gunung Kelambu, SP 2, Kota Bangun II dengan akses jalan aspal dan halaman parkir langsung di area penginapan."
    :breadcrumbs="[['label' => 'Lokasi']]"
/>

{{-- Peta & Informasi Alamat (Tata Letak 7/5 Selaras Halaman Tentang Kami) --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-16">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
        {{-- Kolom Kiri: Peta --}}
        <div class="lg:col-span-7 space-y-4">
            <div class="rounded-2xl overflow-hidden border border-gray-200 bg-sand-50">
                @if($mapEmbedUrl)
                    <iframe src="{{ $mapEmbedUrl }}"
                            class="w-full h-[270px] sm:h-[400px] border-0 block"
                            allowfullscreen
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                            title="Peta lokasi Penginapan Kelapa Sawit"></iframe>
                @elseif($mapUrl && str_contains($mapUrl, 'google.com/maps/embed'))
                    <iframe src="{{ $mapUrl }}"
                            class="w-full h-[270px] sm:h-[400px] border-0 block"
                            allowfullscreen
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                            title="Peta lokasi Penginapan Kelapa Sawit"></iframe>
                @else
                    <div class="w-full bg-sand-50 px-6 py-12 sm:py-16 text-center min-h-[260px] sm:min-h-[340px] flex flex-col items-center justify-center">
                        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-earth-700 mb-2">Kota Bangun II</p>
                        <h2 class="font-display text-xl sm:text-2xl font-semibold text-gray-900">Peta Lokasi</h2>
                        <p class="text-sm text-gray-600 mt-2 max-w-sm leading-relaxed text-pretty">
                            Penginapan Kelapa Sawit berada di Gunung Kelambu, SP 2, Kota Bangun II, Kutai Kartanegara.
                        </p>
                        @if($googleLink)
                            <a href="{{ $googleLink }}" target="_blank" rel="noopener noreferrer"
                               class="mt-5 w-full sm:w-auto inline-flex items-center justify-center gap-2 min-h-[44px] px-5 py-2.5 bg-primary-600 text-white rounded-xl text-sm font-semibold hover:bg-primary-700 active:scale-[0.98] transition">
                                <span>Buka di Google Maps</span>
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                            </a>
                        @endif
                    </div>
                @endif
            </div>

            {{-- Tombol Aksi Peta & Salin Alamat --}}
            <div class="flex flex-col sm:flex-row gap-3"
                 x-data="{
                     copied: false,
                     address: @js($fullAddress),
                     copyAddress() {
                         window.pksCopyText(this.address).then((ok) => {
                             if (ok) {
                                 this.copied = true;
                                 setTimeout(() => this.copied = false, 2500);
                             }
                         });
                     }
                 }">
                @if($googleLink)
                    <a href="{{ $googleLink }}" target="_blank" rel="noopener noreferrer"
                       class="w-full sm:w-auto inline-flex items-center justify-center gap-2 min-h-[46px] px-5 py-2.5 bg-primary-600 hover:bg-primary-700 active:scale-[0.98] text-white rounded-xl text-sm font-semibold transition">
                        <span>Buka di Google Maps</span>
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    </a>
                @endif
                <button type="button"
                        @click="copyAddress()"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 min-h-[46px] px-5 py-2.5 bg-white border border-gray-200 hover:bg-gray-50 active:scale-[0.98] text-gray-800 rounded-xl text-sm font-semibold transition cursor-pointer">
                    <span x-text="copied ? 'Alamat Tersalin' : 'Salin Alamat'">Salin Alamat</span>
                </button>
            </div>
        </div>

        {{-- Kolom Kanan: Kartu Alamat & Kontak (Satu Kartu Rapi, Tanpa Nested Card) --}}
        <aside class="lg:col-span-5 bg-sand-50 border border-sand-200/90 rounded-2xl p-5 sm:p-7 reveal-card" style="--card-index: 1;">
            <h2 class="text-xs font-semibold uppercase tracking-[0.14em] text-earth-700 mb-4">Alamat &amp; Kontak</h2>

            <dl class="divide-y divide-sand-200">
                <div class="py-4 first:pt-0">
                    <dt class="text-xs font-medium text-gray-500">Alamat Lengkap</dt>
                    <dd class="mt-1 text-sm sm:text-[15px] text-gray-900 leading-relaxed text-pretty">
                        {{ $fullAddress }}
                    </dd>
                </div>

                @if($whatsapp)
                <div class="py-4">
                    <dt class="text-xs font-medium text-gray-500">WhatsApp Resepsionis</dt>
                    <dd class="mt-1 flex flex-wrap items-center justify-between gap-2">
                        <span class="text-base font-semibold text-gray-900 tabular-nums">{{ $whatsapp }}</span>
                        @if($waDirectionsUrl)
                            <a href="{{ $waDirectionsUrl }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="inline-flex items-center gap-1 min-h-[44px] py-2 text-sm font-semibold text-primary-700 hover:text-primary-800 hover:underline underline-offset-4">
                                <span>Kirim Pesan</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                        @endif
                    </dd>
                </div>
                @endif

                @if($email)
                <div class="py-4">
                    <dt class="text-xs font-medium text-gray-500">Email</dt>
                    <dd class="mt-0.5 min-w-0">
                        <a href="mailto:{{ $email }}"
                           class="inline-flex items-center min-h-[44px] py-2 text-[13px] sm:text-sm font-medium text-primary-700 hover:text-primary-800 hover:underline underline-offset-4 break-words max-w-full">
                            {{ $email }}
                        </a>
                    </dd>
                </div>
                @endif

                <div class="py-4 last:pb-0 flex items-baseline justify-between gap-4">
                    <dt class="text-xs font-medium text-gray-500">Layanan Resepsionis</dt>
                    <dd class="text-sm font-semibold text-gray-900 text-right">Setiap Hari</dd>
                </div>
            </dl>
        </aside>
    </div>
</section>

{{-- Akses & Sekitar (Grid Editorial 3 Kolom Rata Kiri — Selaras Halaman Tentang Kami) --}}
<section class="border-t border-gray-100 py-10 sm:py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="max-w-xl mb-8 sm:mb-10 reveal-heading">
            <div class="flex items-center gap-2.5 mb-2">
                <span class="w-5 h-px bg-earth-600" aria-hidden="true"></span>
                <span class="text-xs font-semibold uppercase tracking-[0.14em] text-earth-700">Akses &amp; Sekitar</span>
            </div>
            <h2 class="font-display text-2xl sm:text-3xl font-semibold text-gray-900">
                Mudah Dijangkau Kendaraan
            </h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 sm:gap-8">
            <div class="pt-5 border-t-2 border-primary-700 reveal-card" style="--card-index: 0;">
                <h3 class="font-display text-lg sm:text-xl font-semibold text-gray-900 mb-2">Jalan Aspal</h3>
                <p class="text-sm sm:text-base text-gray-600 leading-relaxed text-pretty">
                    Akses menuju penginapan sudah beraspal, mudah dilalui mobil maupun sepeda motor.
                </p>
            </div>

            <div class="pt-5 border-t-2 border-primary-700 reveal-card" style="--card-index: 1;">
                <h3 class="font-display text-lg sm:text-xl font-semibold text-gray-900 mb-2">Parkir di Halaman</h3>
                <p class="text-sm sm:text-base text-gray-600 leading-relaxed text-pretty">
                    Halaman parkir langsung di area penginapan, gratis untuk seluruh tamu yang menginap.
                </p>
            </div>

            <div class="pt-5 border-t-2 border-primary-700 reveal-card" style="--card-index: 2;">
                <h3 class="font-display text-lg sm:text-xl font-semibold text-gray-900 mb-2">Toko Sembako Arkhan</h3>
                <p class="text-sm sm:text-base text-gray-600 leading-relaxed text-pretty">
                    Berdampingan langsung dengan toko sembako milik kami untuk kebutuhan harian selama menginap.
                </p>
                <a href="{{ route('nearby-places') }}"
                   class="inline-flex items-center gap-1 mt-2 min-h-[44px] py-2 text-sm font-semibold text-primary-700 hover:text-primary-800 hover:underline underline-offset-4">
                    <span>Lihat Toko &amp; Sekitar</span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
            </div>
        </div>
    </div>
</section>

{{-- CTA Section (Seragam dengan Halaman Tentang Kami & Kebijakan) --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-12 sm:pb-16 reveal-calm">
    <div class="bg-forest-900 rounded-2xl p-6 sm:p-10 lg:p-12 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
        <div class="max-w-xl">
            <h2 class="font-display text-2xl sm:text-3xl font-semibold text-white">
                Bingung Arah di Jalan?
            </h2>
            <p class="mt-2 text-sm sm:text-base text-sand-200 leading-relaxed text-pretty">
                Chat resepsionis kami lewat WhatsApp untuk panduan arah langsung menuju penginapan di Kota Bangun II.
            </p>
        </div>
        <div class="flex flex-col sm:flex-row gap-3 shrink-0">
            @if($waDirectionsUrl)
                <a href="{{ $waDirectionsUrl }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="w-full sm:w-auto inline-flex items-center justify-center min-h-[46px] px-6 py-3 bg-primary-600 text-white rounded-xl font-semibold text-sm sm:text-base hover:bg-primary-500 active:scale-[0.98] transition">
                    Chat WhatsApp
                </a>
            @else
                <a href="{{ route('contact.create') }}"
                   class="w-full sm:w-auto inline-flex items-center justify-center min-h-[46px] px-6 py-3 bg-primary-600 text-white rounded-xl font-semibold text-sm sm:text-base hover:bg-primary-500 active:scale-[0.98] transition">
                    Hubungi Kami
                </a>
            @endif
            <a href="{{ route('rooms.index') }}"
               class="w-full sm:w-auto inline-flex items-center justify-center min-h-[46px] px-6 py-3 border border-white/30 text-white rounded-xl font-semibold text-sm sm:text-base hover:bg-white/10 active:scale-[0.98] transition">
                Lihat Pilihan Kamar
            </a>
        </div>
    </div>
</section>
@endsection
