@extends('layouts.member')

@section('title', 'Ajukan Perubahan Booking')

@section('content')
@php
    $originalCheckIn = $booking->check_in->format('Y-m-d');
    $originalCheckOut = $booking->check_out->format('Y-m-d');
    $originalRoomTypeId = (string) ($booking->room?->room_type_id ?? $roomTypes->first()?->id ?? '');
    $originalRoomTypeName = $booking->room?->roomType?->name ?? $booking->room_type_name_snapshot;
    $originalGuestCount = (int) $booking->guest_count;

    $initialRoomTypeId = (string) old('room_type_id', $originalRoomTypeId);
    $initialMaxGuests = (int) ($roomTypesMeta[$initialRoomTypeId]['max_guests'] ?? config('booking.max_guests_per_room', 4));
    $initialGuestCount = max(1, min($initialMaxGuests, (int) old('guest_count', $originalGuestCount)));

    $changeMinDays = (int) ($changeEligibility['change_min_days'] ?? config('booking.change_min_days_before_checkin', 2));
    $earliestNewCheckInCarbon = $changeEligibility['earliest_new_check_in'] ?? today()->addDays($changeMinDays);
    $earliestNewCheckIn = $earliestNewCheckInCarbon->format('Y-m-d');
    $earliestNewCheckOut = $earliestNewCheckInCarbon->copy()->addDay()->format('Y-m-d');
@endphp

