@extends('layouts.public')

@section('footer_class', 'pb-24 lg:pb-0')
@section('scroll_top_bottom', 'bottom-[6.5rem] lg:bottom-8')

@section('title', $roomType->name . ' — Penginapan Kelapa Sawit')
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags($roomType->description ?? 'Kamar ' . $roomType->name . ' di Penginapan Kelapa Sawit. Kapasitas hingga ' . $roomType->capacity . ' orang dengan fasilitas lengkap.'), 155))
@if($roomType->cover_image)
@section('og_image', $roomType->cover_image->large_url)
@elseif($roomType->images->first())
@section('og_image', $roomType->images->first()->large_url)
@endif

@section('content')
<div x-data="{
         formInView: false,
         highlightForm: false,
         highlightStartTimer: null,
         highlightEndTimer: null,
         focusBookingCard() {
             const el = document.getElementById('form-pemesanan');
             if (el) {
                 el.scrollIntoView({ behavior: 'smooth', block: 'start' });
             }
             this.triggerFormHighlight();
         },
         triggerFormHighlight(delayMs = 220, durationMs = 1900) {
             clearTimeout(this.highlightStartTimer);
             clearTimeout(this.highlightEndTimer);
             this.highlightForm = false;
             this.highlightStartTimer = setTimeout(() => {
                 this.highlightForm = true;
             }, delayMs);
             this.highlightEndTimer = setTimeout(() => {
                 this.highlightForm = false;
             }, delayMs + durationMs);
         }
     }"
     @click.document="if ($event.target.closest('a[href$=\'#form-pemesanan\']')) { triggerFormHighlight(220, 1900); }"
     x-init="
         $nextTick(() => {
             const el = document.getElementById('form-pemesanan');
             if (el && 'IntersectionObserver' in window) {
                 const obs = new IntersectionObserver(([entry]) => {
                     formInView = entry.isIntersecting;
                 }, { threshold: 0.1, rootMargin: '0px 0px -60px 0px' });
                 obs.observe(el);
             }
             if (window.location.hash === '#form-pemesanan') {
                 triggerFormHighlight(350, 1800);
             }
         })
     ">
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 md:py-12 pb-28 lg:pb-12">
    {{-- Breadcrumb & Back Button --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumb-list flex flex-wrap items-center text-xs sm:text-sm text-gray-600">
                <li class="inline-flex items-center">
                    <a href="{{ route('home') }}" class="hover:text-primary-700 hover:underline underline-offset-4">Beranda</a>
                </li>
                <li class="inline-flex items-center">
                    @if(request()->has(['check_in', 'check_out']))
                        <a href="{{ route('availability.search', request()->only(['check_in', 'check_out', 'guest_count'])) }}" class="hover:text-primary-700 hover:underline underline-offset-4">Hasil Pencarian</a>
                    @else
                        <a href="{{ route('rooms.index') }}" class="hover:text-primary-700 hover:underline underline-offset-4">Kamar</a>
                    @endif
                </li>
                <li class="inline-flex items-center">
                    <a href="{{ url()->current() }}" aria-current="page" class="font-semibold text-gray-900">{{ $roomType->name }}</a>
                </li>
            </ol>
        </nav>

        @if(request()->has(['check_in', 'check_out']))
        <a href="{{ route('availability.search', request()->only(['check_in', 'check_out', 'guest_count'])) }}" 
           class="inline-flex items-center justify-center min-h-[44px] text-sm font-semibold text-primary-700 hover:text-primary-800 bg-primary-50 hover:bg-primary-100 px-4 py-2.5 rounded-xl transition-colors">
            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Kembali ke Hasil Pencarian
        </a>
        @endif
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        {{-- Left: Images & Description --}}
        <div class="lg:col-span-2 space-y-6">
            {{-- Image Gallery --}}
            @if($roomType->images->isNotEmpty())
            <div x-data="{ 
                    activeImage: 0, 
                    totalImages: {{ $roomType->images->count() }},
                    autoSlideInterval: null,
                    lightboxOpen: false,
                    isHovering: false,
                    touchStartX: 0,
                    touchStartY: 0,
                    nextImage(manual = false) {
                        this.activeImage = (this.activeImage + 1) % this.totalImages;
                        if (manual) this.resetAutoSlide();
                    },
                    prevImage(manual = false) {
                        this.activeImage = (this.activeImage - 1 + this.totalImages) % this.totalImages;
                        if (manual) this.resetAutoSlide();
                    },
                    setImage(index) {
                        this.activeImage = index;
                        this.resetAutoSlide();
                    },
                    resetAutoSlide() {
                        this.stopAutoSlide();
                        this.startAutoSlide();
                    },
                    startAutoSlide() {
                        this.stopAutoSlide();
                        if (this.totalImages > 1 && !this.lightboxOpen && !this.isHovering) {
                            this.autoSlideInterval = setInterval(() => this.nextImage(false), 4000);
                        }
                    },
                    stopAutoSlide() {
                        if (this.autoSlideInterval) {
                            clearInterval(this.autoSlideInterval);
                            this.autoSlideInterval = null;
                        }
                    },
                    openLightbox() {
                        this.lightboxOpen = true;
                        this.stopAutoSlide();
                        document.body.style.overflow = 'hidden';
                    },
                    closeLightbox() {
                        if (!this.lightboxOpen) return;
                        this.lightboxOpen = false;
                        this.startAutoSlide();
                        document.body.style.overflow = '';
                    }
                 }" 
                 x-init="startAutoSlide()"
                 @mouseenter="isHovering = true; stopAutoSlide()"
                 @mouseleave="isHovering = false; startAutoSlide()"
                 @keydown.window.escape="if (lightboxOpen) closeLightbox()"
                 @keydown.window.arrow-right="if(lightboxOpen) nextImage(true)"
                 @keydown.window.arrow-left="if(lightboxOpen) prevImage(true)"
                 class="space-y-4">
                
                <div @click="openLightbox()"
                     @touchstart.passive="touchStartX = $event.touches[0].clientX; touchStartY = $event.touches[0].clientY; isHovering = true; stopAutoSlide()"
                     @touchend.passive="
                        isHovering = false;
                        startAutoSlide();
                        const dx = touchStartX - $event.changedTouches[0].clientX;
                        const dy = Math.abs(touchStartY - $event.changedTouches[0].clientY);
                        if (totalImages > 1 && Math.abs(dx) > 45 && Math.abs(dx) > dy) {
                            dx > 0 ? nextImage(true) : prevImage(true);
                        }
                     "
                     class="relative rounded-2xl overflow-hidden bg-gray-100 group shadow-sm border border-gray-100 cursor-zoom-in">
                    @foreach($roomType->images as $index => $image)
                    <div x-show="activeImage === {{ $index }}"
                         x-transition:enter="transition ease-out duration-500"
                         x-transition:enter-start="opacity-0 scale-105"
                         x-transition:enter-end="opacity-100 scale-100"
                         style="display: {{ $index === 0 ? 'block' : 'none' }};">
                        <img src="{{ $image->large_url }}"
                             alt="{{ $image->alt_text ?? $roomType->name }}"
                             {{ $index === 0 ? '' : 'loading=lazy' }}
                             decoding="{{ $index === 0 ? 'sync' : 'async' }}"
                             width="1920" height="1440"
                             x-init="$nextTick(() => { if ($el.complete) { $el.style.filter='blur(0px)'; $el.style.opacity='1'; $el.style.transform='scale(1)'; } })"
                             x-on:load="$el.style.filter='blur(0px)'; $el.style.opacity='1'; $el.style.transform='scale(1)';"
                             x-on:error="$el.style.filter='blur(0px)'; $el.style.opacity='1'; $el.style.transform='scale(1)';"
                             style="filter: blur(10px); transform: scale(1.02); opacity: 0.2; transition: filter 0.5s ease, transform 0.5s ease, opacity 0.5s ease;"
                             class="w-full h-72 md:h-96 lg:h-[450px] object-cover">
                    </div>
                    @endforeach

                    {{-- Subtle Mobile Zoom Hint --}}
                    <div class="absolute top-3 right-3 z-10 px-2.5 py-1 rounded-full bg-black/50 backdrop-blur-md text-white text-xs font-medium pointer-events-none opacity-100 md:opacity-0 md:group-hover:opacity-100 transition-opacity flex items-center gap-1">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7"/></svg>
                        <span>Ketuk perbesar</span>
                    </div>

                    @if($roomType->images->count() > 1)
                        {{-- Prev/Next Buttons --}}
                        <button type="button" @click.stop.prevent="prevImage(true)" class="absolute left-2.5 md:left-4 top-1/2 -translate-y-1/2 w-11 h-11 rounded-full bg-white/90 hover:bg-white active:scale-95 text-gray-800 shadow-md flex items-center justify-center opacity-100 md:opacity-0 md:group-hover:opacity-100 md:focus-visible:opacity-100 transition-all duration-200 cursor-pointer" aria-label="Gambar sebelumnya">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                        </button>
                        <button type="button" @click.stop.prevent="nextImage(true)" class="absolute right-2.5 md:right-4 top-1/2 -translate-y-1/2 w-11 h-11 rounded-full bg-white/90 hover:bg-white active:scale-95 text-gray-800 shadow-md flex items-center justify-center opacity-100 md:opacity-0 md:group-hover:opacity-100 md:focus-visible:opacity-100 transition-all duration-200 cursor-pointer" aria-label="Gambar selanjutnya">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                        </button>

                        {{-- Pagination Dots inside image --}}
                        <div class="absolute bottom-3 left-0 right-0 flex justify-center gap-1.5 z-10 pointer-events-none">
                            @foreach($roomType->images as $index => $image)
                            <span class="h-1.5 rounded-full transition-all duration-300 shadow-sm" :class="activeImage === {{ $index }} ? 'bg-white w-5' : 'bg-white/60 w-1.5'"></span>
                            @endforeach
                        </div>
                    @endif
                </div>

                @if($roomType->images->count() > 1)
                <div class="flex gap-2.5 overflow-x-auto pb-2 scroll-smooth" style="scrollbar-width: thin;">
                    @foreach($roomType->images as $index => $image)
                    <button @click="setImage({{ $index }})" class="flex-shrink-0 rounded-xl overflow-hidden border-2 transition-all duration-200 bg-gray-100" :class="activeImage === {{ $index }} ? 'border-primary-500 opacity-100 shadow-md ring-2 ring-primary-500/30' : 'border-transparent hover:border-gray-300 opacity-70 hover:opacity-100'">
                        <img src="{{ $image->thumb_url }}" alt="" loading="lazy" decoding="async" width="80" height="56"
                             x-init="$nextTick(() => { if ($el.complete) { $el.style.filter='blur(0px)'; $el.style.opacity='1'; $el.style.transform='scale(1)'; } })"
                             x-on:load="$el.style.filter='blur(0px)'; $el.style.opacity='1'; $el.style.transform='scale(1)';"
                             x-on:error="$el.style.filter='blur(0px)'; $el.style.opacity='1'; $el.style.transform='scale(1)';"
                             style="filter: blur(4px); transform: scale(1.02); opacity: 0.3; transition: filter 0.4s ease, transform 0.4s ease, opacity 0.4s ease;"
                             class="w-24 h-16 object-cover">
                    </button>
                    @endforeach
                </div>
                @endif

                {{-- Lightbox / Fullscreen Modal --}}
                <div x-show="lightboxOpen" style="display: none;" class="fixed inset-0 z-[100] flex items-center justify-center bg-black/95 backdrop-blur-sm"
                     x-transition:enter="transition ease-out duration-300"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-transition:leave="transition ease-in duration-200"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0">
                    
                    {{-- Close Button --}}
                    <button @click="closeLightbox()" class="absolute top-4 right-4 md:top-6 md:right-6 text-white/70 hover:text-white bg-black/20 hover:bg-black/50 p-2 rounded-full backdrop-blur-md transition-all z-50 focus:outline-none" aria-label="Tutup">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>

                    @if($roomType->images->count() > 1)
                        {{-- Lightbox Prev Button --}}
                        <button @click.prevent="prevImage(true)" class="absolute left-2 md:left-8 top-1/2 -translate-y-1/2 text-white/70 hover:text-white bg-black/20 hover:bg-black/50 p-3 md:p-4 rounded-full backdrop-blur-md transition-all z-50 focus:outline-none" aria-label="Sebelumnya">
                            <svg class="w-6 h-6 md:w-8 md:h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                        </button>
                        
                        {{-- Lightbox Next Button --}}
                        <button @click.prevent="nextImage(true)" class="absolute right-2 md:right-8 top-1/2 -translate-y-1/2 text-white/70 hover:text-white bg-black/20 hover:bg-black/50 p-3 md:p-4 rounded-full backdrop-blur-md transition-all z-50 focus:outline-none" aria-label="Selanjutnya">
                            <svg class="w-6 h-6 md:w-8 md:h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                        </button>
                    @endif

                    {{-- Image Container inside Lightbox --}}
                    <div class="relative w-full h-full max-w-7xl mx-auto flex items-center justify-center p-4 md:p-12" @click.self="closeLightbox()">
                        @foreach($roomType->images as $index => $image)
                        <img x-show="activeImage === {{ $index }}"
                             x-transition:enter="transition ease-out duration-300"
                             x-transition:enter-start="opacity-0 scale-95"
                             x-transition:enter-end="opacity-100 scale-100"
                             :src="lightboxOpen ? @js($image->large_url) : ''"
                             loading="lazy"
                             alt="{{ $image->alt_text ?? $roomType->name }}"
                             class="max-w-full max-h-full object-contain rounded-lg shadow-2xl"
                             style="display: none;">
                        @endforeach

                        @if($roomType->images->count() > 1)
                        {{-- Lightbox Dots --}}
                        <div class="absolute bottom-6 md:bottom-8 left-0 right-0 flex justify-center gap-2 z-50">
                            @foreach($roomType->images as $index => $image)
                            <button @click="setImage({{ $index }})" class="h-2 rounded-full transition-all duration-300 focus:outline-none" :class="activeImage === {{ $index }} ? 'bg-white w-6 shadow-md' : 'bg-white/40 hover:bg-white/80 w-2'"></button>
                            @endforeach
                        </div>
                        @endif
                    </div>
                </div>

            </div>
            @else
            <div class="w-full h-72 md:h-96 relative flex flex-col items-center justify-center overflow-hidden rounded-2xl bg-sand-50 border border-sand-200/80">
                <div class="relative z-10 flex flex-col items-center text-gray-400">
                    <svg class="w-12 h-12 mb-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">Foto Kamar Belum Tersedia</span>
                </div>
            </div>
            @endif

                {{-- Mobile-only Room Header Card --}}
            <div class="lg:hidden bg-white border border-gray-200/85 rounded-2xl p-4 sm:p-5 space-y-3">
                <div>
                    <h1 class="font-display text-xl sm:text-2xl font-semibold text-gray-900 tracking-[-0.015em] leading-snug">{{ $roomType->name }}</h1>
                    @if($roomType->review_count > 0)
                        <div class="flex items-center mt-1.5 text-sm">
                            <span class="font-bold text-gray-900 mr-2">{{ number_format($roomType->average_rating, 1) }}</span>
                            <x-star-rating :rating="$roomType->average_rating" size="4" />
                            <a href="#ulasan" class="ml-2 text-xs text-primary-700 font-semibold">({{ $roomType->review_count }} Ulasan)</a>
                        </div>
                    @else
                        <div class="mt-1 text-xs text-gray-500">Belum ada ulasan</div>
                    @endif
                </div>

                <div class="flex flex-wrap gap-2 text-xs">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-gray-50 border border-gray-100 text-gray-700 font-medium whitespace-nowrap">
                        <svg class="w-3.5 h-3.5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        Kapasitas {{ $roomType->capacity }} orang
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-gray-50 border border-gray-100 text-gray-700 font-medium whitespace-nowrap">
                        <svg class="w-3.5 h-3.5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        {{ $roomType->bed_count }} tempat tidur {{ $roomType->bed_type ?? '' }}
                    </span>
                </div>

                <div class="pt-3 border-t border-gray-100 flex items-center justify-between gap-2">
                    <div class="min-w-0 flex-1">
                        <p class="text-xs text-gray-500 font-medium">Harga per malam</p>
                        <div class="flex items-baseline gap-1.5 flex-nowrap">
                            <span class="text-xl sm:text-2xl font-black text-primary-700 whitespace-nowrap">Rp{{ number_format($roomType->base_price, 0, ',', '.') }}</span>
                            <span class="text-xs text-gray-500 whitespace-nowrap">/ malam</span>
                        </div>
                    </div>
                    <a href="#form-pemesanan"
                       @click.prevent="focusBookingCard()"
                       class="shrink-0 min-h-[44px] px-4 py-2.5 bg-primary-50 text-primary-700 text-sm font-bold rounded-xl border border-primary-200 hover:bg-primary-100 transition active:scale-[0.98] whitespace-nowrap inline-flex items-center gap-1 cursor-pointer">
                        <span>Pilih Tanggal</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                    </a>
                </div>
            </div>

            {{-- Description --}}
            @if($roomType->description)
            <div class="prose prose-sm max-w-none text-gray-700">
                <h2 class="text-xl font-bold text-gray-800">Deskripsi</h2>
                {!! nl2br(e($roomType->description)) !!}
            </div>
            @endif

            {{-- Facilities --}}
            @if($roomType->facilities->isNotEmpty())
            <div>
                <h2 class="text-xl font-bold text-gray-800 mb-3">Fasilitas</h2>
                <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                    @foreach($roomType->facilities as $facility)
                    <div class="flex items-center space-x-2 text-sm text-gray-700">
                        <svg class="w-4 h-4 text-primary-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>{{ $facility->name }}</span>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            {{-- Reviews --}}
            @if($reviews->isNotEmpty())
            <div id="ulasan" class="pt-8 border-t border-gray-100">
                <h2 class="text-xl font-bold text-gray-800 mb-6">Ulasan Tamu</h2>
                
                <div class="space-y-6">
                    @foreach($reviews as $review)
                    <div class="bg-gray-50 rounded-xl p-5 border border-gray-100">
                        <div class="flex items-start justify-between mb-3">
                            <div>
                                <div class="font-semibold text-gray-900">{{ $review->user?->name ?? 'Tamu' }}</div>
                                <div class="text-xs text-gray-500 mt-0.5">{{ $review->created_at->translatedFormat('d M Y') }}</div>
                            </div>
                            <div class="bg-white px-2 py-1 rounded border border-gray-200">
                                <x-star-rating :rating="$review->rating" size="4" />
                            </div>
                        </div>
                        @if($review->title)
                            <div class="font-bold text-gray-800 mb-1">{{ $review->title }}</div>
                        @endif
                        <p class="text-sm text-gray-600 italic">"{{ $review->comment }}"</p>
                        
                        @if($review->admin_reply)
                        <div class="mt-4 pl-4 border-l-2 border-primary-500">
                            <div class="text-xs font-semibold text-primary-700 mb-1">Balasan dari Penginapan:</div>
                            <p class="text-sm text-gray-700">{{ $review->admin_reply }}</p>
                        </div>
                        @endif
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>

        {{-- Right: Info & CTA --}}
        <div>
            <div id="form-pemesanan"
                 :class="highlightForm
                     ? 'ring-2 ring-primary-600 ring-offset-2 border-primary-300 shadow-[0_12px_36px_-8px_rgba(22,163,74,0.28)] motion-safe:scale-[1.01]'
                     : 'border-gray-100 shadow-[0_8px_30px_rgb(0,0,0,0.06)]'"
                 class="bg-white border rounded-2xl p-5 sm:p-6 sticky top-24 space-y-4 scroll-mt-24 transition-all duration-300">
                {{-- Mobile Form Heading (avoid duplicating Room Header on mobile) --}}
                <div class="lg:hidden">
                    <h2 class="text-lg font-bold text-gray-900">Cek Ketersediaan &amp; Pesan</h2>
                    <p class="text-xs text-gray-500 mt-0.5">Pilih tanggal menginap dan jumlah tamu Anda.</p>
                </div>

                {{-- Desktop Room Summary inside Sidebar --}}
                <div class="hidden lg:block space-y-4">
                    <div>
                        <h2 class="font-display text-2xl font-semibold text-gray-900">{{ $roomType->name }}</h2>
                        @if($roomType->review_count > 0)
                            <div class="flex items-center mt-2 text-sm">
                                <span class="font-bold text-gray-900 mr-2">{{ number_format($roomType->average_rating, 1) }}</span>
                                <x-star-rating :rating="$roomType->average_rating" size="5" />
                                <a href="#ulasan" class="ml-2 text-primary-600 hover:text-primary-800 transition-colors">
                                    ({{ $roomType->review_count }} Ulasan)
                                </a>
                            </div>
                        @else
                            <div class="mt-2 text-sm text-gray-500">Belum ada ulasan</div>
                        @endif
                    </div>

                    <div class="space-y-2 text-sm text-gray-600">
                        <div class="flex justify-between">
                            <span>Kapasitas</span>
                            <span class="font-medium text-gray-800">{{ $roomType->capacity }} orang</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Tempat Tidur</span>
                            <span class="font-medium text-gray-800">{{ $roomType->bed_count }} tempat tidur {{ $roomType->bed_type ?? '' }}</span>
                        </div>
                    </div>

                    <div class="border-t border-gray-100 pt-4">
                        <p class="text-xs text-gray-500 font-medium mb-0.5">Harga per malam</p>
                        <div class="flex items-baseline gap-1.5">
                            <p class="text-3xl font-extrabold text-primary-700 whitespace-nowrap">Rp{{ number_format($roomType->base_price, 0, ',', '.') }}</p>
                            <span class="text-sm text-gray-500">/ malam</span>
                        </div>
                    </div>
                </div>

                {{-- Booking Form --}}
                @php
                    $rawQueryCheckIn = is_string(request('check_in')) ? request('check_in') : '';
                    $rawQueryCheckOut = is_string(request('check_out')) ? request('check_out') : '';
                    $defaultCheckIn = $rawQueryCheckIn !== '' ? $rawQueryCheckIn : date('Y-m-d');
                    $defaultCheckOut = $rawQueryCheckOut !== '' ? $rawQueryCheckOut : date('Y-m-d', strtotime('+1 day'));
                @endphp
                <form action="{{ route('availability.search') }}" :action="buttonConfig.action" method="GET" class="space-y-4 lg:border-t lg:border-gray-100 lg:pt-4"
                      x-data="{
                          submitting: false,
                          initialCheckIn: @js($rawQueryCheckIn),
                          initialCheckOut: @js($rawQueryCheckOut),
                          checkIn: @js($defaultCheckIn),
                          checkOut: @js($defaultCheckOut),
                          guestCount: {{ max(1, min(4, (int) request('guest_count', min(2, $roomType->capacity)))) }},
                          baseCapacity: {{ (int) $roomType->capacity }},
                          isAvailableForSearch: {{ isset($isAvailableForSearch) ? ($isAvailableForSearch ? 'true' : 'false') : 'null' }},
                          checkoutUrl: @js(route('booking.checkout')),
                          searchUrl: @js(route('availability.search')),
                          error: '',
                          get isDateModified() {
                              if (!this.initialCheckIn) return true;
                              return this.checkIn !== this.initialCheckIn || this.checkOut !== this.initialCheckOut;
                          },
                          get minCheckOut() {
                              if (!this.checkIn) return @js(date('Y-m-d', strtotime('+1 day')));
                              const next = new Date(this.checkIn + 'T00:00:00');
                              if (Number.isNaN(next.getTime())) return @js(date('Y-m-d', strtotime('+1 day')));
                              next.setDate(next.getDate() + 1);
                              return `${next.getFullYear()}-${String(next.getMonth() + 1).padStart(2, '0')}-${String(next.getDate()).padStart(2, '0')}`;
                          },
                          get buttonConfig() {
                              if (!this.isDateModified && this.isAvailableForSearch === true) {
                                  return {
                                      text: 'Lanjut Isi Data Pemesanan',
                                      action: this.checkoutUrl,
                                      disabled: false,
                                      class: 'bg-primary-600 text-white hover:bg-primary-700 disabled:opacity-60'
                                  };
                              }
                              if (!this.isDateModified && this.isAvailableForSearch === false) {
                                  return {
                                      text: 'Kamar Tidak Tersedia',
                                      action: this.searchUrl,
                                      disabled: true,
                                      class: 'bg-gray-200 text-gray-500 cursor-not-allowed'
                                  };
                              }
                              return {
                                  text: 'Cek Ketersediaan',
                                  action: this.searchUrl,
                                  disabled: false,
                                  class: 'bg-primary-600 text-white hover:bg-primary-700 disabled:opacity-60'
                              };
                          },
                          adjustCheckOut() {
                              if (!this.checkIn) return;
                              const minOut = this.minCheckOut;
                              if (!this.checkOut || this.checkOut <= this.checkIn) {
                                  this.checkOut = minOut;
                              }
                          },
                          incrementGuest() { if (this.guestCount < 4) this.guestCount++; },
                          decrementGuest() { if (this.guestCount > 1) this.guestCount--; }
                      }"
                      @submit.prevent="
                          if (submitting) return;
                          error = '';
                          if (!checkIn) { error = 'Pilih tanggal check-in terlebih dahulu.'; return; }
                          if (!checkOut) { error = 'Pilih tanggal check-out terlebih dahulu.'; return; }
                          if (checkOut <= checkIn) { error = 'Tanggal check-out harus setelah tanggal check-in.'; return; }
                          if (buttonConfig.disabled) return;
                          submitting = true;
                          $el.action = buttonConfig.action;
                          window.pksSubmit($el);
                      "
                      @pageshow.window="submitting = false"
                      x-init="$watch('checkIn', () => adjustCheckOut())">
                      
                    <template x-if="buttonConfig.action === checkoutUrl">
                        <input type="hidden" name="room_type_id" value="{{ $roomType->id }}">
                    </template>
                    <template x-if="buttonConfig.action !== checkoutUrl">
                        <input type="hidden" name="room_type" value="{{ $roomType->slug }}">
                    </template>

                    {{-- Error Message --}}
                    <template x-if="error">
                        <p class="text-xs text-red-700 bg-red-50 border border-red-200 rounded-xl px-3.5 py-2.5" x-text="error"></p>
                    </template>

                    @if($errors->any())
                        <p class="text-xs text-red-700 bg-red-50 border border-red-200 rounded-xl px-3.5 py-2.5">{{ $errors->first() }}</p>
                    @endif

                    <div>
                        <label for="room_check_in" class="block text-sm font-medium text-gray-700 mb-1.5">Tanggal Check-in <span class="text-red-500">*</span></label>
                        <input type="date" id="room_check_in" name="check_in" min="{{ date('Y-m-d') }}" required
                               x-model="checkIn"
                               class="w-full min-h-[44px] py-2.5 px-3.5 border-gray-300 rounded-xl text-base sm:text-sm shadow-xs focus:ring-primary-500 focus:border-primary-500">
                    </div>
                    <div>
                        <label for="room_check_out" class="block text-sm font-medium text-gray-700 mb-1.5">Tanggal Check-out <span class="text-red-500">*</span></label>
                        <input type="date" id="room_check_out" name="check_out" :min="minCheckOut" required
                               x-model="checkOut"
                               class="w-full min-h-[44px] py-2.5 px-3.5 border-gray-300 rounded-xl text-base sm:text-sm shadow-xs focus:ring-primary-500 focus:border-primary-500">
                    </div>
                    <div>
                        <label for="room_guest_count" class="block text-sm font-medium text-gray-700 mb-1.5">Jumlah Tamu</label>
                        <div class="flex items-center min-h-[44px] border border-gray-300 rounded-xl shadow-xs overflow-hidden bg-white">
                            <button type="button" @click="decrementGuest()"
                                    class="min-w-[44px] min-h-[44px] inline-flex items-center justify-center text-gray-700 hover:bg-gray-100 active:bg-gray-200 transition text-lg font-bold"
                                    :class="guestCount <= 1 && 'opacity-40 cursor-not-allowed'"
                                    :disabled="guestCount <= 1" aria-label="Kurangi tamu">−</button>
                            <input type="number" id="room_guest_count" name="guest_count" x-model="guestCount" min="1" max="4" readonly
                                   class="flex-1 text-center border-0 focus:ring-0 text-base sm:text-sm font-semibold py-2.5 bg-transparent [-moz-appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                            <button type="button" @click="incrementGuest()"
                                    class="min-w-[44px] min-h-[44px] inline-flex items-center justify-center text-gray-700 hover:bg-gray-100 active:bg-gray-200 transition text-lg font-bold"
                                    :class="guestCount >= 4 && 'opacity-40 cursor-not-allowed'"
                                    :disabled="guestCount >= 4" aria-label="Tambah tamu">+</button>
                        </div>
                        <p x-show="guestCount > baseCapacity" x-cloak class="mt-2 text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-xl px-3 py-2 leading-relaxed">
                            Kapasitas standar {{ $roomType->capacity }} tamu. Anda dapat menambah <strong>Kasur Ekstra</strong> di halaman berikutnya.
                        </p>
                    </div>
                    <button type="submit" :disabled="buttonConfig.disabled || submitting"
                            :class="buttonConfig.class"
                            class="w-full min-h-[44px] px-4 py-3.5 rounded-xl font-bold text-sm sm:text-base active:scale-[0.98] transition-all duration-200 inline-flex items-center justify-center">
                        <svg x-show="submitting" x-cloak class="animate-spin -ml-1 mr-2 h-4 w-4 text-current" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span x-show="!submitting" x-text="buttonConfig.text"></span>
                        <span x-show="submitting" x-cloak x-text="buttonConfig.action === checkoutUrl ? 'Memproses...' : 'Mencari...'"></span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Sticky Mobile Booking Bar --}}
