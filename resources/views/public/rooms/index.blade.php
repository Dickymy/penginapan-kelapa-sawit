@extends('layouts.public')

@section('title', 'Kamar — Penginapan Kelapa Sawit')
@section('meta_description', 'Pilihan tipe kamar bersih, nyaman, dan terjangkau di Penginapan Kelapa Sawit Kota Bangun II.')

@section('content')
@php
    $roomsBanner = \App\Support\HeroImage::roomsBanner();

    $roomsData = $roomTypes->values()->map(function ($type, $index) {
        $images = $type->images->map(function ($img) {
            return [
                'thumb' => $img->thumb_url,
                'medium' => $img->medium_url,
            ];
        })->take(5)->values()->toArray();

        return [
            'id' => $type->id,
            'order_index' => $index,
            'name' => $type->name,
            'slug' => $type->slug,
            'base_price' => (int) $type->base_price,
            'formatted_price' => number_format($type->base_price, 0, ',', '.'),
            'capacity' => $type->capacity,
            'bed_count' => $type->bed_count,
            'bed_type' => $type->bed_type ?? '',
            'short_description' => $type->short_description,
            'facility_names' => $type->facilities->take(6)->map(fn ($f) => $f->name)->values()->toArray(),
            'more_facilities_count' => max(0, $type->facilities->count() - 6),
            'review_count' => $type->review_count ?? 0,
            'average_rating' => $type->average_rating ? number_format($type->average_rating, 1) : 0,
            'active_room_count' => $type->rooms->count(),
            'images' => $images,
            'url' => route('rooms.show', $type->slug),
        ];
    })->toArray();
@endphp

<x-page-header
    variant="image"
    eyebrow="Kamar Kami"
    title="Pilihan Tipe Kamar"
    subtitle="Semua kamar berada di lantai satu di Kota Bangun II. Tinggal pilih ukuran tempat tidur dan kapasitas tamu yang pas."
    :image="$roomsBanner"
    :breadcrumbs="[['label' => 'Kamar']]"
/>

