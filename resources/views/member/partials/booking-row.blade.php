@php
    $context = $context ?? 'list'; // pending | checked_in | upcoming | reviewable | list
    $showCancel = $showCancel ?? false;
    $cancelModalPrefix = $cancelModalPrefix ?? 'cancel-booking';
    $payHref = $payHref ?? route('member.bookings.show', $booking);
    $canCancel = $showCancel && ! $booking->payments()->where('status', \App\Enums\PaymentStatus::Paid->value)->exists();
    $dateRange = $booking->check_in->translatedFormat('d M') . ' – ' . $booking->check_out->translatedFormat('d M Y');
    if ($booking->check_in->year !== $booking->check_out->year) {
        $dateRange = $booking->check_in->translatedFormat('d M Y') . ' – ' . $booking->check_out->translatedFormat('d M Y');
    }
    $coverImage = $booking->room?->roomType?->cover_image;
    $thumbUrl = $coverImage?->thumb_url ?? $coverImage?->url;
@endphp

@if($context === 'pending')
    <div class="px-4 py-4 sm:px-5" x-data>
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3.5">
            <div class="flex items-start gap-3.5 min-w-0 flex-1">
                <a href="{{ route('member.bookings.show', $booking) }}" class="shrink-0 block" tabindex="-1" aria-hidden="true">
                    @if($thumbUrl)
                        <img src="{{ $thumbUrl }}"
                             alt="{{ $booking->room_type_name_snapshot }}"
                             loading="lazy"
                             decoding="async"
                             class="w-14 h-14 sm:w-16 sm:h-16 rounded-xl object-cover border border-gray-200/80 bg-sand-100">
                    @else
                        <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-xl bg-sand-100 border border-sand-200/80 flex items-center justify-center text-sand-500">
                            <svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        </div>
                    @endif
                </a>

                <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between sm:justify-start gap-2 flex-wrap">
                        <span class="font-mono text-xs font-medium text-gray-500">{{ $booking->booking_code }}</span>
                        <x-status-badge :status="$booking->status" />
                    </div>

                    <a href="{{ route('member.bookings.show', $booking) }}"
                       class="mt-1 block text-sm sm:text-base font-semibold text-gray-900 hover:text-primary-700 transition-colors truncate">
                        {{ $booking->room_type_name_snapshot }}
                        @if($booking->room_name_snapshot)
                            <span class="font-normal text-gray-500">&middot; {{ $booking->room_name_snapshot }}</span>
                        @endif
                    </a>

                    <p class="mt-0.5 text-sm text-gray-600">
                        {{ $dateRange }} &middot; {{ $booking->nights }} malam
                    </p>

                    @if($booking->payment_expires_at)
                        <x-payment-countdown :expires-at="$booking->payment_expires_at" class="mt-1.5" />
                    @endif
                </div>
            </div>

            <div class="flex flex-col sm:items-end gap-2.5 pt-3 sm:pt-0 border-t sm:border-t-0 border-gray-100 shrink-0">
                <div class="flex items-baseline justify-between sm:block sm:text-right">
                    <span class="text-xs text-gray-500 sm:hidden">Total</span>
                    <p class="text-base font-semibold text-gray-900 tabular-nums">{{ $booking->formatted_total }}</p>
                </div>

                <div class="flex items-center gap-2 w-full sm:w-auto">
                    @if($canCancel)
                        <button type="button"
                                @click="$dispatch('open-confirm', { id: '{{ $cancelModalPrefix }}-{{ $booking->id }}' })"
                                class="min-h-[44px] px-3.5 py-2 text-sm font-medium text-red-600 hover:text-red-700 hover:bg-red-50 rounded-lg transition-colors">
                            Batalkan
                        </button>

                        <x-confirm-modal
                            id="{{ $cancelModalPrefix }}-{{ $booking->id }}"
                            title="Batalkan Pesanan"
                            message="Apakah Anda yakin ingin membatalkan pesanan kamar {{ $booking->room_type_name_snapshot }}? Pesanan yang dibatalkan tidak dapat dikembalikan."
                            confirm-text="Ya, Batalkan"
                            cancel-text="Kembali"
                            variant="danger"
                            form-action="{{ route('member.bookings.cancel', $booking) }}"
                            method="PATCH"
                        />
                    @endif

                    <a href="{{ $payHref }}"
                       class="flex-1 sm:flex-none min-h-[44px] inline-flex items-center justify-center px-4 py-2 bg-primary-600 text-white text-sm font-semibold rounded-lg hover:bg-primary-700 active:scale-[0.98] transition">
                        Bayar Sekarang
                    </a>
                </div>
            </div>
        </div>
    </div>
