@extends('layouts.admin')

@section('title', 'Booking Manual')
@section('page-title', 'Booking Manual')

@section('content')
@php
    $prefillRoomId = (string) old('room_id', is_scalar(request('room_id')) ? request('room_id') : '');
    $rawCheckIn = old('check_in', is_string(request('check_in')) ? request('check_in') : date('Y-m-d'));
    try {
        $prefillCheckInCarbon = \Carbon\Carbon::parse((string) $rawCheckIn);
    } catch (\Throwable) {
        $prefillCheckInCarbon = now();
    }
    $prefillCheckIn = $prefillCheckInCarbon->format('Y-m-d');
    $rawCheckOut = old('check_out', $prefillCheckInCarbon->copy()->addDay()->format('Y-m-d'));
    try {
        $prefillCheckOut = \Carbon\Carbon::parse((string) $rawCheckOut)->format('Y-m-d');
    } catch (\Throwable) {
        $prefillCheckOut = $prefillCheckInCarbon->copy()->addDay()->format('Y-m-d');
    }
@endphp
<div class="" x-data="{
    rooms: {{ Js::from($roomsJson) }},
    members: {{ Js::from($membersJson ?? []) }},
    selectedMemberId: @js((string) old('user_id', '')),
    memberSearch: '',
    guestName: @js((string) old('guest_name', '')),
    guestWhatsapp: @js((string) old('guest_whatsapp', '')),
    guestEmail: @js((string) old('guest_email', '')),
    selectedRoom: @js($prefillRoomId),
    pricePerNight: {{ (int) old('price_per_night', 0) }},
    checkIn: @js($prefillCheckIn),
    checkOut: @js($prefillCheckOut),
    get selectedMember() {
        if (!this.selectedMemberId) return null;
        return this.members.find(m => String(m.id) === String(this.selectedMemberId)) || null;
    },
    get filteredMembers() {
        const q = this.memberSearch.trim().toLowerCase();
        if (!q) return [];
        return this.members.filter(m =>
            (m.name && m.name.toLowerCase().includes(q)) ||
            (m.email && m.email.toLowerCase().includes(q)) ||
            (m.whatsapp && m.whatsapp.toLowerCase().includes(q))
        ).slice(0, 6);
    },
    pickMember(member) {
        this.selectedMemberId = String(member.id);
        this.memberSearch = '';
        if (member.name) this.guestName = member.name;
        if (member.whatsapp) this.guestWhatsapp = member.whatsapp;
        if (member.email) this.guestEmail = member.email;
    },
    clearMember() {
        this.selectedMemberId = '';
        this.memberSearch = '';
    },
    get minCheckOut() {
        if (!this.checkIn) return @js(date('Y-m-d', strtotime('+1 day')));
        const next = new Date(this.checkIn + 'T00:00:00');
        if (Number.isNaN(next.getTime())) return @js(date('Y-m-d', strtotime('+1 day')));
        next.setDate(next.getDate() + 1);
        return next.getFullYear() + '-' + String(next.getMonth() + 1).padStart(2, '0') + '-' + String(next.getDate()).padStart(2, '0');
    },
    get nights() {
        if (!this.checkIn || !this.checkOut) return 0;
        const diff = new Date(this.checkOut) - new Date(this.checkIn);
        return Math.max(0, Math.ceil(diff / (1000 * 60 * 60 * 24)));
    },
    get estimatedTotal() {
        return this.nights * this.pricePerNight;
    },
    get selectedRoomData() {
        return this.rooms.find(r => r.id == this.selectedRoom);
    },
    selectRoom(forcePrice = true) {
        const room = this.selectedRoomData;
        if (room && (forcePrice || !this.pricePerNight)) {
            this.pricePerNight = room.base_price;
        }
    },
    adjustCheckOut() {
        if (!this.checkIn) return;
        const next = new Date(this.checkIn + 'T00:00:00');
        next.setDate(next.getDate() + 1);
        const minOut = next.getFullYear() + '-' + String(next.getMonth() + 1).padStart(2, '0') + '-' + String(next.getDate()).padStart(2, '0');
        if (!this.checkOut || this.checkOut <= this.checkIn) {
            this.checkOut = minOut;
        }
    }
}" x-init="selectRoom(pricePerNight === 0); $watch('checkIn', () => adjustCheckOut())">
    {{-- Back --}}
    <a href="{{ route('admin.bookings.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700 mb-4">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        Kembali ke Reservasi
    </a>

    <h1 class="text-xl font-bold text-gray-800 mb-1">Booking Manual</h1>
    <p class="text-sm text-gray-500 mb-6">Buat reservasi untuk tamu dari WhatsApp, telepon, walk-in, atau OTA.</p>

    <form method="POST" action="{{ route('admin.bookings.store') }}" class="space-y-6" x-data="{ loading: false }" @submit="loading = true" @pageshow.window="loading = false">
        @csrf

        {{-- Section 1: Waktu & Kamar --}}
        <div class="bg-white rounded-xl border border-gray-200 p-4 md:p-5 space-y-4">
            <h2 class="text-sm font-semibold text-gray-700 flex items-center gap-2">
                <span class="w-5 h-5 rounded-full bg-primary-100 text-primary-700 flex items-center justify-center text-xs font-bold">1</span>
                Waktu & Kamar
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="check_in" class="block text-sm font-medium text-gray-700">Check-in</label>
                    <input type="date" name="check_in" id="check_in" x-model="checkIn" required min="{{ date('Y-m-d') }}"
                           class="mt-1 block w-full rounded-lg border-gray-300 text-sm focus:border-primary-500 focus:ring-primary-500">
                    <x-form-error field="check_in" />
                </div>
                <div>
                    <label for="check_out" class="block text-sm font-medium text-gray-700">Check-out</label>
                    <input type="date" name="check_out" id="check_out" x-model="checkOut" :min="minCheckOut" required
                           class="mt-1 block w-full rounded-lg border-gray-300 text-sm focus:border-primary-500 focus:ring-primary-500">
                    <x-form-error field="check_out" />
                </div>
            </div>

            <p class="text-xs text-gray-500" x-show="nights > 0" x-cloak>
                <span x-text="nights"></span> malam
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="room_id" class="block text-sm font-medium text-gray-700">Kamar</label>
                    <select name="room_id" id="room_id" required x-model="selectedRoom" @change="selectRoom()"
                            class="mt-1 block w-full rounded-lg border-gray-300 text-sm focus:border-primary-500 focus:ring-primary-500">
                        <option value="">Pilih Kamar</option>
                        @foreach($rooms as $room)
                            <option value="{{ $room->id }}" @selected(old('room_id') == $room->id)>
                                {{ $room->name }} ({{ $room->roomType->name }})
                            </option>
                        @endforeach
                    </select>
                    <x-form-error field="room_id" />
                </div>
                <div>
                    <label for="guest_count" class="block text-sm font-medium text-gray-700">Jumlah Tamu</label>
                    <input type="number" name="guest_count" id="guest_count" value="{{ old('guest_count', 1) }}" min="1" required
                           :max="selectedRoomData?.capacity || 10"
                           class="mt-1 block w-full rounded-lg border-gray-300 text-sm focus:border-primary-500 focus:ring-primary-500">
                    <p class="text-xs text-gray-400 mt-1" x-show="selectedRoomData" x-cloak>
                        Kapasitas: <span x-text="selectedRoomData?.capacity"></span> orang
                    </p>
                    <x-form-error field="guest_count" />
                </div>
            </div>
        </div>

        {{-- Section 2: Data Tamu --}}
        <div class="bg-white rounded-xl border border-gray-200 p-4 md:p-5 space-y-4">
            <h2 class="text-sm font-semibold text-gray-700 flex items-center gap-2">
                <span class="w-5 h-5 rounded-full bg-primary-100 text-primary-700 flex items-center justify-center text-xs font-bold">2</span>
                Data Tamu
            </h2>

            {{-- Opsional: Hubungkan ke Akun Member --}}
            <input type="hidden" name="user_id" :value="selectedMemberId">
            <div class="rounded-xl border border-gray-200 bg-gray-50/70 p-3.5 space-y-2">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                    <label for="member_search" class="text-xs font-semibold text-gray-700">Akun Member <span class="font-normal text-gray-500">(opsional)</span></label>
                    <span class="text-xs text-gray-500">Hubungkan jika tamu terdaftar agar poin otomatis masuk</span>
                </div>

                <template x-if="selectedMember">
                    <div class="flex items-center justify-between gap-3 rounded-lg bg-primary-50 border border-primary-200 px-3 py-2.5">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-primary-900 truncate" x-text="selectedMember.name"></p>
                            <p class="text-xs text-primary-700 truncate">
                                <span x-text="selectedMember.email"></span>
                                <template x-if="selectedMember.whatsapp">
                                    <span> &bull; <span x-text="selectedMember.whatsapp"></span></span>
                                </template>
                            </p>
                        </div>
                        <button type="button" @click="clearMember()"
                                class="min-h-[36px] px-3 py-1.5 rounded-lg text-xs font-semibold text-red-600 hover:bg-red-50 transition shrink-0 cursor-pointer">
                            Lepas
                        </button>
                    </div>
                </template>

                <template x-if="!selectedMember">
                    <div class="relative">
                        <input type="search" id="member_search" x-model="memberSearch"
                               placeholder="Cari nama, email, atau WhatsApp..."
                               class="block w-full min-h-[42px] rounded-lg border-gray-300 text-sm focus:border-primary-500 focus:ring-primary-500 placeholder:text-gray-400">
                        <div x-show="memberSearch.trim().length > 0" x-cloak
                             class="mt-1.5 rounded-xl border border-gray-200 bg-white shadow-sm divide-y divide-gray-100 overflow-hidden">
                            <template x-for="m in filteredMembers" :key="m.id">
                                <button type="button" @click="pickMember(m)"
                                        class="w-full min-h-[44px] px-3.5 py-2.5 text-left hover:bg-primary-50/70 transition flex items-center justify-between gap-3 cursor-pointer">
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-gray-900 truncate" x-text="m.name"></p>
                                        <p class="text-xs text-gray-500 truncate" x-text="m.email + (m.whatsapp ? ' · ' + m.whatsapp : '')"></p>
                                    </div>
                                    <span class="text-xs font-semibold text-primary-700 shrink-0">Pilih</span>
                                </button>
                            </template>
                            <div x-show="filteredMembers.length === 0" class="px-3.5 py-2.5 text-xs text-gray-500">
                                Member tidak ditemukan.
                            </div>
                        </div>
                    </div>
                </template>
                <x-form-error field="user_id" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="guest_name" class="block text-sm font-medium text-gray-700">Nama Tamu</label>
                    <input type="text" name="guest_name" id="guest_name" x-model="guestName" placeholder="Nama lengkap tamu" required
                           class="mt-1 block w-full rounded-lg border-gray-300 text-sm focus:border-primary-500 focus:ring-primary-500 placeholder:text-gray-400">
                    <x-form-error field="guest_name" />
                </div>
                <div>
                    <label for="guest_whatsapp" class="block text-sm font-medium text-gray-700">WhatsApp</label>
                    <input type="tel" name="guest_whatsapp" id="guest_whatsapp" x-model="guestWhatsapp" placeholder="08xxxxxxxxxx" required
                           inputmode="tel"
                           class="mt-1 block w-full rounded-lg border-gray-300 text-sm focus:border-primary-500 focus:ring-primary-500 placeholder:text-gray-400">
                    <x-form-error field="guest_whatsapp" />
                </div>
                <div>
                    <label for="guest_email" class="block text-sm font-medium text-gray-700">Email <span class="text-gray-400 font-normal">(opsional)</span></label>
                    <input type="email" name="guest_email" id="guest_email" x-model="guestEmail" placeholder="nama@email.com"
                           class="mt-1 block w-full rounded-lg border-gray-300 text-sm focus:border-primary-500 focus:ring-primary-500 placeholder:text-gray-400">
                    <x-form-error field="guest_email" />
                </div>
            </div>
        </div>

        {{-- Section 3: Sumber & Pembayaran --}}
        <div class="bg-white rounded-xl border border-gray-200 p-4 md:p-5 space-y-4">
            <h2 class="text-sm font-semibold text-gray-700 flex items-center gap-2">
                <span class="w-5 h-5 rounded-full bg-primary-100 text-primary-700 flex items-center justify-center text-xs font-bold">3</span>
                Sumber & Pembayaran
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="source" class="block text-sm font-medium text-gray-700">Sumber Booking</label>
                    <select name="source" id="source" required
                            class="mt-1 block w-full rounded-lg border-gray-300 text-sm focus:border-primary-500 focus:ring-primary-500">
                        @foreach($sources as $source)
                            <option value="{{ $source->value }}" @selected(old('source', 'whatsapp') === $source->value)>{{ $source->label() }}</option>
                        @endforeach
                    </select>
                    <x-form-error field="source" />
                </div>
                <div>
                    <label for="payment_status" class="block text-sm font-medium text-gray-700">Status Pembayaran</label>
                    <select name="payment_status" id="payment_status" required
                            class="mt-1 block w-full rounded-lg border-gray-300 text-sm focus:border-primary-500 focus:ring-primary-500">
                        <option value="unpaid" @selected(old('payment_status', 'unpaid') === 'unpaid')>Belum Bayar</option>
                        <option value="paid" @selected(old('payment_status') === 'paid')>Sudah Bayar</option>
                    </select>
                    <p class="text-xs text-gray-400 mt-1">Jika sudah bayar, reservasi akan langsung dikonfirmasi.</p>
                    <x-form-error field="payment_status" />
                </div>
                <div>
                    <label for="price_per_night" class="block text-sm font-medium text-gray-700">Harga per Malam (IDR)</label>
                    <input type="number" name="price_per_night" id="price_per_night" x-model="pricePerNight" min="0" placeholder="Misal: 150000" required
                           class="mt-1 block w-full rounded-lg border-gray-300 text-sm focus:border-primary-500 focus:ring-primary-500 placeholder:text-gray-400">
                    <p class="text-xs text-gray-400 mt-1" x-show="selectedRoomData" x-cloak>
                        Harga dasar: Rp<span x-text="(selectedRoomData?.base_price || 0).toLocaleString('id-ID')"></span>
                    </p>
                    <x-form-error field="price_per_night" />
                </div>
            </div>

            <div>
                <label for="internal_notes" class="block text-sm font-medium text-gray-700">Catatan Internal <span class="text-gray-400 font-normal">(opsional)</span></label>
                <textarea name="internal_notes" id="internal_notes" rows="2" placeholder="Catatan khusus untuk staf resepsionis (tidak terlihat oleh tamu)"
                          class="mt-1 block w-full rounded-lg border-gray-300 text-sm focus:border-primary-500 focus:ring-primary-500 placeholder:text-gray-400">{{ old('internal_notes') }}</textarea>
                <x-form-error field="internal_notes" />
            </div>
        </div>

        {{-- Estimated Total --}}
        <div class="bg-gray-50 rounded-xl border border-gray-200 p-4" x-show="nights > 0 && pricePerNight > 0" x-cloak>
            <div class="flex items-center justify-between">
                <span class="text-sm text-gray-600">Estimasi Total</span>
                <span class="text-lg font-bold text-gray-800">
                    Rp<span x-text="estimatedTotal.toLocaleString('id-ID')"></span>
                </span>
            </div>
            <p class="text-xs text-gray-400 mt-1"><span x-text="nights"></span> malam × Rp<span x-text="parseInt(pricePerNight).toLocaleString('id-ID')"></span></p>
        </div>

        {{-- Submit --}}
        <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
            <a href="{{ route('admin.bookings.index') }}" class="px-4 py-2.5 border border-gray-300 rounded-lg text-sm text-gray-700 hover:bg-gray-50 transition text-center">Batal</a>
            <button type="submit" :disabled="loading"
                    class="inline-flex items-center justify-center px-5 py-2.5 bg-primary-600 text-white rounded-lg text-sm font-semibold hover:bg-primary-700 transition disabled:opacity-60 disabled:cursor-not-allowed">
                <svg x-show="loading" x-cloak class="animate-spin -ml-1 mr-2 h-4 w-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"/></svg>
                <span x-show="!loading">Buat Reservasi</span>
                <span x-show="loading" x-cloak>Membuat Reservasi...</span>
            </button>
        </div>
    </form>
</div>
@endsection
