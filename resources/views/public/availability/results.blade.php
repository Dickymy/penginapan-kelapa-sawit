@extends('layouts.public')

@section('title', 'Hasil Pencarian Ketersediaan — Penginapan Kelapa Sawit')

@section('content')
<x-page-header
    variant="plain"
    eyebrow="Ketersediaan Kamar"
    title="Hasil Pencarian"
    subtitle="Daftar tipe kamar yang tersedia sesuai tanggal menginap dan jumlah tamu pilihan Anda."
    :breadcrumbs="[['label' => 'Hasil Pencarian']]">
    <x-slot:actions>
        <a href="{{ route('home') }}#cari-kamar"
           class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 py-2.5 bg-white border border-gray-300 text-gray-800 rounded-xl text-sm font-semibold hover:bg-gray-50 active:scale-[0.98] transition">
            <span>&larr; Ubah Pencarian</span>
        </a>
    </x-slot:actions>
</x-page-header>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
    {{-- Search Summary --}}
    <div class="bg-sand-50 border border-sand-200/90 rounded-2xl p-4 mb-6 sm:mb-8 flex flex-wrap items-center gap-x-6 gap-y-2 text-sm text-gray-800">
        <div class="flex items-center gap-1.5">
            <svg class="w-4 h-4 text-primary-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            <span class="font-semibold">Check-in:</span> {{ \Carbon\Carbon::parse(request('check_in'))->translatedFormat('d M Y') }}
        </div>
        <div class="flex items-center gap-1.5">
            <svg class="w-4 h-4 text-primary-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            <span class="font-semibold">Check-out:</span> {{ \Carbon\Carbon::parse(request('check_out'))->translatedFormat('d M Y') }}
        </div>
        <div class="flex items-center gap-1.5">
            <svg class="w-4 h-4 text-primary-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
            <span class="font-semibold">{{ \Carbon\Carbon::parse(request('check_in'))->diffInDays(\Carbon\Carbon::parse(request('check_out'))) }}</span> malam
        </div>
        <div class="flex items-center gap-1.5">
            <svg class="w-4 h-4 text-primary-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
            <span class="font-semibold">{{ request('guest_count', 1) }}</span> tamu
        </div>
    </div>

    @php
        $requestedRoomSlug = $selectedSlug ?? request('room_type');
        $requestedRoom = null;
        $isRequestedAvailable = false;

        if ($requestedRoomSlug) {
            $requestedRoom = collect($results)->first(function ($item) use ($requestedRoomSlug) {
                return isset($item['room_type']) && $item['room_type']->slug === $requestedRoomSlug;
            });
            if ($requestedRoom) {
                $isRequestedAvailable = $requestedRoom['available_count'] > 0;
            }
        }
        $otherResults = $requestedRoom
            ? collect($results)->reject(fn ($i) => $i['room_type']->slug === $requestedRoomSlug)->values()
            : collect($results);
        $hasOtherAvailable = $otherResults->where('available_count', '>', 0)->isNotEmpty();
        $availableResults = collect($results)->where('available_count', '>', 0);
        $allRoomsUnavailable = $results->isNotEmpty() && $availableResults->isEmpty();
        $allAvailableNeedExtraBed = $availableResults->isNotEmpty()
            && $availableResults->every(fn ($i) => ($i['exceeds_capacity'] ?? ($guestCount > $i['room_type']->capacity)));
    @endphp

    @if($requestedRoom && $isRequestedAvailable)
        <div class="bg-primary-50 border border-primary-200 rounded-2xl p-4 sm:p-5 mb-6 flex items-start gap-3">
            <svg class="w-6 h-6 text-primary-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <div class="min-w-0">
                <h3 class="text-base sm:text-lg font-bold text-primary-900">{{ $requestedRoom['room_type']->name }} tersedia!</h3>
                <p class="text-sm text-primary-800 mt-0.5 leading-relaxed">Kamar yang Anda lihat masih tersedia untuk tanggal pilihan Anda. Lanjutkan pemesanan di bawah ini.</p>
            </div>
        </div>
    @endif

    @if($requestedRoom && !$isRequestedAvailable)
        <div class="bg-amber-50 border-l-4 border-amber-500 p-4 sm:p-5 mb-6 sm:mb-8 rounded-r-2xl shadow-xs">
            <div class="flex items-start gap-3">
                <div class="flex-shrink-0">
                    <svg class="h-6 w-6 text-amber-500" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <h3 class="text-base sm:text-lg font-bold text-amber-900">Kamar Pilihan Anda Tidak Tersedia</h3>
                    <div class="mt-1 text-amber-800 text-sm leading-relaxed">
                        <p>Mohon maaf, tipe kamar <strong class="text-amber-950">{{ $requestedRoom['room_type']->name }}</strong> sedang tidak tersedia untuk tanggal yang Anda pilih.</p>
                        @if($hasOtherAvailable)
                            <p class="mt-2 font-medium">Sebagai alternatif, berikut tipe kamar lain yang masih tersedia pada tanggal tersebut.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if($allRoomsUnavailable && !$requestedRoom)
        <div class="bg-red-50 border border-red-200 rounded-2xl p-4 sm:p-5 mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-start gap-3 min-w-0">
                <svg class="w-6 h-6 text-red-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <div class="min-w-0">
                    <h3 class="text-base font-bold text-red-900">Semua kamar sudah terisi pada tanggal tersebut</h3>
                    <p class="text-sm text-red-800 mt-0.5 leading-relaxed">Seluruh kamar untuk {{ \Carbon\Carbon::parse($checkIn)->translatedFormat('d M Y') }} – {{ \Carbon\Carbon::parse($checkOut)->translatedFormat('d M Y') }} sedang dipesan atau tidak tersedia. Silakan coba tanggal lain atau hubungi kami.</p>
                </div>
            </div>
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 shrink-0">
                <a href="{{ route('home') }}#cari-kamar" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 bg-primary-600 text-white rounded-xl text-sm font-semibold hover:bg-primary-700 active:scale-[0.98] transition">
                    Ubah Tanggal
                </a>
                @php $waAllFull = \App\Support\WhatsApp::url(\App\Models\Setting::get('contact', 'whatsapp', ''), 'Halo, saya ingin bertanya ketersediaan kamar untuk tanggal ' . \Carbon\Carbon::parse($checkIn)->translatedFormat('d M Y') . ' sampai ' . \Carbon\Carbon::parse($checkOut)->translatedFormat('d M Y') . ' (' . $guestCount . ' tamu).'); @endphp
                @if($waAllFull)
                    <a href="{{ $waAllFull }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 bg-white border border-green-600 text-green-700 rounded-xl text-sm font-semibold hover:bg-green-50 active:scale-[0.98] transition">
                        Hubungi Penginapan
                    </a>
                @endif
            </div>
        </div>
    @endif

    @if($allAvailableNeedExtraBed)
        <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 sm:p-5 mb-6 flex items-start gap-3">
            <svg class="w-6 h-6 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="text-sm sm:text-base font-bold text-amber-950">Rekomendasi Extra Bed untuk {{ $guestCount }} Tamu</h3>
                    @if(isset($extraBedAddon) && $extraBedAddon)
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-900 border border-amber-200/80">
                            {{ trim($extraBedAddon->name) }} &middot; {{ $extraBedAddon->formatted_price }}
                        </span>
                    @endif
                </div>
                <p class="text-sm text-amber-900 mt-1 leading-relaxed">
                    Jumlah tamu melebihi kapasitas standar kamar kami. Semua kamar yang tersedia di bawah ini tetap dapat Anda pesan — silakan tambahkan layanan <strong>Extra Bed (Kasur Ekstra)</strong> di halaman pemesanan agar tetap nyaman.
                </p>
            </div>
        </div>
    @endif

    {{-- Results --}}
    @if($results->isEmpty())
        <div class="text-center py-10 px-5 bg-white border border-gray-100 rounded-2xl shadow-[0_8px_30px_rgb(0,0,0,0.04)]">
            <svg class="mx-auto h-12 w-12 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <p class="mt-4 text-gray-800 text-lg font-bold">Kamar tidak tersedia untuk tanggal tersebut</p>
            <p class="mt-1 text-gray-600 text-sm">
                {{ \Carbon\Carbon::parse($checkIn)->translatedFormat('d M Y') }} – {{ \Carbon\Carbon::parse($checkOut)->translatedFormat('d M Y') }} ({{ $nights }} malam, {{ $guestCount }} tamu)
            </p>
            <p class="mt-2 text-gray-500 text-sm">Coba pilih tanggal lain atau hubungi kami untuk bantuan ketersediaan.</p>
            <div class="mt-6 flex flex-col sm:flex-row items-stretch sm:items-center justify-center gap-3 max-w-md mx-auto">
                <a href="{{ route('home') }}#cari-kamar" class="inline-flex items-center justify-center w-full sm:w-auto min-h-[44px] px-5 py-2.5 bg-primary-600 text-white rounded-xl text-sm font-semibold hover:bg-primary-700 active:scale-[0.98] transition">
                    Ubah Pencarian
                </a>
                @php $waNoResult = \App\Support\WhatsApp::url(\App\Models\Setting::get('contact', 'whatsapp', ''), 'Halo, saya ingin bertanya ketersediaan kamar untuk tanggal ' . \Carbon\Carbon::parse($checkIn)->translatedFormat('d M Y') . ' sampai ' . \Carbon\Carbon::parse($checkOut)->translatedFormat('d M Y') . '.'); @endphp
                @if($waNoResult)
                <a href="{{ $waNoResult }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center w-full sm:w-auto min-h-[44px] px-5 py-2.5 border border-green-600 text-green-700 rounded-xl text-sm font-semibold hover:bg-green-50 active:scale-[0.98] transition">
                    <svg class="w-4 h-4 mr-2 shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/></svg>
                    Hubungi Penginapan
                </a>
                @endif
            </div>
        </div>
    @else
        <div class="grid gap-6">
            @php
                $hasShownUnavailableDivider = false;
                $hasShownOthersHeading = false;
                $firstOtherAvailable = $otherResults->isNotEmpty() && $otherResults->first()['available_count'] > 0;
            @endphp
            @foreach($results as $item)
                @php
                    $isSelected = $requestedRoom && $item['room_type']->slug === $requestedRoomSlug;
                    $isFullyBlocked = $item['available_count'] == 0 && isset($item['blocked_rooms']) && $item['blocked_rooms']->isNotEmpty();
                    $isFullyBooked = $item['available_count'] == 0 && !$isFullyBlocked;
                    $isPartiallyBlocked = $item['available_count'] > 0 && isset($item['blocked_rooms']) && $item['blocked_rooms']->isNotEmpty();
                    $exceedsCapacity = $item['exceeds_capacity'] ?? ($guestCount > $item['room_type']->capacity);
                    $extraGuests = $item['extra_guests'] ?? max(0, $guestCount - $item['room_type']->capacity);
                @endphp

                @if($requestedRoom && !$isSelected && !$hasShownOthersHeading)
                    <div class="pt-4 sm:pt-6">
                        <h2 class="text-lg sm:text-xl font-bold text-gray-900">Pilihan Kamar Lainnya</h2>
                        <p class="text-sm text-gray-500 mt-0.5">Bandingkan dengan tipe kamar lain pada tanggal yang sama.</p>
                    </div>
                    @php $hasShownOthersHeading = true; @endphp
                @endif

                @if(!$isSelected && $item['available_count'] == 0 && !$hasShownUnavailableDivider && $firstOtherAvailable)
                    <div class="flex items-center gap-4 py-4 mt-2">
                        <div class="h-px bg-gray-300 flex-1"></div>
                        <span class="text-sm font-semibold text-gray-400 uppercase tracking-widest">Tidak Tersedia</span>
                        <div class="h-px bg-gray-300 flex-1"></div>
                    </div>
                    @php $hasShownUnavailableDivider = true; @endphp
                @endif

                <div class="relative bg-white border {{ $isSelected ? ($item['available_count'] > 0 ? 'border-primary-500 ring-2 ring-primary-200 shadow-lg' : 'border-amber-400 ring-2 ring-amber-100 shadow-md') . ' group' : ($isFullyBlocked ? 'border-red-400 ring-1 ring-red-200 shadow-red-100' : 'border-gray-200 group hover:shadow-lg hover:border-primary-200 transition-all duration-300') }} rounded-xl shadow-sm overflow-hidden flex flex-col {{ $isFullyBooked && !$isSelected ? 'opacity-80' : '' }}">
                    @if($isSelected)
                        <div class="px-5 sm:px-6 py-2.5 text-xs sm:text-sm font-bold uppercase tracking-wider flex items-center gap-2 {{ $item['available_count'] > 0 ? 'bg-primary-600 text-white' : 'bg-amber-100 text-amber-900' }}">
                            <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                            <span>Kamar yang Anda pilih</span>
                        </div>
                    @endif
                    <div class="flex flex-col md:flex-row {{ $isFullyBlocked ? 'bg-red-50/30' : '' }}">
                    {{-- Room Image --}}
                    <div class="md:w-72 h-48 md:h-auto flex-shrink-0 relative overflow-hidden">
                        @if($item['room_type']->coverImage)
                            <x-lazy-image
                                :src="$item['room_type']->coverImage->medium_url"
                                :srcset="$item['room_type']->coverImage->thumb_url . ' 480w, ' . $item['room_type']->coverImage->medium_url . ' 960w'"
                                sizes="(max-width: 768px) 100vw, 288px"
                                :alt="$item['room_type']->name"
                                width="480" height="360"
                                class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105"
                                container-class="w-full h-full"
                                fallback-icon="room"
                                :fallback-text="$item['room_type']->name"
                            />
                        @else
                            <div class="w-full h-full bg-gray-200 flex items-center justify-center">
                                <svg class="w-16 h-16 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                            </div>
                        @endif
                        
                        @if($isFullyBlocked)
                            <div class="absolute inset-0 bg-gray-900/45 flex items-center justify-center backdrop-blur-[2px] p-4">
                                <span class="bg-gray-900/90 text-white px-5 py-2 rounded-xl font-bold uppercase tracking-wider text-xs sm:text-sm shadow-lg border border-white/15 text-center">
                                    Tidak Tersedia
                                </span>
                            </div>
                        @elseif($isFullyBooked)
                            <div class="absolute inset-0 bg-gray-900/40 flex items-center justify-center backdrop-blur-[2px]">
                                <span class="bg-gray-800 text-white px-5 py-2 rounded-xl font-bold uppercase tracking-wider text-xs sm:text-sm shadow-lg border border-gray-700/50">Penuh</span>
                            </div>
                        @endif
                    </div>

                    {{-- Room Info --}}
                    <div class="flex-1 min-w-0 p-5 sm:p-6 flex flex-col justify-between">
                        <div>
                            <h2 class="{{ $isSelected ? 'text-2xl' : 'text-xl' }} font-bold text-gray-900 group-hover:text-primary-700 transition-colors">
                                <a href="{{ route('rooms.show', [
                                    'slug' => $item['room_type']->slug,
                                    'check_in' => $checkIn->format('Y-m-d'),
                                    'check_out' => $checkOut->format('Y-m-d'),
                                    'guest_count' => $guestCount
                                ]) }}" class="hover:underline">
                                    {{ $item['room_type']->name }}
                                </a>
                            </h2>
                            <div class="mt-2 flex flex-wrap gap-3 text-sm text-gray-600">
                                <span class="flex items-center gap-1">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                    Kapasitas: {{ $item['room_type']->capacity }} tamu
                                </span>
                                <span class="flex items-center gap-1">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                                    {{ $item['room_type']->bed_count }} tempat tidur {{ $item['room_type']->bed_type ?? '' }}
                                </span>
                            </div>
                            @if($item['available_count'] > 0)
                                <p class="mt-2 text-sm text-green-700 font-semibold">
                                    {{ $item['available_count'] }} kamar tersedia
                                </p>
                                @if($exceedsCapacity)
                                    <div class="mt-2.5 bg-amber-50 border border-amber-200/90 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm text-amber-900 flex items-start gap-2">
                                        <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        <div class="min-w-0 leading-relaxed">
                                            <span class="font-bold text-amber-950">Rekomendasi Extra Bed</span>
                                            @if(isset($extraBedAddon) && $extraBedAddon)
                                                <span class="text-amber-800 font-semibold">({{ $extraBedAddon->formatted_price }})</span>
                                            @endif
                                            <span class="text-amber-800">
                                                &mdash; Kapasitas standar {{ $item['room_type']->capacity }} tamu (selisih +{{ $extraGuests }} tamu). Anda dapat menambahkan <strong>Extra Bed</strong> di halaman pemesanan.
                                            </span>
                                        </div>
                                    </div>
                                @endif
                            @else
                                <p class="mt-2 text-sm text-red-600 font-medium">
                                    Kamar tidak tersedia pada tanggal ini
                                </p>
                            @endif
                        </div>

                        <div class="mt-4 pt-4 border-t border-gray-100 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                            <div>
                                <p class="text-xs text-gray-500">Harga per malam</p>
                                <p class="text-xl font-extrabold text-primary-700">
                                    Rp{{ number_format($item['quote']['price_per_night'], 0, ',', '.') }}
                                </p>
                                <p class="text-sm text-gray-600 mt-0.5">
                                    Total {{ $nights }} malam:
                                    <span class="font-bold text-gray-900">Rp{{ number_format($item['quote']['total_amount'], 0, ',', '.') }}</span>
                                </p>
                            </div>
                            <div class="grid grid-cols-2 gap-2.5 w-full sm:w-auto sm:flex sm:items-center">
                                <a href="{{ route('rooms.show', [
                                        'slug' => $item['room_type']->slug,
                                        'check_in' => $checkIn->format('Y-m-d'),
                                        'check_out' => $checkOut->format('Y-m-d'),
                                        'guest_count' => $guestCount
                                    ]) }}"
                                   class="inline-flex items-center justify-center min-h-[44px] bg-white text-gray-700 border border-gray-300 px-4 py-2.5 rounded-xl font-semibold hover:bg-gray-50 hover:text-primary-700 text-sm transition-all duration-200 text-center active:scale-[0.98]">
                                    Lihat Detail
                                </a>
                                @if($item['available_count'] > 0)
                                    <a href="{{ route('booking.checkout', [
                                            'room_type_id' => $item['room_type']->id,
                                            'check_in' => $checkIn->format('Y-m-d'),
                                            'check_out' => $checkOut->format('Y-m-d'),
                                            'guest_count' => $guestCount,
                                        ]) }}"
                                       class="inline-flex items-center justify-center min-h-[44px] bg-primary-600 text-white px-5 py-2.5 rounded-xl font-semibold hover:bg-primary-700 hover:shadow-lg text-sm transition-all duration-200 text-center active:scale-[0.98]">
                                        {{ $isSelected ? 'Pesan Kamar Ini' : 'Pilih Kamar' }}
                                    </a>
                                @else
                                    <button type="button" disabled
                                            class="inline-flex items-center justify-center min-h-[44px] bg-gray-100 text-gray-500 px-5 py-2.5 rounded-xl font-semibold text-sm cursor-not-allowed text-center">
                                        Tidak Tersedia
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>

                    </div>

                    {{-- Polite Unavailable Info (no internal admin block notes leaked) --}}
                    @if($isFullyBlocked)
                        <div class="border-t border-gray-100 bg-gray-50 px-5 sm:px-6 py-3.5">
                            <div class="flex items-start gap-2.5 text-sm text-gray-700">
                                <svg class="w-5 h-5 text-gray-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>Kamar tipe ini sedang tidak dapat dipesan pada tanggal pilihan Anda. Silakan pilih tanggal lain atau tipe kamar yang tersedia.</span>
                            </div>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
