@extends('layouts.member')

@section('title', 'Detail Booking ' . $booking->booking_code)

@section('content')
@php
    use App\Enums\BookingStatus;
    use App\Enums\PaymentStatus;

    $statusConfig = match($booking->status) {
        BookingStatus::PendingPayment => [
            'label' => 'Menunggu Pembayaran',
            'description' => 'Selesaikan pembayaran sebelum batas waktu agar kamar tetap terjaga.',
            'tone' => 'warning',
        ],
        BookingStatus::Confirmed => [
            'label' => 'Booking Dikonfirmasi',
            'description' => 'Pembayaran diterima dan kamar Anda sudah dikonfirmasi.',
            'tone' => 'default',
        ],
        BookingStatus::CheckedIn => [
            'label' => 'Sedang Menginap',
            'description' => 'Selamat beristirahat. Hubungi resepsionis jika ada yang diperlukan.',
            'tone' => 'default',
        ],
        BookingStatus::CheckedOut => [
            'label' => 'Check-out Selesai',
            'description' => 'Terima kasih telah menginap di Penginapan Kelapa Sawit.',
            'tone' => 'default',
        ],
        BookingStatus::Completed => [
            'label' => 'Selesai',
            'description' => 'Kunjungan selesai. Terima kasih telah menginap bersama kami.',
            'tone' => 'default',
        ],
        BookingStatus::Cancelled => [
            'label' => 'Booking Dibatalkan',
            'description' => 'Pesanan ini telah dibatalkan.',
            'tone' => 'default',
        ],
        BookingStatus::Expired => [
            'label' => 'Waktu Pembayaran Berakhir',
            'description' => 'Pesanan tidak lagi aktif karena melewati batas waktu pembayaran.',
            'tone' => 'default',
        ],
        BookingStatus::NoShow => [
            'label' => 'Tidak Hadir',
            'description' => 'Tamu tidak melakukan check-in pada tanggal yang ditentukan.',
            'tone' => 'default',
        ],
        default => [
            'label' => $booking->status->label(),
            'description' => '',
            'tone' => 'default',
        ],
    };

    $canDownloadInvoice = app(\App\Services\InvoiceService::class)->isEligible($booking);
    $hasSettledPayment = $hasSettledPayment ?? $booking->payments()->where('status', PaymentStatus::Paid->value)->exists();
    $isDifferencePayment = $isDifferencePayment ?? false;
    $payableAmount = $payableAmount ?? (int) $booking->total_amount;
    $formattedPayableAmount = 'Rp' . number_format($payableAmount, 0, ',', '.');
    $canWriteReview = $canWriteReview ?? false;
    $changeEligibility = $changeEligibility ?? app(\App\Services\BookingChangeService::class)->eligibility($booking);
    $canRequestChange = $canRequestChange ?? $changeEligibility['can_change'];
    $canRequestCancel = $canRequestCancel ?? $changeEligibility['can_cancel'];
    $hasPendingChange = $changeEligibility['has_pending_request'];
    $isPendingPayable = $booking->status === BookingStatus::PendingPayment && $booking->is_hold_active;
    $earnedPoints = $earnedPoints ?? 0;
    $estimatedEarnPoints = $estimatedEarnPoints ?? 0;
    $canAddToCalendar = $canAddToCalendar ?? false;
    $helpWhatsappUrl = $helpWhatsappUrl ?? null;
@endphp

