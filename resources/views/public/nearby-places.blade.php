@extends('layouts.public')

@section('title', 'Toko & Sekitar — Penginapan Kelapa Sawit')
@section('meta_description', 'Informasi Toko Sembako Arkhan dan tempat di sekitar Penginapan Kelapa Sawit, Kota Bangun II. Penuhi kebutuhan harian, camilan, dan minuman dengan mudah.')

@section('content')
@php
    $tokoHargaUrl = \App\Support\TokoHargaUrl::url();
@endphp

<x-page-header
    variant="plain"
    eyebrow="Toko & Sekitar"
    title="Toko Sembako Arkhan"
    subtitle="Tepat di sebelah penginapan ada Toko Sembako Arkhan. Air minum, mie instan, camilan, sampai perlengkapan mandi tinggal jalan kaki."
    :breadcrumbs="[['label' => 'Toko & Sekitar']]">
    <x-slot:actions>
        @if($tokoHargaUrl !== '')
            <a href="{{ $tokoHargaUrl }}" target="_blank" rel="noopener noreferrer"
               class="w-full sm:w-auto inline-flex items-center justify-center gap-2 min-h-[44px] px-5 py-2.5 text-sm font-semibold text-white bg-primary-600 rounded-xl hover:bg-primary-700 active:scale-[0.98] transition">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                <span>Cek Harga Barang</span>
            </a>
        @endif
    </x-slot:actions>
</x-page-header>