<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12">

    {{-- Skeleton Loader (Shown before Alpine init) --}}
    <div id="rooms-skeleton" class="space-y-6 animate-pulse">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="h-5 bg-gray-100 rounded-lg w-44"></div>
            <div class="h-11 bg-gray-100 rounded-xl w-full sm:w-56"></div>
        </div>
        @for($i = 0; $i < 3; $i++)
            <div class="bg-white rounded-2xl border border-gray-100 flex flex-col lg:flex-row overflow-hidden">
                <div class="lg:w-80 xl:w-96 h-64 lg:h-auto lg:min-h-[240px] bg-gray-200"></div>
                <div class="flex-1 p-5 md:p-6 space-y-4">
                    <div class="h-6 bg-gray-200 rounded w-1/2"></div>
                    <div class="h-4 bg-gray-200 rounded w-1/4"></div>
                    <div class="h-4 bg-gray-200 rounded w-full"></div>
                    <div class="h-4 bg-gray-200 rounded w-3/4 mt-4"></div>
                </div>
            </div>
        @endfor
    </div>

    {{-- Alpine App --}}
    <div x-data="roomListApp()" x-cloak x-init="const skel = document.getElementById('rooms-skeleton'); if (skel) skel.style.display = 'none';">

        {{-- Top Bar: Jumlah Kamar + Urutkan --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6 pb-4 border-b border-gray-100">
            <p class="text-sm text-gray-600">
                Menampilkan <span class="font-bold text-gray-900" x-text="sortedRooms.length"></span> tipe kamar
            </p>

            <div class="flex items-center gap-2.5 w-full sm:w-auto">
                <label for="sort_rooms" class="text-sm text-gray-600 font-medium shrink-0">Urutkan:</label>
                <select id="sort_rooms"
                        x-model="sortBy"
                        class="flex-1 sm:flex-none sm:min-w-[190px] min-h-[44px] py-2.5 pl-3.5 pr-10 rounded-xl border-gray-300 text-base sm:text-sm text-gray-800 bg-white focus:ring-primary-500 focus:border-primary-500 shadow-xs">
                    <option value="default">Rekomendasi</option>
                    <option value="price_desc">Harga Tertinggi</option>
                    <option value="price_asc">Harga Terendah</option>
                </select>
            </div>
        </div>

        {{-- Room List --}}
        <div class="space-y-6">
            <template x-for="type in sortedRooms" :key="type.id">
                <article x-transition.opacity.duration.300ms class="bg-white rounded-2xl border border-gray-200/85 overflow-hidden hover:border-gray-300 transition-colors flex flex-col lg:flex-row group">

                    {{-- In-Card Carousel (Touch-Swipe + Visible Mobile Arrows + Tappable Image Link) --}}
                    <div class="lg:w-80 xl:w-96 flex-shrink-0 relative overflow-hidden bg-gray-100 group/carousel"
                         x-data="{ activeSlide: 0, touchStartX: 0, touchStartY: 0,
                                   next() { this.activeSlide = this.activeSlide === type.images.length - 1 ? 0 : this.activeSlide + 1; },
                                   prev() { this.activeSlide = this.activeSlide === 0 ? type.images.length - 1 : this.activeSlide - 1; }
                                 }"
                         @touchstart.passive="touchStartX = $event.touches[0].clientX; touchStartY = $event.touches[0].clientY"
                         @touchend.passive="
                             if (type.images.length > 1) {
                                 const dx = touchStartX - $event.changedTouches[0].clientX;
                                 const dy = Math.abs(touchStartY - $event.changedTouches[0].clientY);
                                 if (Math.abs(dx) > 40 && Math.abs(dx) > dy) {
                                     dx > 0 ? next() : prev();
                                 }
                             }
                         ">
                        <template x-if="type.images && type.images.length > 0">
                            <div class="w-full h-64 lg:h-full lg:min-h-[260px] relative">
                                <a :href="type.url" class="block w-full h-full" :aria-label="`Lihat detail ${type.name}`">
                                    <template x-for="(img, index) in type.images" :key="index">
                                        <div x-show="activeSlide === index"
                                             x-transition:enter="transition ease-out duration-300"
                                             x-transition:enter-start="opacity-0"
                                             x-transition:enter-end="opacity-100"
                                             class="absolute inset-0 w-full h-full">
                                            <img :src="img.medium"
                                                 :srcset="`${img.thumb} 480w, ${img.medium} 960w`"
                                                 sizes="(max-width: 1024px) 100vw, 384px"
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
                                    <template x-for="fac in type.facility_names" :key="fac">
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

            {{-- Empty State (only if no active room types exist) --}}
            <div x-show="sortedRooms.length === 0" x-cloak class="bg-white rounded-2xl border border-gray-100 flex flex-col items-center justify-center py-12 px-5 text-center">
                <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mb-4">
                    <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                </div>
                <h3 class="text-lg font-bold text-gray-800">Belum ada tipe kamar tersedia</h3>
                <p class="text-sm text-gray-600 mt-2 max-w-md leading-relaxed">Silakan hubungi resepsionis kami untuk informasi ketersediaan kamar terbaru.</p>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('roomListApp', () => ({
        rooms: @js($roomsData),
        sortBy: 'default',

        get sortedRooms() {
            const list = [...this.rooms];

            if (this.sortBy === 'price_desc') {
                return list.sort((a, b) => b.base_price - a.base_price || a.order_index - b.order_index);
            }

            if (this.sortBy === 'price_asc') {
                return list.sort((a, b) => a.base_price - b.base_price || a.order_index - b.order_index);
            }

            // Rekomendasi: pertahankan urutan bawaan dari admin (sort_order)
            return list.sort((a, b) => a.order_index - b.order_index);
        }
    }));
});
</script>
@endpush
@endsection