<div class="max-w-3xl space-y-5">
    <x-page-header
        variant="member"
        title="Ajukan Perubahan Booking"
        subtitle="Ubah tanggal, tipe kamar, atau jumlah tamu. Sistem akan menghitung selisih biaya secara otomatis."
        :breadcrumbs="[
            ['label' => 'Booking Saya', 'url' => route('member.bookings.index')],
            ['label' => $booking->booking_code, 'url' => route('member.bookings.show', $booking)],
            ['label' => 'Ubah Booking'],
        ]"
    />

    {{-- Current Booking Summary --}}
    <x-member-section title="Booking Saat Ini" :subtitle="'Kode ' . $booking->booking_code">
        <dl class="grid grid-cols-2 sm:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-gray-100 text-sm">
            <div class="px-4 py-3 sm:px-5">
                <dt class="text-xs text-gray-500">Tanggal</dt>
                <dd class="font-semibold text-gray-900 mt-0.5">
                    {{ $booking->check_in->translatedFormat('d M') }} – {{ $booking->check_out->translatedFormat('d M Y') }}
                </dd>
                <dd class="text-xs text-gray-500 mt-0.5">{{ $booking->nights }} malam</dd>
            </div>
            <div class="px-4 py-3 sm:px-5">
                <dt class="text-xs text-gray-500">Tipe Kamar</dt>
                <dd class="font-semibold text-gray-900 mt-0.5">{{ $originalRoomTypeName }}</dd>
            </div>
            <div class="px-4 py-3 sm:px-5">
                <dt class="text-xs text-gray-500">Jumlah Tamu</dt>
                <dd class="font-semibold text-gray-900 mt-0.5">{{ $booking->guest_count }} orang</dd>
            </div>
            <div class="px-4 py-3 sm:px-5">
                <dt class="text-xs text-gray-500">Total Saat Ini</dt>
                <dd class="font-semibold text-gray-900 mt-0.5 tabular-nums">{{ $booking->formatted_total }}</dd>
            </div>
        </dl>
    </x-member-section>

    {{-- Change Form --}}
    <x-member-section title="Rencana Perubahan" subtitle="Cukup ubah bagian yang ingin Anda sesuaikan.">
        <form id="change-form"
              x-data="changePreview()"
              x-init="$nextTick(() => { if (hasChanges) fetchPreview(); })"
              @submit="submitting = true"
              @pageshow.window="submitting = false; showConfirmModal = false"
              action="{{ route('member.booking-changes.store', $booking) }}"
              method="POST"
              class="p-4 sm:p-5 space-y-5">
            @csrf

            {{-- Auto-detected change type (backend also resolves & verifies) --}}
            <input type="hidden" name="type" :value="detectedType || 'reschedule'">

            {{-- Dates --}}
            <div class="space-y-2">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="change-check-in" class="block text-sm font-medium text-gray-800 mb-1.5">Check-in Baru</label>
                        <input id="change-check-in"
                               type="date"
                               name="check_in"
                               x-model="checkInDate"
                               @change="handleCheckInChange()"
                               min="{{ $earliestNewCheckIn }}"
                               class="block w-full max-w-full min-w-0 min-h-[44px] rounded-lg border-gray-300 text-base sm:text-sm px-3.5 py-2.5 focus:border-primary-500 focus:ring-primary-500"
                               required>
                        <x-form-error field="check_in" />
                        @if($changeMinDays > 0)
                            <p class="mt-1 text-xs text-gray-500">
                                Minimal H+{{ $changeMinDays }} dari hari ini (mulai {{ $earliestNewCheckInCarbon->translatedFormat('d M Y') }}).
                            </p>
                        @endif
                    </div>
                    <div>
                        <label for="change-check-out" class="block text-sm font-medium text-gray-800 mb-1.5">Check-out Baru</label>
                        <input id="change-check-out"
                               type="date"
                               name="check_out"
                               x-model="checkOutDate"
                               @change="handleCheckOutChange()"
                               :min="getMinCheckOut()"
                               class="block w-full max-w-full min-w-0 min-h-[44px] rounded-lg border-gray-300 text-base sm:text-sm px-3.5 py-2.5 focus:border-primary-500 focus:ring-primary-500"
                               required>
                        <x-form-error field="check_out" />
                    </div>
                </div>
                <p class="text-xs text-gray-500" x-show="currentNights > 0">
                    Durasi menginap: <strong class="font-medium text-gray-700" x-text="currentNights + ' malam'"></strong>
                    <span x-show="currentNights !== originalNights" x-cloak class="text-gray-400">
                        (sebelumnya {{ $booking->nights }} malam)
                    </span>
                </p>
            </div>

            {{-- Room Type & Guest Stepper --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start">
                <div>
                    <label for="change-room-type" class="block text-sm font-medium text-gray-800 mb-1.5">Tipe Kamar Baru</label>
                    <select id="change-room-type"
                            name="room_type_id"
                            x-model="roomTypeId"
                            @change="handleRoomTypeChange()"
                            class="block w-full min-h-[44px] rounded-lg border-gray-300 text-base sm:text-sm pl-3.5 pr-10 py-2.5 truncate focus:border-primary-500 focus:ring-primary-500"
                            required>
                        @foreach($roomTypes as $roomType)
                            <option value="{{ $roomType->id }}">
                                {{ $roomType->name }} — Rp{{ number_format($roomType->base_price, 0, ',', '.') }}/malam
                            </option>
                        @endforeach
                    </select>
                    <x-form-error field="room_type_id" />
                </div>

                <div>
                    <label for="change-guest-count" class="block text-sm font-medium text-gray-800 mb-1.5">Jumlah Tamu</label>
                    <div class="flex items-center min-h-[44px] border border-gray-300 rounded-lg overflow-hidden bg-white focus-within:border-primary-500 focus-within:ring-1 focus-within:ring-primary-500">
                        <button type="button"
                                @click="decrementGuests()"
                                :disabled="guestCount <= 1"
                                :class="guestCount <= 1 && 'opacity-40 cursor-not-allowed'"
                                aria-label="Kurangi jumlah tamu"
                                class="min-w-[44px] min-h-[44px] inline-flex items-center justify-center text-gray-700 hover:bg-gray-100 active:bg-gray-200 transition text-lg font-semibold select-none">
                            &minus;
                        </button>
                        <input id="change-guest-count"
                               type="number"
                               name="guest_count"
                               x-model.number="guestCount"
                               min="1"
                               :max="maxGuests"
                               readonly
                               class="flex-1 min-w-0 text-center border-0 focus:ring-0 text-base sm:text-sm font-semibold text-gray-900 py-2.5 bg-transparent tabular-nums [-moz-appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                        <button type="button"
                                @click="incrementGuests()"
                                :disabled="guestCount >= maxGuests"
                                :class="guestCount >= maxGuests && 'opacity-40 cursor-not-allowed'"
                                aria-label="Tambah jumlah tamu"
                                class="min-w-[44px] min-h-[44px] inline-flex items-center justify-center text-gray-700 hover:bg-gray-100 active:bg-gray-200 transition text-lg font-semibold select-none">
                            +
                        </button>
                    </div>
                    <p class="mt-1.5 text-xs text-gray-500" x-show="!exceedsCapacity">
                        Kapasitas standar <span x-text="selectedRoomCapacity"></span> tamu &middot; Maks. <span x-text="maxGuests"></span> tamu per kamar.
                    </p>
                    <p class="mt-1.5 text-xs text-amber-800 leading-relaxed" x-show="exceedsCapacity" x-cloak>
                        Melebihi kapasitas standar (<span x-text="selectedRoomCapacity"></span> tamu). Mungkin memerlukan kasur ekstra sesuai ketersediaan.
                    </p>
                    <x-form-error field="guest_count" />
                </div>
            </div>

            {{-- Optional Notes --}}
            <div>
                <label for="change-notes" class="block text-sm font-medium text-gray-800 mb-1.5">
                    Catatan untuk resepsionis <span class="font-normal text-gray-400">(opsional)</span>
                </label>
                <textarea id="change-notes"
                          name="notes"
                          x-model="notes"
                          rows="2"
                          maxlength="300"
                          placeholder="Contoh: jadwal perjalanan mundur atau ada tambahan anggota keluarga."
                          class="block w-full rounded-lg border-gray-300 text-base sm:text-sm px-3.5 py-2.5 placeholder:text-gray-400 focus:border-primary-500 focus:ring-primary-500">{{ old('notes') }}</textarea>
                <x-form-error field="notes" />
            </div>

            {{-- Live Preview & Comparison --}}
            <div class="border border-gray-200 rounded-xl overflow-hidden bg-white relative">
                <div x-show="loading" x-cloak class="absolute inset-0 bg-white/80 z-10 flex items-center justify-center gap-2 text-xs font-medium text-gray-600">
                    <svg class="animate-spin h-4 w-4 text-primary-600" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span>Memeriksa ketersediaan &amp; harga...</span>
                </div>

                <div class="bg-gray-50/80 px-4 py-3 border-b border-gray-100 flex items-center justify-between gap-2">
                    <h3 class="text-sm font-semibold text-gray-900">Ringkasan &amp; Perkiraan Biaya</h3>
                    <span x-show="hasChanges && preview && preview.is_available && !loading" x-cloak
                          class="text-xs font-semibold text-primary-700">
                        Kamar tersedia
                    </span>
                </div>

                <div class="p-4">
                    {{-- State 1: No changes yet --}}
                    <div x-show="!hasChanges && !error" class="text-sm text-gray-500 py-2">
                        Belum ada perubahan yang dipilih. Ubah tanggal, tipe kamar, atau jumlah tamu di atas untuk melihat perkiraan biaya.
                    </div>

                    {{-- State 2: Error / Unavailable --}}
                    <div x-show="error" x-cloak class="space-y-3">
                        <div class="bg-red-50 border border-red-200 text-red-700 px-3.5 py-2.5 rounded-lg text-sm" x-text="error"></div>
                        <button type="button"
                                @click="resetToOriginal()"
                                class="text-xs font-semibold text-gray-700 hover:text-gray-900 underline underline-offset-2">
                            Kembalikan ke jadwal semula
                        </button>
                    </div>

                    {{-- State 3: Available & has actual changes --}}
                    <div x-show="hasChanges && preview && preview.is_available && !error" x-cloak class="space-y-4 text-sm">
                        {{-- What Changed Strip --}}
                        <div class="bg-sand-50/90 border border-sand-200/80 rounded-lg p-3 space-y-1.5 text-xs">
                            <p class="font-semibold text-gray-800">Perubahan yang diajukan</p>
                            <template x-for="item in changeSummaryItems" :key="item.label">
                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-0.5 text-gray-600">
                                    <span x-text="item.label"></span>
                                    <span class="font-medium text-gray-900">
                                        <span class="text-gray-400 line-through mr-1" x-text="item.from"></span>
                                        <span aria-hidden="true">&rarr;</span>
                                        <span class="ml-1 text-primary-800" x-text="item.to"></span>
                                    </span>
                                </div>
                            </template>
                        </div>

                        {{-- Price Breakdown --}}
                        <div class="space-y-2 text-gray-600">
                            <div class="flex justify-between gap-3">
                                <span>Harga kamar (<span x-text="preview?.nights"></span> malam)</span>
                                <span class="font-medium text-gray-900 tabular-nums shrink-0" x-text="formatRupiah(preview?.room_subtotal)"></span>
                            </div>

                            <div class="flex justify-between gap-3" x-show="preview?.addon_total > 0">
                                <span>Layanan tambahan (terbawa)</span>
                                <span class="font-medium text-gray-900 tabular-nums shrink-0" x-text="formatRupiah(preview?.addon_total)"></span>
                            </div>
                            <template x-for="addon in (preview && preview.addon_details ? preview.addon_details : [])" :key="addon.addon_id || addon.name">
                                <div class="flex justify-between gap-3 text-xs text-gray-500 pl-3">
                                    <span x-text="addon.name + ' (×' + addon.quantity + ')'"></span>
                                    <span class="tabular-nums shrink-0" x-text="formatRupiah(addon.subtotal)"></span>
                                </div>
                            </template>

                            <div class="flex justify-between gap-3 text-primary-700" x-show="preview?.promotion_discount > 0">
                                <span>Diskon promo (terbawa)</span>
                                <span class="font-medium tabular-nums shrink-0" x-text="'−' + formatRupiah(preview?.promotion_discount)"></span>
                            </div>
                            <div class="flex justify-between gap-3 text-primary-700" x-show="preview?.points_discount > 0">
                                <span>Diskon poin (terbawa)</span>
                                <span class="font-medium tabular-nums shrink-0" x-text="'−' + formatRupiah(preview?.points_discount)"></span>
                            </div>

                            <div class="pt-2.5 border-t border-gray-100 space-y-1.5">
                                <div class="flex justify-between gap-3 font-medium text-gray-900">
                                    <span>Total tagihan baru</span>
                                    <span class="tabular-nums shrink-0" x-text="formatRupiah(preview?.new_total)"></span>
                                </div>
                                <div class="flex justify-between gap-3 text-gray-500">
                                    <span>Total tagihan lama</span>
                                    <span class="tabular-nums shrink-0" x-text="'−' + formatRupiah(preview?.old_total)"></span>
                                </div>
                            </div>

                            <div class="pt-3 mt-1 border-t border-gray-200 flex items-baseline justify-between gap-3">
                                <span class="font-semibold text-gray-900">Selisih Biaya</span>
                                <div class="text-right">
                                    <span x-show="preview?.price_difference > 0" class="text-base font-semibold text-amber-700 tabular-nums" x-text="'+ ' + formatRupiah(preview?.price_difference)"></span>
                                    <span x-show="preview?.price_difference < 0" class="text-base font-semibold text-primary-700 tabular-nums" x-text="'Kelebihan ' + formatRupiah(Math.abs(preview?.price_difference))"></span>
                                    <span x-show="preview?.price_difference === 0" class="text-base font-semibold text-gray-700">Rp0 (Tidak ada selisih)</span>
                                    <p x-show="preview?.price_difference > 0" class="text-xs text-gray-500 mt-0.5">Tagihan tambahan setelah disetujui admin</p>
                                    <p x-show="preview?.price_difference < 0" class="text-xs text-gray-500 mt-0.5">Kelebihan bayar akan diproses oleh admin</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Important Note --}}
            <div class="bg-sand-50 border border-sand-200/80 rounded-lg p-3.5 text-xs sm:text-sm text-gray-700 space-y-1.5">
                <p class="font-semibold text-gray-900">Ketentuan perubahan</p>
                <ul class="list-disc pl-4 space-y-1 text-gray-600">
                    <li>Pengajuan ditinjau terlebih dahulu oleh admin sebelum jadwal berubah.</li>
                    <li>Anda masih dapat membatalkan pengajuan selama statusnya masih diproses.</li>
                    <li>Layanan tambahan dan potongan promo/poin yang sudah dipakai otomatis terbawa.</li>
                    <li>Jika ada kekurangan bayar, pembayaran selisih dibuka setelah pengajuan disetujui.</li>
                </ul>
            </div>

            {{-- Form Buttons --}}
            <div class="pt-1 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-2.5">
                <div>
                    <button type="button"
                            x-show="hasChanges"
                            x-cloak
                            @click="resetToOriginal()"
                            class="w-full sm:w-auto min-h-[44px] px-3 py-2 text-xs font-semibold text-gray-500 hover:text-gray-800 transition-colors">
                        Reset ke jadwal semula
                    </button>
                </div>

                <div class="flex flex-col-reverse sm:flex-row gap-2.5">
                    <a href="{{ route('member.bookings.show', $booking) }}"
                       class="min-h-[44px] inline-flex items-center justify-center px-4 py-2.5 border border-gray-300 text-gray-700 text-sm font-semibold rounded-lg hover:bg-gray-50 transition">
                        Kembali
                    </a>
                    <button type="button"
                            @click.stop="showConfirmModal = true"
                            :disabled="!canSubmit"
                            class="min-h-[44px] inline-flex items-center justify-center px-5 py-2.5 bg-primary-600 text-white text-sm font-semibold rounded-lg hover:bg-primary-700 active:scale-[0.98] transition disabled:opacity-50 disabled:cursor-not-allowed">
                        Kirim Pengajuan
                    </button>
                </div>
            </div>

            {{-- Confirmation Modal --}}
            <div x-show="showConfirmModal"
                 @click.self="if (!submitting) showConfirmModal = false"
                 @keydown.escape.window="if (showConfirmModal && !submitting) showConfirmModal = false"
                 class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
                 role="dialog"
                 aria-modal="true"
                 aria-labelledby="confirm-change-title"
                 x-cloak>
                <div class="bg-white rounded-xl border border-gray-200 shadow-xl max-w-md w-full overflow-hidden" @click.stop
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="transition ease-in duration-150"
                     x-transition:leave-start="opacity-100 scale-100"
                     x-transition:leave-end="opacity-0 scale-95">

                    <div class="px-5 py-4 border-b border-gray-100">
                        <h3 id="confirm-change-title" class="text-base font-semibold text-gray-900">Konfirmasi Pengajuan</h3>
                        <p class="text-xs text-gray-500 mt-0.5">Periksa kembali rincian perubahan booking Anda sebelum dikirim.</p>
                    </div>

                    <div class="p-5 space-y-3 text-sm" x-show="preview">
                        <dl class="space-y-2">
                            <div class="flex justify-between gap-3">
                                <dt class="text-gray-500">Check-in Baru</dt>
                                <dd class="font-medium text-gray-900" x-text="formatDate(checkInDate)"></dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-gray-500">Check-out Baru</dt>
                                <dd class="font-medium text-gray-900" x-text="formatDate(checkOutDate)"></dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-gray-500">Tipe Kamar</dt>
                                <dd class="font-medium text-gray-900 text-right" x-text="selectedRoomName"></dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-gray-500">Jumlah Tamu</dt>
                                <dd class="font-medium text-gray-900" x-text="guestCount + ' orang'"></dd>
                            </div>
                            <div class="flex justify-between gap-3" x-show="notes.trim() !== ''">
                                <dt class="text-gray-500 shrink-0">Catatan</dt>
                                <dd class="font-medium text-gray-800 text-right break-words" x-text="notes.trim()"></dd>
                            </div>
                        </dl>

                        <div class="pt-3 border-t border-gray-100">
                            <div class="flex justify-between items-baseline gap-3">
                                <span class="text-gray-600 font-medium">Selisih Biaya</span>
                                <div class="text-right">
                                    <span x-show="preview?.price_difference > 0" class="font-semibold text-amber-700 tabular-nums" x-text="'+ ' + formatRupiah(preview?.price_difference)"></span>
                                    <span x-show="preview?.price_difference < 0" class="font-semibold text-primary-700 tabular-nums" x-text="'Kelebihan ' + formatRupiah(Math.abs(preview?.price_difference))"></span>
                                    <span x-show="preview?.price_difference === 0" class="font-semibold text-gray-700">Rp0</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="px-5 py-3.5 bg-gray-50 border-t border-gray-100 flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
                        <button type="button" @click="showConfirmModal = false" :disabled="submitting"
                                class="min-h-[44px] px-4 py-2 border border-gray-300 bg-white text-gray-700 rounded-lg hover:bg-gray-50 text-sm font-medium disabled:opacity-50">
                            Periksa Lagi
                        </button>
                        <button type="submit" :disabled="submitting"
                                class="min-h-[44px] inline-flex items-center justify-center px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 text-sm font-semibold disabled:opacity-60 disabled:cursor-not-allowed">
                            <svg x-show="submitting" x-cloak class="animate-spin -ml-0.5 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span x-show="!submitting">Ya, Kirim Pengajuan</span>
                            <span x-show="submitting" x-cloak>Mengirim...</span>
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </x-member-section>
</div>
@endsection