{{-- Content Grid --}}
<div class="py-10 sm:py-14 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        @if($tokoHargaUrl !== '')
        @php
            $tokoQuickCats = ['Minuman', 'Makanan Ringan', 'Mie & Instan', 'Kopi & Teh', 'Beras', 'Bumbu Dapur', 'Sabun & Deterjen'];
        @endphp
        <section class="bg-sand-50/70 border border-sand-200 rounded-2xl p-5 sm:p-6 mb-10" aria-label="Cek harga Toko Sembako Arkhan">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-primary-700">
                        Buka setiap hari, 07.00 &ndash; 22.00 WITA &middot; SP 2, Kota Bangun Darat
                    </p>
                    <h2 class="font-display text-xl sm:text-2xl font-semibold text-gray-900 mt-1">
                        Daftar Harga Barang Toko Sembako Arkhan
                    </h2>
                    <p class="text-sm text-gray-600 mt-1.5 leading-relaxed max-w-2xl">
                        Lihat harga eceran dan grosir tanpa perlu login. Harga di kasir bisa sedikit berbeda bila ada perubahan terbaru.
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
            <div class="mt-4 pt-3.5 border-t border-sand-200 flex items-center gap-2 overflow-x-auto no-scrollbar -mx-1 px-1 sm:flex-wrap sm:overflow-visible">
                <span class="text-xs font-medium text-gray-500 shrink-0 mr-0.5">Kategori:</span>
                @foreach($tokoQuickCats as $kat)
                    <a href="{{ \App\Support\TokoHargaUrl::url($kat) }}" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center min-h-[44px] sm:min-h-[36px] px-3.5 sm:px-3 py-2 sm:py-1.5 rounded-lg text-xs font-semibold bg-white border border-sand-200 text-gray-800 hover:border-primary-600 hover:bg-primary-50 hover:text-primary-800 active:scale-[0.98] transition whitespace-nowrap shrink-0">
                        {{ $kat }}
                    </a>
                @endforeach
            </div>
        </section>
        @endif

        <div class="mb-6 sm:mb-8 reveal-heading">
            <h2 class="font-display text-2xl sm:text-3xl font-semibold text-gray-900">Katalog &amp; Area Sekitar</h2>
        </div>

        @if($placesByCategory->isEmpty())
            <div class="bg-white rounded-2xl sm:rounded-3xl shadow-xs border border-gray-200/80 p-8 sm:p-12 text-center max-w-xl mx-auto">
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-primary-50 text-primary-600 mb-5">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                </div>
                <h3 class="text-xl sm:text-2xl font-bold text-gray-900 mb-2">Katalog Belum Tersedia</h3>
                <p class="text-sm sm:text-base text-gray-600 leading-relaxed text-pretty">
                    Foto dan informasi produk toko sembako kami sedang dalam proses pembaruan. Anda tetap dapat mengunjungi toko kami langsung di sebelah penginapan.
                </p>
            </div>
        @else
            <div x-data="{ selectedCategory: 'Semua' }">
                {{-- Category Filter Chips (Horizontal scroll on mobile, centered wrap on sm+) --}}
                @if($placesByCategory->count() > 1)
                <div class="flex items-center gap-2 overflow-x-auto no-scrollbar -mx-4 px-4 pb-2 sm:mx-0 sm:px-0 sm:pb-0 sm:flex-wrap sm:justify-center mb-6 sm:mb-10"
                     role="group" aria-label="Filter kategori">
                    <button type="button"
                            @click="selectedCategory = 'Semua'"
                            :aria-pressed="(selectedCategory === 'Semua').toString()"
                            :class="selectedCategory === 'Semua' ? 'bg-primary-600 text-white border-primary-600 shadow-xs' : 'bg-white text-gray-700 border-gray-200 hover:bg-primary-50 hover:text-primary-700'"
                            class="min-h-[44px] px-4 sm:px-5 py-2.5 rounded-full text-sm font-semibold border whitespace-nowrap shrink-0 transition active:scale-[0.98] cursor-pointer">
                        Semua
                    </button>
                    @foreach($placesByCategory->keys() as $cat)
                    <button type="button"
                            @click="selectedCategory = @js($cat)"
                            :aria-pressed="(selectedCategory === @js($cat)).toString()"
                            :class="selectedCategory === @js($cat) ? 'bg-primary-600 text-white border-primary-600 shadow-xs' : 'bg-white text-gray-700 border-gray-200 hover:bg-primary-50 hover:text-primary-700'"
                            class="min-h-[44px] px-4 sm:px-5 py-2.5 rounded-full text-sm font-semibold border whitespace-nowrap shrink-0 transition active:scale-[0.98] cursor-pointer">
                        {{ $cat }}
                    </button>
                    @endforeach
                </div>
                @endif

                {{-- Product / Place Grid: 1 col on mobile, 2 on sm, 3 on lg --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 sm:gap-6">
                    @foreach($placesByCategory as $category => $places)
                        @foreach($places as $place)
                            <article x-show="selectedCategory === 'Semua' || selectedCategory === @js($category)"
                                     x-transition:enter="transition ease-out duration-200"
                                     x-transition:enter-start="opacity-0 scale-95"
                                     x-transition:enter-end="opacity-100 scale-100"
                                     class="bg-white rounded-2xl shadow-xs hover:shadow-md transition-all duration-300 border border-gray-200/80 overflow-hidden flex flex-col group relative">

                                {{-- Kategori Badge --}}
                                <div class="absolute top-3 left-3 z-10">
                                    <span class="inline-flex items-center bg-primary-700/90 backdrop-blur-sm text-white text-xs font-semibold px-3 py-1 rounded-full shadow-xs">
                                        {{ $category }}
                                    </span>
                                </div>

                                {{-- Image Area --}}
                                <div class="relative overflow-hidden aspect-[4/3] bg-sand-50 flex items-center justify-center p-4">
                                    @if($place->image)
                                        <x-lazy-image
                                            :src="$place->image_url"
                                            :alt="$place->name"
                                            class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500 ease-out"
                                            container-class="absolute inset-0 w-full h-full"
                                            fallback-icon="photo"
                                            :fallback-text="$place->name"
                                        />
                                    @else
                                        <div class="text-center z-10">
                                            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-white shadow-xs mb-2">
                                                <svg class="w-7 h-7 text-primary-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                                            </div>
                                            <p class="text-primary-700 font-medium text-xs">Toko &amp; Sekitar</p>
                                        </div>
                                    @endif
                                </div>

                                {{-- Card Content --}}
                                <div class="p-4 sm:p-5 flex flex-col flex-grow bg-white">
                                    <h3 class="text-base sm:text-lg font-bold text-gray-900 leading-snug mb-1.5 group-hover:text-primary-700 transition-colors">
                                        {{ $place->name }}
                                    </h3>

                                    @if($place->description)
                                        <p class="text-gray-600 text-sm leading-relaxed mb-4 flex-grow text-pretty">
                                            {{ $place->description }}
                                        </p>
                                    @endif

                                    @if($place->distance || $place->map_link)
                                    <div class="mt-auto pt-3 border-t border-gray-100 flex flex-wrap items-center justify-between gap-2">
                                        @if($place->distance)
                                        <span class="inline-flex items-center gap-1 text-primary-800 font-semibold text-xs bg-primary-50 border border-primary-100 px-2.5 py-1 rounded-lg">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                            <span>{{ $place->distance }}</span>
                                        </span>
                                        @endif

                                        @if($place->map_link)
                                        <a href="{{ $place->map_link }}" target="_blank" rel="noopener noreferrer"
                                           class="inline-flex items-center gap-1 min-h-[44px] text-xs font-semibold text-primary-700 hover:text-primary-800 underline underline-offset-4 ml-auto">
                                            <span>Buka Peta</span>
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                        </a>
                                        @endif
                                    </div>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