<div class="space-y-5 {{ $isPendingPayable ? 'pb-24 sm:pb-0' : '' }}">
    <x-page-header
        variant="member"
        :title="$booking->booking_code"
        :subtitle="$booking->room_type_name_snapshot . ' · ' . $booking->check_in->translatedFormat('d M Y') . ' – ' . $booking->check_out->translatedFormat('d M Y')"
        :breadcrumbs="[
            ['label' => 'Ringkasan', 'url' => route('member.dashboard')],
            ['label' => 'Booking Saya', 'url' => route('member.bookings.index')],
            ['label' => $booking->booking_code],
        ]">
        <x-slot:actions>
            <x-status-badge :status="$booking->status" />
        </x-slot:actions>
    </x-page-header>

    {{-- Status & Actions Card --}}
    <section class="bg-white rounded-xl border {{ $statusConfig['tone'] === 'warning' ? 'border-amber-300/90' : 'border-gray-200/90' }} p-4 sm:p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
            <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <h2 class="text-base font-semibold text-gray-900">{{ $statusConfig['label'] }}</h2>
                    @if($booking->payment_status === PaymentStatus::Paid)
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-green-50 text-green-700 border border-green-200">
                            Lunas
                        </span>
                    @endif
                </div>
                @if($statusConfig['description'])
                    <p class="mt-1 text-sm text-gray-600">{{ $statusConfig['description'] }}</p>
                @endif
                @if($isPendingPayable && $isDifferencePayment)
                    <p class="mt-2 text-xs font-medium text-gray-700">
                        Sisa tagihan selisih perubahan: <strong class="font-semibold text-gray-900 tabular-nums">{{ $formattedPayableAmount }}</strong>
                    </p>
                @endif
                @if($isPendingPayable && $booking->payment_expires_at)
                    <x-payment-countdown :expires-at="$booking->payment_expires_at" class="mt-2" />
                @endif
            </div>
        </div>

        {{-- Primary Actions --}}
        @php
            $hasPrimaryActions = $isPendingPayable
                || $canWriteReview
                || in_array($booking->status, [BookingStatus::Confirmed, BookingStatus::CheckedIn, BookingStatus::Completed], true)
                || $canDownloadInvoice
                || in_array($booking->status, [BookingStatus::Expired, BookingStatus::Cancelled], true)
                || ($booking->status === BookingStatus::PendingPayment && ! $hasSettledPayment);
        @endphp

        @if($hasPrimaryActions)
            <div class="flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-2.5 pt-1" x-data>
                @if($isPendingPayable)
                    <a href="{{ route('booking.pay', $booking->booking_code) }}"
                       class="min-h-[44px] inline-flex justify-center items-center px-5 py-2.5 bg-primary-600 text-white text-sm font-semibold rounded-lg hover:bg-primary-700 active:scale-[0.98] transition">
                        {{ $isDifferencePayment ? 'Bayar Selisih (' . $formattedPayableAmount . ')' : 'Selesaikan Pembayaran' }}
                    </a>
                @endif

                @if($canWriteReview)
                    <a href="{{ route('member.reviews.create', $booking) }}"
                       class="min-h-[44px] inline-flex justify-center items-center px-5 py-2.5 bg-primary-600 text-white text-sm font-semibold rounded-lg hover:bg-primary-700 active:scale-[0.98] transition">
                        Tulis Ulasan
                    </a>
                @endif

                @if($canDownloadInvoice)
                    <a href="{{ route('booking.invoice', $booking->booking_code) }}"
                       download="invoice-{{ $booking->booking_code }}.pdf"
                       class="min-h-[44px] inline-flex justify-center items-center gap-2 px-4 py-2.5 bg-forest-900 text-white text-sm font-semibold rounded-lg hover:bg-forest-800 active:scale-[0.98] transition">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span>Unduh Invoice</span>
                    </a>
                @endif

                @if($canAddToCalendar)
                    <a href="{{ route('member.bookings.calendar', $booking) }}"
                       class="min-h-[44px] inline-flex justify-center items-center gap-2 px-4 py-2.5 bg-white border border-gray-300 text-gray-700 text-sm font-semibold rounded-lg hover:bg-gray-50 active:scale-[0.98] transition">
                        <svg class="w-4 h-4 text-gray-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span>Simpan ke Kalender</span>
                    </a>
                @endif

                @if(in_array($booking->status, [BookingStatus::Confirmed, BookingStatus::CheckedIn, BookingStatus::Completed], true) || $canDownloadInvoice)
                    <a href="{{ route('location') }}"
                       class="min-h-[44px] inline-flex justify-center items-center gap-2 px-4 py-2.5 bg-white border border-gray-300 text-gray-700 text-sm font-semibold rounded-lg hover:bg-gray-50 active:scale-[0.98] transition">
                        <svg class="w-4 h-4 text-gray-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span>Peta Lokasi</span>
                    </a>
                @endif

                @if(in_array($booking->status, [BookingStatus::Expired, BookingStatus::Cancelled], true))
                    <a href="{{ route('home') }}#cari-kamar"
                       class="min-h-[44px] inline-flex justify-center items-center px-5 py-2.5 bg-primary-600 text-white text-sm font-semibold rounded-lg hover:bg-primary-700 active:scale-[0.98] transition">
                        Cari Kamar Lagi
                    </a>
                @endif

                @if($booking->status === BookingStatus::PendingPayment && ! $hasSettledPayment)
                    <button type="button"
                            @click="$dispatch('open-confirm', { id: 'cancel-booking-{{ $booking->id }}' })"
                            class="min-h-[44px] inline-flex justify-center items-center px-4 py-2.5 bg-white border border-red-200 text-red-600 text-sm font-semibold rounded-lg hover:bg-red-50 transition">
                        Batalkan Pesanan
                    </button>

                    <x-confirm-modal
                        id="cancel-booking-{{ $booking->id }}"
                        title="Batalkan Pesanan"
                        message="Apakah Anda yakin ingin membatalkan pesanan kamar {{ $booking->room_type_name_snapshot }}? Pesanan yang dibatalkan tidak dapat dikembalikan."
                        confirm-text="Ya, Batalkan"
                        cancel-text="Kembali"
                        variant="danger"
                        form-action="{{ route('member.bookings.cancel', $booking) }}"
                        method="PATCH"
                    />
                @endif
            </div>
        @endif

        {{-- Confirmed Booking Change / Cancellation Links --}}
        @if($booking->status === BookingStatus::Confirmed)
            @php
                $changeDeadline = $changeEligibility['change_deadline'] ?? null;
                $daysUntilDeadline = $changeEligibility['days_until_change_deadline'] ?? null;
                $deadlineCountdown = match (true) {
                    $daysUntilDeadline === null => null,
                    $daysUntilDeadline <= 0 => 'hari ini terakhir',
                    $daysUntilDeadline === 1 => 'besok terakhir',
                    default => "{$daysUntilDeadline} hari lagi",
                };
            @endphp
            <div class="pt-3.5 border-t border-gray-100 space-y-3">
                @if($hasPendingChange)
                    <span class="inline-flex items-center gap-2 text-xs sm:text-sm text-amber-900 bg-amber-50/80 border border-amber-200 rounded-lg px-3.5 py-2.5">
                        Pengajuan perubahan sedang menunggu tinjauan admin.
                    </span>
                @else
                    @if($canRequestChange || $canRequestCancel)
                        <div class="flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-2.5">
                            @if($canRequestChange)
                                <a href="{{ route('member.booking-changes.create', $booking) }}"
                                   class="min-h-[44px] inline-flex justify-center items-center px-4 py-2 bg-white border border-gray-300 text-gray-800 text-sm font-medium rounded-lg hover:bg-gray-50 active:bg-gray-100 transition">
                                    Ajukan Perubahan Jadwal
                                </a>
                            @endif

                            @if($canRequestCancel)
                                <a href="{{ route('member.booking-cancellations.create', $booking) }}"
                                   class="min-h-[44px] inline-flex justify-center items-center px-4 py-2 text-red-600 hover:bg-red-50 active:bg-red-100 border border-red-200 rounded-lg text-sm font-medium transition">
                                    Ajukan Pembatalan
                                </a>
                            @endif
                        </div>
                    @endif

                    @if($canRequestChange && $changeDeadline)
                        <p class="text-xs text-gray-500 leading-relaxed">
                            Batas pengajuan perubahan jadwal: <strong class="font-medium text-gray-700">{{ $changeDeadline->translatedFormat('d M Y') }}</strong>@if($deadlineCountdown) ({{ $deadlineCountdown }})@endif.
                            Pembatalan &ge; H-3 refund 100%, H-2/H-1 refund 50%.
                        </p>
                    @elseif(! $canRequestChange)
                        <div class="rounded-lg border {{ ($changeEligibility['change_block_reason'] ?? null) === 'within_cutoff' ? 'bg-amber-50/60 border-amber-200/80 text-amber-950' : 'bg-gray-50 border-gray-200/80 text-gray-700' }} px-3.5 py-3 space-y-2.5">
                            <p class="text-xs sm:text-sm leading-relaxed">
                                {{ $changeEligibility['change_block_message'] }}
                            </p>
                            @if($canRequestCancel)
                                <p class="text-xs text-gray-600 leading-relaxed">
                                    Pengajuan pembatalan masih tersedia hingga H-{{ $changeEligibility['cancel_min_days'] }} sebelum check-in (refund 50% untuk H-2/H-1).
                                </p>
                            @endif
                            @if($helpWhatsappUrl)
                                <div>
                                    <a href="{{ $helpWhatsappUrl }}"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="min-h-[44px] inline-flex items-center justify-center gap-2 px-3.5 py-2 rounded-lg bg-white border border-gray-300 text-gray-800 text-xs sm:text-sm font-medium hover:bg-gray-50 active:bg-gray-100 transition">
                                        <svg class="w-4 h-4 text-primary-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                                        </svg>
                                        <span>Hubungi Resepsionis via WhatsApp</span>
                                    </a>
                                </div>
                            @endif
                        </div>
                    @endif
                @endif
            </div>
        @endif
    </section>

    {{-- Change Request History (Collapsible; open automatically if a request is still pending) --}}
    @if($booking->changeRequests->isNotEmpty())
        <details class="group bg-white rounded-xl border border-gray-200/90 overflow-hidden" @if($hasPendingChange) open @endif>
            <summary class="px-4 py-3.5 sm:px-5 min-h-[48px] flex items-center justify-between gap-3 cursor-pointer list-none select-none hover:bg-gray-50/70 transition-colors">
                <span class="text-sm font-semibold text-gray-900">
                    Riwayat Pengajuan Perubahan
                    <span class="font-normal text-gray-500">({{ $booking->changeRequests->count() }})</span>
                </span>
                <svg class="w-4 h-4 text-gray-400 transition-transform duration-150 group-open:rotate-180 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </summary>

            <div class="divide-y divide-gray-100 border-t border-gray-100">
                @foreach($booking->changeRequests as $req)
                    <div class="px-4 py-3.5 sm:px-5 space-y-2.5" x-data>
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-gray-900">{{ $req->typeLabel() }}</p>
                                <p class="text-xs text-gray-500 mt-0.5">Diajukan {{ $req->created_at->translatedFormat('d M Y, H:i') }} WITA</p>
                            </div>
                            <span class="shrink-0 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold
                                @if($req->status === 'approved') bg-green-100 text-green-800
                                @elseif($req->status === 'rejected') bg-red-100 text-red-800
                                @elseif($req->status === 'cancelled') bg-gray-100 text-gray-700
                                @else bg-amber-100 text-amber-800
                                @endif">
                                {{ $req->status === 'pending' ? 'Diproses' : ($req->status === 'approved' ? 'Disetujui' : ($req->status === 'rejected' ? 'Ditolak' : 'Dibatalkan')) }}
                            </span>
                        </div>

                        @if($req->type !== 'cancellation' && ! empty($req->requested_data['check_in']) && ! empty($req->requested_data['check_out']))
                            <p class="text-xs text-gray-600">
                                Jadwal diajukan:
                                <span class="font-medium text-gray-800">
                                    {{ \Carbon\Carbon::parse($req->requested_data['check_in'])->translatedFormat('d M') }}
                                    – {{ \Carbon\Carbon::parse($req->requested_data['check_out'])->translatedFormat('d M Y') }}
                                </span>
                                @if(! empty($req->requested_data['room_type_name']))
                                    &middot; {{ $req->requested_data['room_type_name'] }}
                                @endif
                                @if(! empty($req->requested_data['guest_count']))
                                    &middot; {{ $req->requested_data['guest_count'] }} tamu
                                @endif
                            </p>
                        @endif

                        @if(! empty($req->requested_data['notes']))
                            <p class="text-xs text-gray-600">
                                <span class="text-gray-500">Catatan Anda:</span> {{ $req->requested_data['notes'] }}
                            </p>
                        @endif

                        @if($req->admin_notes)
                            <div class="bg-gray-50 border border-gray-200/80 rounded-lg px-3 py-2.5 text-sm text-gray-700">
                                <span class="text-xs font-semibold text-gray-500 block mb-0.5">Tanggapan Admin</span>
                                {{ $req->admin_notes }}
                            </div>
                        @endif

                        @if($req->status === 'pending')
                            <div class="pt-1">
                                <button type="button"
                                        @click="$dispatch('open-confirm', { id: 'cancel-change-req-{{ $req->id }}' })"
                                        class="min-h-[38px] inline-flex items-center px-3 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50 border border-red-200 rounded-lg transition-colors">
                                    Batalkan Pengajuan
                                </button>

                                <x-confirm-modal
                                    id="cancel-change-req-{{ $req->id }}"
                                    title="Batalkan Pengajuan?"
                                    message="Pengajuan perubahan ini akan dibatalkan dan jadwal booking Anda tetap seperti semula."
                                    confirm-text="Ya, Batalkan Pengajuan"
                                    cancel-text="Kembali"
                                    variant="danger"
                                    form-action="{{ route('member.booking-changes.cancel', $req) }}"
                                    method="PATCH"
                                />
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </details>
    @endif

    {{-- Main Two-Column Content --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">

        {{-- Left Column: Stay Details & Collapsible Status History --}}
        <div class="lg:col-span-2 space-y-5">
            <x-member-section title="Detail Menginap">
                {{-- Room Info --}}
                <div class="px-4 py-4 sm:px-5">
                    <p class="text-base font-semibold text-gray-900">{{ $booking->room_type_name_snapshot }}</p>
                    @if($booking->room_name_snapshot)
                        <p class="text-sm text-gray-600 mt-0.5">Kamar {{ $booking->room_name_snapshot }}</p>
                    @endif
                </div>

                {{-- Check-in / Check-out Strip --}}
                <div class="grid grid-cols-2 divide-x divide-gray-100">
                    <div class="px-4 py-3.5 sm:px-5">
                        <p class="text-xs text-gray-500">Check-in</p>
                        <p class="text-sm sm:text-base font-semibold text-gray-900 mt-0.5">{{ $booking->check_in->translatedFormat('d M Y') }}</p>
                        <p class="text-xs text-gray-500 mt-0.5">{{ \App\Support\StayTimes::checkInLabel() }}</p>
                    </div>
                    <div class="px-4 py-3.5 sm:px-5">
                        <p class="text-xs text-gray-500">Check-out</p>
                        <p class="text-sm sm:text-base font-semibold text-gray-900 mt-0.5">{{ $booking->check_out->translatedFormat('d M Y') }}</p>
                        <p class="text-xs text-gray-500 mt-0.5">{{ \App\Support\StayTimes::checkOutLabel() }}</p>
                    </div>
                </div>

                {{-- Key-Value Metadata --}}
                <dl class="divide-y divide-gray-100 text-sm">
                    <div class="px-4 py-3 sm:px-5 flex items-center justify-between gap-4">
                        <dt class="text-gray-500">Durasi</dt>
                        <dd class="font-medium text-gray-900 text-right">{{ $booking->nights }} malam</dd>
                    </div>
                    <div class="px-4 py-3 sm:px-5 flex items-center justify-between gap-4">
                        <dt class="text-gray-500">Jumlah tamu</dt>
                        <dd class="font-medium text-gray-900 text-right">{{ $booking->guest_count }} orang</dd>
                    </div>
                    @if($booking->arrival_estimate)
                        <div class="px-4 py-3 sm:px-5 flex items-center justify-between gap-4">
                            <dt class="text-gray-500">Estimasi tiba</dt>
                            <dd class="font-medium text-gray-900 text-right">{{ $booking->arrival_estimate }}</dd>
                        </div>
                    @endif
                    <div class="px-4 py-3 sm:px-5 flex items-center justify-between gap-4">
                        <dt class="text-gray-500">Tanggal pesan</dt>
                        <dd class="font-medium text-gray-900 text-right">{{ $booking->created_at->translatedFormat('d M Y') }}</dd>
                    </div>
                </dl>
            </x-member-section>

            {{-- Visual Vertical Status Timeline --}}
            <x-booking-timeline :booking="$booking" />

            {{-- Status History (Collapsible so mobile page stays concise) --}}
            @if($booking->statusHistories->count())
                <details class="group bg-white rounded-xl border border-gray-200/90 overflow-hidden">
                    <summary class="px-4 py-3.5 sm:px-5 min-h-[48px] flex items-center justify-between gap-3 cursor-pointer list-none select-none hover:bg-gray-50/70 transition-colors">
                        <span class="text-sm font-semibold text-gray-900">
                            Riwayat Status
                            <span class="font-normal text-gray-500">({{ $booking->statusHistories->count() }})</span>
                        </span>
                        <svg class="w-4 h-4 text-gray-400 transition-transform duration-150 group-open:rotate-180 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </summary>

                    <div class="px-4 py-4 sm:px-5 border-t border-gray-100">
                        <ol class="relative border-l border-gray-200 ml-1.5 space-y-4">
                            @foreach($booking->statusHistories as $history)
                                <li class="pl-4 relative">
                                    <span class="absolute -left-[5px] top-1.5 w-2.5 h-2.5 rounded-full bg-primary-600 ring-4 ring-white" aria-hidden="true"></span>
                                    <div class="flex flex-col sm:flex-row sm:items-baseline justify-between gap-0.5">
                                        <p class="text-sm font-semibold text-gray-900">{{ BookingStatus::tryFrom($history->to_status)?->label() ?? ucwords(str_replace('_', ' ', $history->to_status)) }}</p>
                                        <time class="text-xs text-gray-500">{{ $history->created_at->translatedFormat('d M Y, H:i') }} WITA</time>
                                    </div>
                                    @if($history->reason)
                                        <p class="text-sm text-gray-600 mt-0.5">{{ $history->reason }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    </div>
                </details>
            @endif

            {{-- Contextual WhatsApp Help --}}
            @if($helpWhatsappUrl)
                <section class="bg-white rounded-xl border border-gray-200/90 px-4 py-3.5 sm:px-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-gray-900">Butuh bantuan untuk pesanan ini?</p>
                        <p class="text-xs text-gray-500 mt-0.5">Hubungi resepsionis melalui WhatsApp dengan kode booking terisi otomatis.</p>
                    </div>
                    <a href="{{ $helpWhatsappUrl }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="shrink-0 min-h-[42px] inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-white border border-gray-300 text-gray-700 text-sm font-semibold rounded-lg hover:bg-gray-50 active:scale-[0.98] transition whitespace-nowrap">
                        <span>Chat Resepsionis</span>
                    </a>
                </section>
            @endif
        </div>

        {{-- Right Column: Price Breakdown (Always shows Total; itemized details collapsible on mobile, open on desktop) --}}
        <div class="lg:sticky lg:top-20" x-data="{ breakdownOpen: false }">
            <section class="bg-white rounded-xl border border-gray-200/90 overflow-hidden">
                <div class="px-4 py-3 sm:px-5 border-b border-gray-100 flex items-center justify-between gap-3">
                    <h2 class="text-sm font-semibold text-gray-900">Rincian Pembayaran</h2>
                    <x-status-badge :status="$booking->payment_status" />
                </div>

                {{-- Total & Informative Points Summary (always visible) --}}
                <div class="px-4 py-4 sm:px-5 bg-gray-50/60 space-y-2">
                    <div class="flex items-baseline justify-between gap-3">
                        <span class="text-sm font-semibold text-gray-700">Total</span>
                        <span class="font-display text-xl font-semibold text-gray-900 tabular-nums">{{ $booking->formatted_total }}</span>
                    </div>

                    @if($isDifferencePayment)
                        <div class="flex items-center justify-between gap-3 text-xs text-amber-800 pt-1">
                            <span>Sisa tagihan selisih</span>
                            <span class="font-semibold tabular-nums">{{ $formattedPayableAmount }}</span>
                        </div>
                    @endif

                    @if($earnedPoints > 0)
                        <div class="flex items-center justify-between gap-3 text-xs text-gray-600 pt-1">
                            <span>Poin diperoleh</span>
                            <span class="font-semibold text-primary-700 tabular-nums">+{{ number_format($earnedPoints, 0, ',', '.') }} poin</span>
                        </div>
                    @elseif($estimatedEarnPoints > 0)
                        <div class="flex items-center justify-between gap-3 text-xs text-gray-500 pt-1">
                            <span>Estimasi poin</span>
                            <span class="font-medium text-gray-700 tabular-nums">+{{ number_format($estimatedEarnPoints, 0, ',', '.') }} poin (setelah selesai)</span>
                        </div>
                    @endif
                </div>

                {{-- Mobile Toggle Button for Itemized Details --}}
                <button type="button"
                        @click="breakdownOpen = !breakdownOpen"
                        :aria-expanded="breakdownOpen.toString()"
                        class="lg:hidden w-full min-h-[44px] px-4 py-2.5 border-t border-gray-100 flex items-center justify-between gap-2 text-xs font-semibold text-gray-600 hover:bg-gray-50/70 active:bg-gray-100/60 transition-colors">
                    <span x-text="breakdownOpen ? 'Sembunyikan rincian biaya' : 'Lihat rincian biaya'">Lihat rincian biaya</span>
                    <svg class="w-4 h-4 text-gray-400 transition-transform duration-150 shrink-0" :class="{ 'rotate-180': breakdownOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                {{-- Itemized Breakdown (collapsible on < lg, always shown on lg+; no static hidden so Alpine toggles cleanly) --}}
                <div :class="breakdownOpen ? 'block' : 'hidden lg:block'"
                     class="px-4 py-4 sm:px-5 border-t border-gray-100 space-y-4 text-sm">
                    {{-- Room Night Breakdown --}}
                    <div class="space-y-2">
                        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Biaya Kamar</p>
                        @if($booking->nightPrices->count() > 0)
                            <ul class="space-y-1.5">
                                @foreach($booking->nightPrices as $np)
                                    <li class="flex items-start justify-between gap-3">
                                        <span class="text-gray-600 min-w-0">
                                            {{ $np->date->translatedFormat('d M Y') }}
                                            @if($np->label)
                                                <span class="ml-1 inline-block text-xs font-medium text-primary-700">({{ $np->label }})</span>
                                            @endif
                                        </span>
                                        <span class="font-medium text-gray-900 tabular-nums shrink-0">Rp{{ number_format($np->price, 0, ',', '.') }}</span>
                                    </li>
                                @endforeach
                            </ul>
                            <div class="pt-2 border-t border-gray-100 flex items-center justify-between gap-3">
                                <span class="text-gray-600">Subtotal ({{ $booking->nights }} malam)</span>
                                <span class="font-semibold text-gray-900 tabular-nums">Rp{{ number_format($booking->subtotal, 0, ',', '.') }}</span>
                            </div>
                        @else
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-gray-600">Rp{{ number_format($booking->price_per_night_snapshot, 0, ',', '.') }} &times; {{ $booking->nights }} malam</span>
                                <span class="font-semibold text-gray-900 tabular-nums">Rp{{ number_format($booking->subtotal, 0, ',', '.') }}</span>
                            </div>
                        @endif
                    </div>

                    {{-- Addons --}}
                    @if($booking->addons->count() > 0)
                        <div class="pt-3 border-t border-gray-100 space-y-2">
                            <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Layanan Tambahan</p>
                            <ul class="space-y-2">
                                @foreach($booking->addons as $ba)
                                    <li class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="text-gray-800">{{ $ba->addon->name ?? 'Layanan' }} <span class="text-gray-500">&times;{{ $ba->quantity }}</span></p>
                                            @if($ba->quantity > 1 || $ba->addon?->isQuantityBased())
                                                <p class="text-xs text-gray-500">{{ $ba->formatted_unit_price }} / unit</p>
                                            @endif
                                        </div>
                                        <span class="font-medium text-gray-900 tabular-nums shrink-0">{{ $ba->formatted_subtotal }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{-- Discounts --}}
                    @if($booking->promotion_discount > 0 || $booking->points_discount > 0)
                        <div class="pt-3 border-t border-gray-100 space-y-1.5">
                            @if($booking->promotion_discount > 0)
                                <div class="flex items-center justify-between gap-3 text-primary-700">
                                    <span>Promo {{ $booking->promotion_code_snapshot }}</span>
                                    <span class="font-semibold tabular-nums shrink-0">&minus;Rp{{ number_format($booking->promotion_discount, 0, ',', '.') }}</span>
                                </div>
                            @endif
                            @if($booking->points_discount > 0)
                                <div class="flex items-center justify-between gap-3 text-primary-700">
                                    <span>Tukar {{ number_format($booking->points_redeemed, 0, ',', '.') }} poin</span>
                                    <span class="font-semibold tabular-nums shrink-0">&minus;Rp{{ number_format($booking->points_discount, 0, ',', '.') }}</span>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </section>
        </div>
    </div>
</div>

{{-- Sticky Mobile Pay Bar (only when pending payment & hold still active) --}}
@if($isPendingPayable)
    <div class="sm:hidden fixed inset-x-0 bottom-0 z-30 bg-white/95 backdrop-blur-xs border-t border-gray-200/90 px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom,0px))] shadow-[0_-6px_20px_rgba(0,0,0,0.06)]">
        <div class="flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-base font-semibold text-gray-900 tabular-nums leading-tight">{{ $formattedPayableAmount }}</p>
                @if($isDifferencePayment)
                    <p class="text-[11px] text-gray-500">Selisih perubahan</p>
                @endif
                @if($booking->payment_expires_at)
                    <x-payment-countdown :expires-at="$booking->payment_expires_at" :compact="true" class="mt-0.5" />
                @endif
            </div>
            <a href="{{ route('booking.pay', $booking->booking_code) }}"
               class="shrink-0 min-h-[44px] inline-flex items-center justify-center px-5 py-2.5 bg-primary-600 text-white text-sm font-semibold rounded-lg hover:bg-primary-700 active:scale-[0.98] transition">
                Bayar Sekarang
            </a>
        </div>
    </div>
@endif
@endsection
