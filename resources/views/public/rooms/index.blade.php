@extends('layouts.public')

@section('title', 'Kamar — Penginapan Kelapa Sawit')
@section('meta_description', 'Pilihan tipe kamar bersih, nyaman, dan terjangkau di Penginapan Kelapa Sawit Kota Bangun II.')

@section('content')
@php
    $roomsBanner = \App\Support\HeroImage::roomsBanner();
@endphp

<x-page-header
    variant="image"
    eyebrow="Akomodasi"
    title="Tipe Kamar Kami"
    subtitle="Kamar satu lantai yang bersih dan tenang di Kota Bangun II. Pilih tipe kamar sesuai kapasitas tamu dan kebutuhan istirahat Anda."
    :image="$roomsBanner"
    :breadcrumbs="[['label' => 'Kamar']]"
/>

@php
    $roomsJson = $roomTypes->map(function ($type) {
        $images = $type->images->map(function($img) {
            return [
                'thumb' => $img->thumb_url,
                'medium' => $img->medium_url
            ];
        })->take(5)->toArray();
        $cover = $type->cover_image ?? $type->images->first();
        return [
            'id' => $type->id,
            'name' => $type->name,
            'slug' => $type->slug,
            'base_price' => $type->base_price,
            'formatted_price' => number_format($type->base_price, 0, ',', '.'),
            'capacity' => $type->capacity,
            'bed_count' => $type->bed_count,
            'bed_type' => $type->bed_type ?? '',
            'short_description' => $type->short_description,
            'facilities' => $type->facilities->pluck('id')->toArray(),
            'facility_names' => $type->facilities->take(6)->map(fn($f) => $f->name)->toArray(),
            'more_facilities_count' => max(0, $type->facilities->count() - 6),
            'review_count' => $type->review_count ?? 0,
            'average_rating' => $type->average_rating ? number_format($type->average_rating, 1) : 0,
            'average_rating_raw' => $type->average_rating ?? 0,
            'active_room_count' => $type->rooms->count(),
            'images' => $images,
            'url' => route('rooms.show', $type->slug),
        ];
    })->values()->toJson();
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    
    {{-- Skeleton Loader (Shown before Alpine init) --}}
    <div id="rooms-skeleton" class="flex flex-col md:flex-row gap-8 items-start animate-pulse">
        <div class="w-full md:w-64 flex-shrink-0 bg-gray-100 rounded-xl h-96 hidden md:block"></div>
        <div class="flex-1 w-full space-y-6">
            <div class="h-8 bg-gray-100 rounded-lg w-1/3 mb-6"></div>
            @for($i=0; $i<3; $i++)
            <div class="bg-white rounded-2xl border border-gray-100 flex flex-col lg:flex-row overflow-hidden">
                <div class="lg:w-72 xl:w-80 h-64 lg:h-full bg-gray-200"></div>
                <div class="flex-1 p-5 md:p-6 space-y-4">
                    <div class="h-6 bg-gray-200 rounded w-1/2"></div>
                    <div class="h-4 bg-gray-200 rounded w-1/4"></div>
                    <div class="h-4 bg-gray-200 rounded w-full"></div>
                    <div class="h-4 bg-gray-200 rounded w-3/4 mt-4"></div>
                </div>
            </div>
            @endfor
        </div>
    </div>

    {{-- Alpine App --}}
    <div x-data="roomListApp()" x-cloak x-init="document.getElementById('rooms-skeleton').style.display = 'none'">
        <div class="flex flex-col md:flex-row gap-8 items-start">
        
        {{-- Mobile Filter Toggle --}}
        <div class="w-full md:hidden flex items-center justify-between bg-white px-4 py-3 rounded-2xl border border-gray-100 shadow-[0_8px_30px_rgb(0,0,0,0.04)]">
            <span class="font-bold text-gray-800 text-sm">Filter &amp; Urutkan</span>
            <button type="button" @click="showFilters = !showFilters" :aria-expanded="showFilters" class="inline-flex items-center justify-center gap-2 min-h-[44px] text-sm text-primary-700 bg-primary-50 hover:bg-primary-100 active:scale-[0.98] px-4 py-2 rounded-xl font-semibold transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                <span>Filter</span>
            </button>
        </div>

        {{-- Sidebar Filters --}}
        <search class="w-full md:w-64 md:sticky md:top-24 flex-shrink-0 bg-white rounded-2xl border border-gray-100 overflow-hidden shadow-[0_8px_30px_rgb(0,0,0,0.04)] transition-all duration-300 md:block"
             :class="showFilters ? 'block' : 'hidden'">
            
            <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                <h2 class="font-bold text-gray-800 text-base flex items-center gap-2">
                    <svg class="w-5 h-5 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                    Filter Pencarian
                </h2>
                <button type="button" @click="resetFilters" class="min-h-[36px] px-2.5 text-xs text-primary-700 hover:text-primary-800 hover:bg-primary-50 rounded-lg font-semibold transition" x-show="hasActiveFilters" x-cloak>Reset</button>
            </div>

            <div class="p-5 space-y-6">
                {{-- Harga --}}
                <div>
                    <label for="filter_min_price" class="block text-sm font-bold text-gray-700 mb-3">Rentang Harga (Rp)</label>
                    <div class="space-y-3">
                        <div>
                            <input type="number" id="filter_min_price" inputmode="numeric" x-model.number="filter.minPrice" min="0" step="50000" placeholder="Harga minimum" class="w-full min-h-[44px] py-2.5 px-3.5 rounded-xl border-gray-300 shadow-xs focus:border-primary-500 focus:ring-primary-500 text-base sm:text-sm">
                        </div>
                        <div>
                            <input type="number" id="filter_max_price" inputmode="numeric" aria-label="Harga maksimum" x-model.number="filter.maxPrice" min="0" step="50000" placeholder="Harga maksimum" class="w-full min-h-[44px] py-2.5 px-3.5 rounded-xl border-gray-300 shadow-xs focus:border-primary-500 focus:ring-primary-500 text-base sm:text-sm">
                        </div>
                    </div>
                </div>

                {{-- Kapasitas --}}
                <div>
                    <label for="filter_min_capacity" class="block text-sm font-bold text-gray-700 mb-3">Kapasitas Minimum</label>
                    <div class="flex items-center gap-3">
                        <input type="range" id="filter_min_capacity" x-model.number="filter.minCapacity" min="1" max="4" step="1" class="w-full h-2.5 bg-gray-200 rounded-lg appearance-none cursor-pointer accent-primary-600">
                        <span class="text-sm font-semibold text-gray-700 whitespace-nowrap text-right" x-text="`${filter.minCapacity} orang`"></span>
                    </div>
                    <div x-show="filter.minCapacity > 2" x-cloak x-transition.opacity class="mt-3 bg-amber-50 rounded-xl border border-amber-200 p-3 flex items-start gap-2">
                        <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <p class="text-xs text-amber-900 leading-relaxed">
                            Kamar standar untuk 2 tamu. Untuk 3–4 tamu, Anda dapat menambah <strong>Kasur Ekstra (Extra Bed)</strong> saat pemesanan.
                        </p>
                    </div>
                </div>

                {{-- Fasilitas --}}
                @if($facilities->isNotEmpty())
                <div>
                    <p class="block text-sm font-bold text-gray-700 mb-2.5">Fasilitas Tersedia</p>
                    <div class="space-y-1 max-h-52 overflow-y-auto pr-2 custom-scrollbar">
                        @foreach($facilities as $facility)
                        <label class="flex items-center gap-2.5 py-1.5 min-h-[38px] cursor-pointer group">
                            <input type="checkbox" value="{{ $facility->id }}" x-model="filter.facilities" class="w-4 h-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                            <span class="text-sm text-gray-700 group-hover:text-gray-900">{{ $facility->name }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>
        </search>

        {{-- Main Content --}}
        <div class="flex-1 w-full min-w-0">
            
            {{-- Top Bar --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-6 gap-3">
                <p class="text-sm text-gray-600">
                    Menampilkan <span class="font-bold text-gray-800" x-text="filteredAndSortedRooms.length"></span> dari <span x-text="rooms.length"></span> tipe kamar
                </p>
                
                <div class="flex items-center gap-2.5 w-full sm:w-auto">
                    <label for="sort_rooms" class="text-sm text-gray-600 font-medium shrink-0">Urutkan:</label>
                    <select id="sort_rooms" x-model="sortBy" class="flex-1 sm:flex-none min-h-[44px] py-2.5 px-3.5 rounded-xl border-gray-300 text-base sm:text-sm focus:ring-primary-500 focus:border-primary-500 shadow-xs">
                        <option value="default">Rekomendasi</option>
                        <option value="price_asc">Harga Terendah</option>
                        <option value="price_desc">Harga Tertinggi</option>
                        <option value="capacity_desc">Kapasitas Terbesar</option>
                    </select>
                </div>
            </div>

            {{-- Room List --}}
            <div class="space-y-6 relative min-h-[400px]">
                
                <template x-for="type in filteredAndSortedRooms" :key="type.id">
                    <article x-transition.opacity.duration.300ms class="bg-white rounded-2xl border border-gray-200/85 overflow-hidden hover:border-gray-300 transition-colors flex flex-col lg:flex-row group">
                        
                        {{-- In-Card Carousel (Touch-Swipe + Visible Mobile Arrows + Tappable Image Link) --}}
                        <div class="lg:w-80 xl:w-96 flex-shrink-0 relative overflow-hidden bg-gray-100 group/carousel"
                             x-data="{ activeSlide: 0, touchStartX: 0,
                                       next() { this.activeSlide = this.activeSlide === type.images.length - 1 ? 0 : this.activeSlide + 1; },
                                       prev() { this.activeSlide = this.activeSlide === 0 ? type.images.length - 1 : this.activeSlide - 1; }
                                     }"
                             @touchstart.passive="touchStartX = $event.touches[0].clientX"
                             @touchend.passive="
                                 if (type.images.length > 1) {
                                     const dx = touchStartX - $event.changedTouches[0].clientX;
                                     if (dx > 40) next();
                                     if (dx < -40) prev();
                                 }
                             ">
                            <template x-if="type.images && type.images.length > 0">
                                <div class="w-full h-64 lg:h-full relative">
                                    <a :href="type.url" class="block w-full h-full" :aria-label="`Lihat detail ${type.name}`">
                                        <template x-for="(img, index) in type.images" :key="index">
                                            <div x-show="activeSlide === index"
                                                 x-transition:enter="transition ease-out duration-300"
                                                 x-transition:enter-start="opacity-0"
                                                 x-transition:enter-end="opacity-100"
                                                 class="absolute inset-0 w-full h-full">
                                                <img :src="img.medium"
                                                     :srcset="`${img.thumb} 480w, ${img.medium} 960w`"
                                                     sizes="(max-width: 1024px) 100vw, 320px"
                                                     :alt="`${type.name} - Foto ${index + 1}`"
                                                     loading="lazy"
                                                     class="w-full h-full object-cover">
                                            </div>
                                        </template>
                                    </a>
                                    
                                    {{-- Controls (Visible by default on touch/mobile, hover/focus on desktop) --}}
                                    <template x-if="type.images.length > 1">
                                        <div>
                                            <button type="button" @click.stop.prevent="prev()" aria-label="Foto sebelumnya"
                                                    class="absolute left-2.5 top-1/2 -translate-y-1/2 z-10 w-10 h-10 rounded-full bg-white/90 hover:bg-white active:scale-95 text-gray-800 flex items-center justify-center opacity-100 md:opacity-0 md:group-hover/carousel:opacity-100 md:focus-visible:opacity-100 transition-opacity shadow-md cursor-pointer">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                                            </button>
                                            <button type="button" @click.stop.prevent="next()" aria-label="Foto berikutnya"
                                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 z-10 w-10 h-10 rounded-full bg-white/90 hover:bg-white active:scale-95 text-gray-800 flex items-center justify-center opacity-100 md:opacity-0 md:group-hover/carousel:opacity-100 md:focus-visible:opacity-100 transition-opacity shadow-md cursor-pointer">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                                            </button>
                                            <div class="absolute bottom-3 left-0 right-0 flex justify-center gap-1.5 z-10 pointer-events-none">
                                                <template x-for="(img, index) in type.images" :key="index">
                                                    <div class="h-1.5 rounded-full transition-all duration-300 shadow-xs" :class="activeSlide === index ? 'bg-white w-4' : 'bg-white/60 w-1.5'"></div>
                                                </template>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </template>
                            
                            <template x-if="!type.images || type.images.length === 0">
                                <a :href="type.url" class="w-full h-64 lg:h-full min-h-[240px] flex flex-col items-center justify-center bg-sand-50">
                                    <div class="flex flex-col items-center text-gray-400 gap-2.5">
                                        <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1">
                                            <rect x="2" y="7" width="20" height="14" rx="2" ry="2" stroke-width="1.5"/>
                                            <path d="M16 3H8L2 7h20l-6-4z" stroke-width="1.5"/>
                                            <path d="M12 11v6M9 14h6" stroke-width="1.5" stroke-linecap="round"/>
                                        </svg>
                                        <span class="text-xs font-medium text-gray-500">Foto belum tersedia</span>
                                    </div>
                                </a>
                            </template>
                        </div>
                        
                        {{-- Info --}}
                        <div class="flex-1 min-w-0 p-5 md:p-6 flex flex-col justify-between">
                            <div>
                                <div class="flex justify-between items-start gap-2 mb-2">
                                    <h2 class="font-display text-xl sm:text-2xl font-semibold text-gray-900 group-hover:text-primary-700 transition-colors min-w-0">
                                        <a :href="type.url" class="hover:underline focus-visible:outline-primary-600" x-text="type.name"></a>
                                    </h2>
                                    
                                    <template x-if="type.review_count > 0">
                                        <div class="flex items-center bg-gray-50 px-2.5 py-1 rounded-lg border border-gray-100 shrink-0">
                                            <span class="text-sm font-bold text-gray-900 mr-1" x-text="type.average_rating"></span>
                                            <svg class="w-4 h-4 text-yellow-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                            <span class="text-xs text-gray-500 ml-1" x-text="`(${type.review_count})`"></span>
                                        </div>
                                    </template>
                                    <template x-if="type.review_count === 0">
                                        <span class="text-xs text-gray-500 bg-gray-50 px-2.5 py-1 rounded-lg border border-gray-100 shrink-0">Belum ada ulasan</span>
                                    </template>
                                </div>
                                
                                <template x-if="type.active_room_count <= 3 && type.active_room_count > 0">
                                    <div class="mb-3">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                            <svg class="mr-1.5 h-3.5 w-3.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            Tersedia <span x-text="type.active_room_count" class="mx-1"></span> unit kamar
                                        </span>
                                    </div>
                                </template>
                                
                                <div class="flex flex-wrap gap-x-4 gap-y-1.5 text-sm text-gray-600 mb-3">
                                    <span class="flex items-center gap-1.5">
                                        <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                        <span x-text="`${type.capacity} orang`"></span>
                                    </span>
                                    <span class="flex items-center gap-1.5">
                                        <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                                        <span x-text="`${type.bed_count} tempat tidur ${type.bed_type}`"></span>
                                    </span>
                                </div>
                                
                                <template x-if="type.short_description">
                                    <p class="text-gray-600 text-sm leading-relaxed mb-3" x-text="type.short_description"></p>
                                </template>
                                
                                <template x-if="type.facility_names.length > 0">
                                    <div class="flex flex-wrap gap-1.5 mb-4">
                                        <template x-for="fac in type.facility_names">
                                            <span class="inline-flex items-center px-2.5 py-1 bg-gray-100 text-gray-700 text-xs rounded-lg" x-text="fac"></span>
                                        </template>
                                        <template x-if="type.more_facilities_count > 0">
                                            <span class="inline-flex items-center px-2.5 py-1 text-gray-500 text-xs font-medium" x-text="`+${type.more_facilities_count} lainnya`"></span>
                                        </template>
                                    </div>
                                </template>
                            </div>
                            
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mt-5 pt-4 border-t border-gray-100">
                                <div class="min-w-0">
                                    <p class="text-xs text-gray-500 font-medium mb-0.5">Harga per malam</p>
                                    <div class="flex items-baseline gap-1.5 flex-nowrap">
                                        <span class="text-primary-700 font-extrabold text-2xl whitespace-nowrap" x-text="`Rp${type.formatted_price}`"></span>
                                        <span class="text-sm font-medium text-gray-500 whitespace-nowrap">/ malam</span>
                                    </div>
                                </div>
                                <a :href="type.url" class="inline-flex items-center justify-center w-full sm:w-auto min-h-[44px] gap-1.5 px-6 py-2.5 bg-primary-600 text-white rounded-xl text-sm font-bold shadow-sm hover:bg-primary-700 active:scale-[0.98] transition-all duration-200">
                                    <span>Lihat Detail</span>
                                    <svg class="w-4 h-4 ml-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                </a>
                            </div>
                        </div>
                    </article>
                </template>

                {{-- Empty State --}}
                <div x-show="filteredAndSortedRooms.length === 0" x-cloak x-transition.opacity.duration.300ms class="bg-white rounded-2xl border border-gray-100 flex flex-col items-center justify-center py-12 px-5 text-center">
                    <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mb-4">
                        <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7"/></svg>
                    </div>
                    <h3 class="text-lg font-bold text-gray-800">Tidak ada kamar yang sesuai</h3>
                    <p class="text-sm text-gray-600 mt-2 max-w-md leading-relaxed">Kriteria filter yang Anda pilih tidak cocok dengan tipe kamar yang tersedia. Silakan atur ulang filter pencarian.</p>
                    <button type="button" @click="resetFilters" class="mt-4 inline-flex items-center justify-center min-h-[44px] px-5 py-2.5 bg-primary-50 text-primary-700 rounded-xl text-sm font-semibold hover:bg-primary-100 active:scale-[0.98] transition">Reset Filter</button>
                </div>
            </div>
            
        </div>
    </div>
    </div>
</div>

<style>
.custom-scrollbar::-webkit-scrollbar {
    width: 4px;
}
.custom-scrollbar::-webkit-scrollbar-track {
    background: #f1f5f9; 
    border-radius: 4px;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    background: #cbd5e1; 
    border-radius: 4px;
}
.custom-scrollbar::-webkit-scrollbar-thumb:hover {
    background: #94a3b8; 
}
</style>

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('roomListApp', () => ({
        rooms: {!! $roomsJson !!},
        showFilters: false,
        sortBy: 'default',
        filter: {
            minPrice: null,
            maxPrice: null,
            minCapacity: 1,
            facilities: []
        },

        get hasActiveFilters() {
            return this.filter.minPrice > 0 || 
                   this.filter.maxPrice > 0 || 
                   this.filter.minCapacity > 1 || 
                   this.filter.facilities.length > 0;
        },

        resetFilters() {
            this.filter.minPrice = null;
            this.filter.maxPrice = null;
            this.filter.minCapacity = 1;
            this.filter.facilities = [];
            this.sortBy = 'default';
        },

        get filteredAndSortedRooms() {
            let result = this.rooms.filter(room => {
                // Harga
                if (this.filter.minPrice && room.base_price < this.filter.minPrice) return false;
                if (this.filter.maxPrice && room.base_price > this.filter.maxPrice) return false;
                
                // Kapasitas
                // Karena semua kamar standar berkapasitas 2 orang, jika user memfilter > 2
                // kita asumsikan mereka akan menambah Extra Bed. Jadi, jangan filter out kamar
                // yang kapasitasnya 2 jika filter.minCapacity > 2.
                let effectiveCapacity = room.capacity >= 2 ? Math.max(room.capacity, 4) : room.capacity;
                if (effectiveCapacity < this.filter.minCapacity) return false;
                
                // Fasilitas (Harus punya SEMUA fasilitas yang dicentang)
                if (this.filter.facilities.length > 0) {
                    const hasAll = this.filter.facilities.every(fid => room.facilities.includes(parseInt(fid)));
                    if (!hasAll) return false;
                }
                
                return true;
            });

            // Sorting
            if (this.sortBy === 'price_asc') {
                result.sort((a, b) => a.base_price - b.base_price);
            } else if (this.sortBy === 'price_desc') {
                result.sort((a, b) => b.base_price - a.base_price);
            } else if (this.sortBy === 'capacity_desc') {
                result.sort((a, b) => b.capacity - a.capacity);
            } else {
                // Default (bawaan urutan dari controller)
                // Karena kita butuh original order, kita tidak melakukan re-sort. 
                // Atau bisa sort berdasarkan id jika teracak
                result.sort((a, b) => a.id - b.id);
            }

            return result;
        }
    }));
});
</script>
@endpush
@endsection
