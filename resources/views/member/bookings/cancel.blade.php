@extends('layouts.member')

@section('title', 'Batalkan Booking - Penginapan Kelapa Sawit')

@section('content')
<div class="max-w-2xl space-y-5">
    <x-page-header
        variant="member"
        title="Ajukan Pembatalan"
        :subtitle="'Kode Booking: ' . $booking->booking_code"
        :breadcrumbs="[
            ['label' => 'Booking Saya', 'url' => route('member.bookings.index')],
            ['label' => $booking->booking_code, 'url' => route('member.bookings.show', $booking)],
            ['label' => 'Batalkan'],
        ]"
    />

    {{-- Refund Preview --}}
    <x-member-section title="Rincian Pengembalian Dana (Refund)">
        <div class="p-4 sm:p-5 space-y-3 text-sm">
            <div class="flex justify-between gap-3">
                <span class="text-gray-600">Total pembayaran asli</span>
                <span class="font-medium text-gray-900 tabular-nums">Rp{{ number_format($booking->total_amount, 0, ',', '.') }}</span>
            </div>

            @if($preview['points_to_return'])
                <div class="flex justify-between gap-3">
                    <span class="text-gray-600">Poin yang digunakan</span>
                    <span class="text-primary-700 font-medium">Akan dikembalikan</span>
                </div>
            @endif

            @if($preview['penalty_applied'])
                <div class="flex justify-between gap-3 text-red-600 font-medium">
                    <span>Penalti pembatalan H-1 / H-2 (50%)</span>
                    <span class="tabular-nums shrink-0">&minus;Rp{{ number_format($booking->total_amount - (int) $preview['refundable_amount'], 0, ',', '.') }}</span>
                </div>
            @endif

            <div class="pt-3 border-t border-gray-100 flex items-baseline justify-between gap-3">
                <span class="font-semibold text-gray-900">Dana yang dikembalikan</span>
                <span class="font-display text-lg font-semibold text-primary-700 tabular-nums">Rp{{ number_format($preview['refundable_amount'], 0, ',', '.') }}</span>
            </div>

            @if($preview['penalty_applied'])
                <div class="bg-red-50 border border-red-200 text-red-800 text-xs sm:text-sm p-3.5 rounded-lg leading-relaxed">
                    Karena pembatalan diajukan dekat dengan tanggal check-in (H-1 atau H-2), pengembalian dana dipotong 50%. Poin loyalitas Anda tetap dikembalikan penuh.
                </div>
            @else
                <div class="bg-sand-50 border border-sand-200/80 text-gray-700 text-xs sm:text-sm p-3.5 rounded-lg leading-relaxed">
                    Pengajuan pembatalan akan ditinjau oleh admin. Setelah disetujui, dana dikembalikan penuh (100%) ke rekening bank Anda.
                </div>
            @endif
        </div>
    </x-member-section>

    {{-- Bank Details & Reason Form --}}
    <form action="{{ route('member.booking-cancellations.store', $booking) }}" method="POST" id="cancelForm">
        @csrf
        <x-member-section title="Rekening Tujuan & Alasan">
            <div class="p-4 sm:p-5 space-y-4">
                <div>
                    <label for="cancel-bank-name" class="block text-sm font-medium text-gray-700 mb-1.5">
                        Nama Bank <span class="text-red-500">*</span>
                    </label>
                    <input id="cancel-bank-name" type="text" name="bank_name" required
                           placeholder="Misal: BRI, BCA, Mandiri, atau BPD Kaltimtara"
                           value="{{ old('bank_name') }}"
                           class="block w-full min-h-[44px] rounded-lg border-gray-300 text-sm px-3.5 py-2.5 focus:border-primary-500 focus:ring-primary-500 placeholder:text-gray-400 @error('bank_name') border-red-400 @enderror">
                    <x-form-error field="bank_name" />
                </div>

                <div>
                    <label for="cancel-account-number" class="block text-sm font-medium text-gray-700 mb-1.5">
                        Nomor Rekening <span class="text-red-500">*</span>
                    </label>
                    <input id="cancel-account-number" type="text" name="account_number" inputmode="numeric" required
                           placeholder="Masukkan nomor rekening tujuan refund"
                           value="{{ old('account_number') }}"
                           class="block w-full min-h-[44px] rounded-lg border-gray-300 text-sm px-3.5 py-2.5 focus:border-primary-500 focus:ring-primary-500 placeholder:text-gray-400 @error('account_number') border-red-400 @enderror">
                    <x-form-error field="account_number" />
                </div>

                <div>
                    <label for="cancel-account-name" class="block text-sm font-medium text-gray-700 mb-1.5">
                        Atas Nama (Pemilik Rekening) <span class="text-red-500">*</span>
                    </label>
                    <input id="cancel-account-name" type="text" name="account_name" required
                           placeholder="Nama sesuai buku tabungan"
                           value="{{ old('account_name') }}"
                           class="block w-full min-h-[44px] rounded-lg border-gray-300 text-sm px-3.5 py-2.5 focus:border-primary-500 focus:ring-primary-500 placeholder:text-gray-400 @error('account_name') border-red-400 @enderror">
                    <x-form-error field="account_name" />
                </div>

                <div>
                    <label for="cancel-reason" class="block text-sm font-medium text-gray-700 mb-1.5">
                        Alasan Pembatalan <span class="text-red-500">*</span>
                    </label>
                    <textarea id="cancel-reason" name="reason" rows="4" required
                              placeholder="Tulis alasan singkat pembatalan Anda"
                              class="block w-full rounded-lg border-gray-300 text-sm px-3.5 py-2.5 focus:border-primary-500 focus:ring-primary-500 placeholder:text-gray-400 @error('reason') border-red-400 @enderror">{{ old('reason') }}</textarea>
                    <x-form-error field="reason" />
                </div>
            </div>

            <div x-data class="px-4 py-3.5 sm:px-5 bg-gray-50/70 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
                <a href="{{ route('member.bookings.show', $booking) }}"
                   class="min-h-[44px] inline-flex items-center justify-center px-4 py-2.5 border border-gray-300 bg-white text-gray-700 text-sm font-semibold rounded-lg hover:bg-gray-50 transition">
                    Kembali
                </a>
                <button type="button"
                        @click="const f = document.getElementById('cancelForm'); if (f && f.reportValidity()) { $dispatch('open-confirm', { id: 'confirm-cancel' }); }"
                        class="min-h-[44px] inline-flex items-center justify-center px-5 py-2.5 text-sm font-semibold rounded-lg text-white bg-red-600 hover:bg-red-700 active:scale-[0.98] transition">
                    Kirim Pengajuan Pembatalan
                </button>

                <x-confirm-modal
                    id="confirm-cancel"
                    title="Ajukan Pembatalan?"
                    message="Pengajuan pembatalan akan ditinjau oleh admin. Anda masih dapat membatalkan pengajuan ini selama statusnya masih diproses."
                    confirm-text="Ya, Kirim Pengajuan"
                    cancel-text="Kembali"
                    variant="danger"
                    form-id="cancelForm"
                />
            </div>
        </x-member-section>
    </form>
</div>
@endsection