@push('scripts')
<script>
function changePreview() {
    const roomTypes = @js($roomTypesMeta);
    const original = {
        checkIn: @js($originalCheckIn),
        checkOut: @js($originalCheckOut),
        roomTypeId: @js($originalRoomTypeId),
        roomTypeName: @js($originalRoomTypeName),
        guestCount: {{ $originalGuestCount }},
        nights: {{ (int) $booking->nights }},
    };

    const addDays = (dateStr, days) => {
        const dt = new Date(dateStr + 'T00:00:00');
        dt.setDate(dt.getDate() + days);
        const y = dt.getFullYear();
        const m = String(dt.getMonth() + 1).padStart(2, '0');
        const d = String(dt.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    };

    const diffNights = (startStr, endStr) => {
        if (!startStr || !endStr) return 0;
        const start = new Date(startStr + 'T00:00:00');
        const end = new Date(endStr + 'T00:00:00');
        return Math.round((end - start) / 86400000);
    };

    return {
        showConfirmModal: false,
        submitting: false,
        originalNights: original.nights,
        checkInDate: @js((string) old('check_in', $originalCheckIn)),
        checkOutDate: @js((string) old('check_out', $originalCheckOut)),
        roomTypeId: @js($initialRoomTypeId),
        guestCount: {{ $initialGuestCount }},
        notes: @js((string) old('notes', '')),
        preferredDuration: Math.max(1, diffNights(@js((string) old('check_in', $originalCheckIn)), @js((string) old('check_out', $originalCheckOut))) || original.nights),
        loading: false,
        preview: null,
        error: null,
        abortController: null,

        get selectedRoom() {
            return roomTypes[String(this.roomTypeId)] || Object.values(roomTypes)[0] || { name: original.roomTypeName, capacity: 2, max_guests: 4 };
        },
        get selectedRoomName() {
            return this.selectedRoom.name || original.roomTypeName;
        },
        get selectedRoomCapacity() {
            return Number(this.selectedRoom.capacity || 2);
        },
        get maxGuests() {
            return Number(this.selectedRoom.max_guests || 4);
        },
        get exceedsCapacity() {
            return this.guestCount > this.selectedRoomCapacity;
        },
        get currentNights() {
            return Math.max(0, diffNights(this.checkInDate, this.checkOutDate));
        },
        get datesChanged() {
            return this.checkInDate !== original.checkIn || this.checkOutDate !== original.checkOut;
        },
        get roomChanged() {
            return String(this.roomTypeId) !== String(original.roomTypeId);
        },
        get guestChanged() {
            return Number(this.guestCount) !== Number(original.guestCount);
        },
        get hasChanges() {
            return this.datesChanged || this.roomChanged || this.guestChanged;
        },
        get detectedType() {
            if (this.roomChanged) return 'room_change';
            if (this.datesChanged) return 'reschedule';
            if (this.guestChanged) return 'guest_update';
            return null;
        },
        get canSubmit() {
            return !this.loading && !this.error && this.hasChanges && this.preview && this.preview.is_available;
        },
        get changeSummaryItems() {
            const items = [];
            if (this.datesChanged) {
                items.push({
                    label: 'Tanggal menginap',
                    from: `${this.formatShortDate(original.checkIn)} – ${this.formatDate(original.checkOut)}`,
                    to: `${this.formatShortDate(this.checkInDate)} – ${this.formatDate(this.checkOutDate)}`,
                });
            }
            if (this.roomChanged) {
                items.push({
                    label: 'Tipe kamar',
                    from: original.roomTypeName,
                    to: this.selectedRoomName,
                });
            }
            if (this.guestChanged) {
                items.push({
                    label: 'Jumlah tamu',
                    from: `${original.guestCount} orang`,
                    to: `${this.guestCount} orang`,
                });
            }
            return items;
        },

        getMinCheckOut() {
            if (!this.checkInDate) return '{{ $earliestNewCheckOut }}';
            return addDays(this.checkInDate, 1);
        },
        handleCheckInChange() {
            if (!this.checkInDate) return;
            // Pertahankan durasi malam sebelumnya agar pengalaman menggeser tanggal terasa natural
            const duration = Math.max(1, Math.min(90, this.preferredDuration || original.nights));
            this.checkOutDate = addDays(this.checkInDate, duration);
            this.syncPreview();
        },
        handleCheckOutChange() {
            if (this.checkInDate && this.checkOutDate) {
                const n = diffNights(this.checkInDate, this.checkOutDate);
                if (n >= 1) {
                    this.preferredDuration = n;
                }
            }
            this.syncPreview();
        },
        handleRoomTypeChange() {
            if (this.guestCount > this.maxGuests) {
                this.guestCount = this.maxGuests;
            }
            this.syncPreview();
        },
        decrementGuests() {
            if (this.guestCount > 1) {
                this.guestCount--;
                this.syncPreview();
            }
        },
        incrementGuests() {
            if (this.guestCount < this.maxGuests) {
                this.guestCount++;
                this.syncPreview();
            }
        },
        resetToOriginal() {
            this.checkInDate = original.checkIn;
            this.checkOutDate = original.checkOut;
            this.roomTypeId = original.roomTypeId;
            this.guestCount = Math.max(1, Math.min(this.maxGuests, original.guestCount));
            this.preferredDuration = original.nights;
            this.preview = null;
            this.error = null;
            this.loading = false;
            if (this.abortController) {
                this.abortController.abort();
                this.abortController = null;
            }
        },
        syncPreview() {
            if (!this.hasChanges) {
                this.preview = null;
                this.error = null;
                this.loading = false;
                if (this.abortController) {
                    this.abortController.abort();
                    this.abortController = null;
                }
                return;
            }
            this.fetchPreview();
        },
        fetchPreview() {
            if (!this.checkInDate || !this.checkOutDate || !this.roomTypeId || !this.guestCount) {
                this.error = 'Mohon lengkapi semua kolom perubahan terlebih dahulu.';
                this.preview = null;
                return;
            }

            if (this.currentNights < 1) {
                this.error = 'Tanggal check-out harus setelah tanggal check-in.';
                this.preview = null;
                return;
            }

            if (this.abortController) {
                this.abortController.abort();
            }
            this.abortController = new AbortController();

            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const formData = new FormData();
            formData.append('_token', csrf);
            formData.append('check_in', this.checkInDate);
            formData.append('check_out', this.checkOutDate);
            formData.append('room_type_id', this.roomTypeId);
            formData.append('guest_count', this.guestCount);

            this.loading = true;
            this.error = null;

            fetch("{{ route('member.booking-changes.calculate', $booking) }}", {
                method: 'POST',
                body: formData,
                signal: this.abortController.signal,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            })
            .then(async (response) => {
                const body = await response.json().catch(() => ({}));
                return { status: response.status, body };
            })
            .then((res) => {
                this.loading = false;
                if (res.status === 200) {
                    this.preview = res.body;
                    if (!this.preview.is_available) {
                        this.error = this.preview.message || 'Kamar tidak tersedia untuk pilihan tersebut.';
                    }
                } else {
                    const firstFieldError = res.body?.errors ? Object.values(res.body.errors).flat()[0] : null;
                    this.error = firstFieldError || res.body?.message || 'Pilihan perubahan tidak valid. Silakan periksa kembali.';
                    this.preview = null;
                }
            })
            .catch((err) => {
                if (err.name === 'AbortError') return;
                this.loading = false;
                this.preview = null;
                this.error = 'Gagal memeriksa ketersediaan. Periksa koneksi internet Anda lalu coba lagi.';
            });
        },
        formatRupiah(number) {
            if (number === null || number === undefined || isNaN(number)) return 'Rp0';
            return 'Rp' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(number);
        },
        formatDate(dateStr) {
            if (!dateStr) return '-';
            const date = new Date(dateStr + 'T00:00:00');
            return new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }).format(date);
        },
        formatShortDate(dateStr) {
            if (!dateStr) return '-';
            const date = new Date(dateStr + 'T00:00:00');
            return new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short' }).format(date);
        },
    };
}
</script>
@endpush