@elseif($context === 'reviewable')
    <div class="px-4 py-4 sm:px-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3.5 min-w-0 flex-1">
                @if($thumbUrl)
                    <img src="{{ $thumbUrl }}"
                         alt="{{ $booking->room_type_name_snapshot }}"
                         loading="lazy"
                         decoding="async"
                         class="w-12 h-12 sm:w-14 sm:h-14 rounded-xl object-cover border border-gray-200/80 bg-sand-100 shrink-0">
                @else
                    <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-xl bg-sand-100 border border-sand-200/80 flex items-center justify-center shrink-0" aria-hidden="true">
                        <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                    </div>
                @endif

                <div class="min-w-0 flex-1">
                    <p class="text-sm sm:text-base font-semibold text-gray-900 truncate">
                        {{ $booking->room_type_name_snapshot }}
                    </p>
                    <p class="mt-0.5 text-sm text-gray-600">
                        Menginap {{ $dateRange }}
                    </p>
                </div>
            </div>

            <div class="shrink-0">
                <a href="{{ route('member.reviews.create', $booking) }}"
                   class="w-full sm:w-auto min-h-[44px] inline-flex items-center justify-center gap-1.5 px-4 py-2 text-sm font-semibold text-primary-700 bg-white border border-primary-300 hover:bg-primary-50 rounded-lg transition-colors">
                    <span>Tulis Ulasan</span>
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>
        </div>
    </div>
@else
    <a href="{{ route('member.bookings.show', $booking) }}"
       class="block px-4 py-4 sm:px-5 hover:bg-gray-50/70 active:bg-gray-100/60 transition-colors group">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-4">
            <div class="flex items-start gap-3.5 min-w-0 flex-1">
                @if($thumbUrl)
                    <img src="{{ $thumbUrl }}"
                         alt="{{ $booking->room_type_name_snapshot }}"
                         loading="lazy"
                         decoding="async"
                         class="w-14 h-14 sm:w-16 sm:h-16 rounded-xl object-cover border border-gray-200/80 bg-sand-100 shrink-0">
                @else
                    <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-xl bg-sand-100 border border-sand-200/80 flex items-center justify-center shrink-0" aria-hidden="true">
                        <svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                    </div>
                @endif

                <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between sm:justify-start gap-2 flex-wrap">
                        <span class="font-mono text-xs font-medium text-gray-500">{{ $booking->booking_code }}</span>
                        <x-status-badge :status="$booking->status" />
                    </div>

                    <p class="mt-1 text-sm sm:text-base font-semibold text-gray-900 group-hover:text-primary-700 transition-colors truncate">
                        {{ $booking->room_type_name_snapshot }}
                        @if($booking->room_name_snapshot)
                            <span class="font-normal text-gray-500">&middot; {{ $booking->room_name_snapshot }}</span>
                        @endif
                    </p>

                    @if($context === 'checked_in')
                        <p class="mt-0.5 text-sm text-gray-600">
                            Check-out {{ $booking->check_out->translatedFormat('d M Y') }} &middot; {{ $booking->nights }} malam
                        </p>
                    @else
                        <p class="mt-0.5 text-sm text-gray-600">
                            {{ $dateRange }} &middot; {{ $booking->nights }} malam
                        </p>
                        @if($context === 'upcoming')
                            @php
                                $daysUntilCheckIn = (int) today()->diffInDays($booking->check_in->startOfDay(), false);
                            @endphp
                            <p class="mt-0.5 text-xs font-medium text-primary-700">
                                @if($daysUntilCheckIn <= 0)
                                    Check-in hari ini
                                @elseif($daysUntilCheckIn === 1)
                                    Check-in besok
                                @else
                                    Check-in {{ $daysUntilCheckIn }} hari lagi
                                @endif
                            </p>
                        @elseif($context === 'past_confirmed')
                            <p class="mt-0.5 text-xs font-medium text-amber-800">
                                Tanggal check-in sudah lewat
                            </p>
                        @endif
                    @endif

                    @if(! empty($booking->has_pending_change_request))
                        <p class="mt-1 text-xs font-medium text-amber-800">
                            Pengajuan perubahan sedang diproses
                        </p>
                    @endif
                </div>
            </div>

            <div class="flex items-center justify-between sm:justify-end gap-3 pt-2 sm:pt-0 border-t sm:border-t-0 border-gray-100 shrink-0">
                <span class="text-sm sm:text-base font-semibold text-gray-900 tabular-nums">
                    {{ $booking->formatted_total }}
                </span>
                <span class="inline-flex items-center gap-1 text-xs font-semibold text-gray-500 group-hover:text-primary-700 transition-colors">
                    <span>Detail</span>
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </span>
            </div>
        </div>
    </a>
@endif