<div x-show="!formInView"
     x-cloak
     x-transition:enter="transition ease-out duration-300 transform"
     x-transition:enter-start="translate-y-full opacity-0"
     x-transition:enter-end="translate-y-0 opacity-100"
     x-transition:leave="transition ease-in duration-200 transform"
     x-transition:leave-start="translate-y-0 opacity-100"
     x-transition:leave-end="translate-y-full opacity-0"
     class="lg:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-md border-t border-gray-200/80 px-4 pt-2.5 pb-[calc(0.85rem+env(safe-area-inset-bottom,0px))] shadow-[0_-8px_30px_rgba(0,0,0,0.08)]">
    <div class="flex items-center justify-between gap-3 max-w-md mx-auto">
        <div class="min-w-0 flex-1">
            <p class="text-xs font-medium text-gray-500 truncate">Harga per malam</p>
            <div class="flex items-baseline gap-1 flex-nowrap">
                <span class="text-lg font-black text-primary-700 whitespace-nowrap">Rp{{ number_format($roomType->base_price, 0, ',', '.') }}</span>
                <span class="text-xs text-gray-500 whitespace-nowrap">/ malam</span>
            </div>
        </div>
        <a href="#form-pemesanan"
           @click.prevent="focusBookingCard()"
           class="shrink-0 min-h-[44px] px-4 py-2.5 bg-primary-600 text-white rounded-xl font-bold text-sm hover:bg-primary-700 active:scale-[0.98] shadow-md shadow-primary-600/25 transition-all inline-flex items-center gap-1.5 whitespace-nowrap">
            <span>Pilih Tanggal</span>
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
        </a>
    </div>
</div>
</div>
@endsection
