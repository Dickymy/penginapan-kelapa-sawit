<div class="space-y-5 sm:space-y-6">

    {{-- Header --}}
    <x-page-header
        variant="member"
        :title="'Halo, ' . Str::before(auth()->user()->name, ' ')"
        subtitle="Ringkasan pemesanan kamar dan poin Anda.">
        <x-slot:actions>
            <a href="{{ route('home') }}#cari-kamar"
               class="inline-flex items-center justify-center gap-1.5 min-h-[44px] px-3.5 py-2 bg-primary-600 text-white rounded-lg text-sm font-semibold hover:bg-primary-700 active:scale-[0.98] transition whitespace-nowrap">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <span>Cari Kamar</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    {{-- Compact Account Completeness Checklist (1 row, disappears when 3/3 complete) --}}
    @if($accountChecklist)
    <a id="onboarding-whatsapp"
       href="{{ $accountChecklist['action_href'] }}"
       class="group flex items-center justify-between gap-3 bg-white rounded-xl border border-gray-200/90 hover:border-primary-300 px-4 py-3.5 sm:px-5 transition-colors active:bg-gray-50/70">
        <div class="min-w-0 flex-1">
            <p class="text-sm font-semibold text-gray-900">{{ $accountChecklist['title'] }}</p>
            <p class="text-xs text-gray-500 mt-0.5 truncate">{{ $accountChecklist['subtitle'] }}</p>
        </div>
        <span class="shrink-0 inline-flex items-center gap-1 min-h-[36px] px-3 py-1.5 rounded-lg text-xs font-semibold text-primary-700 bg-primary-50 group-hover:bg-primary-100/80 transition-colors">
            <span>{{ $accountChecklist['action_label'] }}</span>
            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
            </svg>
        </span>
    </a>
    @endif

    {{-- Single "Langkah Berikutnya" Card (Highest-priority actionable item) --}}
    @if($nextStep)
        @php
            $stepBooking = $nextStep['booking'];
            $stepDateRange = $stepBooking->check_in->translatedFormat('d M') . ' – ' . $stepBooking->check_out->translatedFormat('d M Y');
            if ($stepBooking->check_in->year !== $stepBooking->check_out->year) {
                $stepDateRange = $stepBooking->check_in->translatedFormat('d M Y') . ' – ' . $stepBooking->check_out->translatedFormat('d M Y');
            }
            $isPendingStep = $nextStep['type'] === 'pending';
            $canCancelStep = $isPendingStep && ! $stepBooking->payments()->where('status', \App\Enums\PaymentStatus::Paid->value)->exists();
            $stepCover = $stepBooking->room?->roomType?->cover_image;
            $stepThumbUrl = $stepCover?->thumb_url ?? $stepCover?->url;
        @endphp

        <section aria-label="Langkah berikutnya"
                 class="bg-white rounded-xl border {{ $isPendingStep ? 'border-amber-300/90' : 'border-gray-200/90' }} overflow-hidden"
                 x-data>
            <div class="px-4 py-2.5 sm:px-5 border-b {{ $isPendingStep ? 'bg-amber-50/70 border-amber-200/70 text-amber-900' : 'bg-gray-50/70 border-gray-100 text-gray-600' }} flex items-center justify-between gap-2">
                <span class="text-xs font-semibold">{{ $nextStep['eyebrow'] }}</span>
                <span class="font-mono text-xs text-gray-500 shrink-0">{{ $stepBooking->booking_code }}</span>
            </div>

            <div class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-start gap-3.5 min-w-0 flex-1">
                    @if($stepThumbUrl)
                        <img src="{{ $stepThumbUrl }}"
                             alt="{{ $stepBooking->room_type_name_snapshot }}"
                             loading="lazy"
                             decoding="async"
                             class="w-14 h-14 sm:w-16 sm:h-16 rounded-xl object-cover border border-gray-200/80 bg-sand-100 shrink-0">
                    @endif
                    <div class="min-w-0 flex-1">
                        <h2 class="text-base sm:text-lg font-semibold text-gray-900">{{ $nextStep['title'] }}</h2>
                        <p class="mt-1 text-sm text-gray-700 font-medium truncate">
                            {{ $stepBooking->room_type_name_snapshot }}
                            @if($stepBooking->room_name_snapshot)
                                <span class="font-normal text-gray-500">&middot; Kamar {{ $stepBooking->room_name_snapshot }}</span>
                            @endif
                        </p>
                        <p class="mt-0.5 text-xs sm:text-sm text-gray-500">
                            @if($nextStep['type'] === 'checked_in')
                                Check-out {{ $stepBooking->check_out->translatedFormat('d M Y') }} {{ \App\Support\StayTimes::checkOutPhrase() }}
                            @elseif($nextStep['type'] === 'upcoming')
                                {{ $stepDateRange }} &middot; Check-in {{ \App\Support\StayTimes::checkInPhrase() }}
                            @else
                                {{ $stepDateRange }} &middot; {{ $stepBooking->nights }} malam
                            @endif
                        </p>

                        @if($isPendingStep && $stepBooking->payment_expires_at)
                            <x-payment-countdown :expires-at="$stepBooking->payment_expires_at" class="mt-2" />
                        @endif

                        @if(! empty($stepBooking->has_pending_change_request))
                            <p class="mt-2 text-xs font-medium text-amber-800">
                                Pengajuan perubahan sedang menunggu tinjauan admin.
                            </p>
                        @endif
                    </div>
                </div>

                <div class="flex flex-col sm:items-end gap-2.5 pt-3 sm:pt-0 border-t sm:border-t-0 border-gray-100 shrink-0">
                    @if($isPendingStep)
                        <div class="flex items-baseline justify-between sm:block sm:text-right">
                            <span class="text-xs text-gray-500 sm:hidden">Total</span>
                            <p class="text-base font-semibold text-gray-900 tabular-nums">{{ $stepBooking->formatted_total }}</p>
                        </div>
                        <div class="flex items-center gap-2 w-full sm:w-auto">
                            @if($canCancelStep)
                                <button type="button"
                                        @click="$dispatch('open-confirm', { id: 'cancel-next-step-{{ $stepBooking->id }}' })"
                                        class="min-h-[44px] px-3.5 py-2 text-sm font-medium text-red-600 hover:text-red-700 hover:bg-red-50 rounded-lg transition-colors">
                                    Batalkan
                                </button>

                                <x-confirm-modal
                                    id="cancel-next-step-{{ $stepBooking->id }}"
                                    title="Batalkan Pesanan"
                                    message="Apakah Anda yakin ingin membatalkan pesanan kamar {{ $stepBooking->room_type_name_snapshot }}? Pesanan yang dibatalkan tidak dapat dikembalikan."
                                    confirm-text="Ya, Batalkan"
                                    cancel-text="Kembali"
                                    variant="danger"
                                    form-action="{{ route('member.bookings.cancel', $stepBooking) }}"
                                    method="PATCH"
                                />
                            @endif

                            <a href="{{ route('booking.pay', $stepBooking->booking_code) }}"
                               class="flex-1 sm:flex-none min-h-[44px] inline-flex items-center justify-center px-5 py-2.5 bg-primary-600 text-white text-sm font-semibold rounded-lg hover:bg-primary-700 active:scale-[0.98] transition">
                                Bayar Sekarang
                            </a>
                        </div>
                    @elseif($nextStep['type'] === 'checked_in')
                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 w-full sm:w-auto">
                            @if($receptionWhatsappUrl)
                                <a href="{{ $receptionWhatsappUrl }}" target="_blank" rel="noopener noreferrer"
                                   class="min-h-[44px] inline-flex items-center justify-center px-4 py-2 bg-white border border-gray-300 text-gray-700 text-sm font-semibold rounded-lg hover:bg-gray-50 transition">
                                    Hubungi Resepsionis
                                </a>
                            @endif
                            <a href="{{ route('member.bookings.show', $stepBooking) }}"
                               class="min-h-[44px] inline-flex items-center justify-center px-4 py-2 bg-primary-600 text-white text-sm font-semibold rounded-lg hover:bg-primary-700 active:scale-[0.98] transition">
                                Lihat Detail
                            </a>
                        </div>
                    @elseif($nextStep['type'] === 'upcoming')
                        <a href="{{ route('member.bookings.show', $stepBooking) }}"
                           class="w-full sm:w-auto min-h-[44px] inline-flex items-center justify-center px-5 py-2.5 bg-primary-600 text-white text-sm font-semibold rounded-lg hover:bg-primary-700 active:scale-[0.98] transition">
                            Lihat Detail
                        </a>
                    @elseif($nextStep['type'] === 'reviewable')
                        <a href="{{ route('member.reviews.create', $stepBooking) }}"
                           class="w-full sm:w-auto min-h-[44px] inline-flex items-center justify-center px-5 py-2.5 bg-primary-600 text-white text-sm font-semibold rounded-lg hover:bg-primary-700 active:scale-[0.98] transition">
                            Tulis Ulasan
                        </a>
                    @endif
                </div>
            </div>
        </section>
    @endif

    {{-- Compact 3-Column Summary Strip --}}
    <section aria-label="Ringkasan akun" class="bg-white rounded-xl border border-gray-200/90 grid grid-cols-3 divide-x divide-gray-100 overflow-hidden">
        <a href="{{ route('member.points.index') }}"
           class="p-3.5 sm:p-4 hover:bg-gray-50/80 active:bg-gray-100/60 transition-colors min-w-0">
            <span class="block text-xs text-gray-500 truncate">Saldo Poin</span>
            <p class="font-display text-xl sm:text-2xl font-semibold text-gray-900 tabular-nums mt-0.5 truncate">
                {{ number_format($pointBalance, 0, ',', '.') }}
            </p>
            @if($pointBalance > 0)
                <p class="text-xs font-medium text-primary-700 mt-0.5 truncate">Rp{{ number_format($pointValue, 0, ',', '.') }}</p>
            @else
                <p class="text-xs text-gray-500 mt-0.5 truncate">Belum ada</p>
            @endif
        </a>

        <a href="{{ route('member.bookings.index', ['tab' => 'active']) }}"
           class="p-3.5 sm:p-4 hover:bg-gray-50/80 active:bg-gray-100/60 transition-colors min-w-0">
            <span class="block text-xs text-gray-500 truncate">Booking Aktif</span>
            <p class="font-display text-xl sm:text-2xl font-semibold text-gray-900 tabular-nums mt-0.5 truncate">
                {{ $activeBookings }}
            </p>
            <p class="text-xs text-gray-500 mt-0.5 truncate">Berjalan</p>
        </a>

        <a href="{{ route('member.bookings.index', ['tab' => 'completed']) }}"
           class="p-3.5 sm:p-4 hover:bg-gray-50/80 active:bg-gray-100/60 transition-colors min-w-0">
            <span class="block text-xs text-gray-500 truncate">Kunjungan</span>
            <p class="font-display text-xl sm:text-2xl font-semibold text-gray-900 tabular-nums mt-0.5 truncate">
                {{ $totalBookings }}
            </p>
            <p class="text-xs text-gray-500 mt-0.5 truncate">Total riwayat</p>
        </a>
    </section>

    {{-- Remaining Pending Payment Bookings (if more than 1) --}}
    @if($pendingPaymentBookings->isNotEmpty())
        <x-member-section
            title="Menunggu Pembayaran Lainnya"
            subtitle="Selesaikan sebelum batas waktu agar kamar tidak terlepas."
            tone="warning">
            @foreach($pendingPaymentBookings as $booking)
                @include('member.partials.booking-row', [
                    'booking' => $booking,
                    'context' => 'pending',
                    'showCancel' => true,
                    'cancelModalPrefix' => 'cancel-dashboard-booking',
                    'payHref' => route('booking.pay', $booking->booking_code),
                ])
            @endforeach
        </x-member-section>
    @endif

    {{-- Currently Checked In --}}
    @if($checkedInBookings->isNotEmpty())
        <x-member-section title="Sedang Menginap">
            @foreach($checkedInBookings as $booking)
                @include('member.partials.booking-row', [
                    'booking' => $booking,
                    'context' => 'checked_in',
                ])
            @endforeach
        </x-member-section>
    @endif

    {{-- Upcoming Confirmed Bookings --}}
    @if($upcomingBookings->isNotEmpty())
        <x-member-section
            title="Booking Akan Datang"
            action-label="Lihat semua"
            :action-href="route('member.bookings.index')">
            @foreach($upcomingBookings as $booking)
                @include('member.partials.booking-row', [
                    'booking' => $booking,
                    'context' => 'upcoming',
                ])
            @endforeach
        </x-member-section>
    @endif

    {{-- Past Bookings ready for review --}}
    @if($reviewableBookings->isNotEmpty())
        <x-member-section
            title="Menunggu Ulasan"
            subtitle="Bagikan pengalaman menginap Anda sebelumnya.">
            @foreach($reviewableBookings as $booking)
                @include('member.partials.booking-row', [
                    'booking' => $booking,
                    'context' => 'reviewable',
                ])
            @endforeach
        </x-member-section>
    @endif

    {{-- Empty State (only when no nextStep & no secondary bookings) --}}
    @if(! $nextStep && $pendingPaymentBookings->isEmpty() && $upcomingBookings->isEmpty() && $checkedInBookings->isEmpty() && $reviewableBookings->isEmpty())
        <section class="bg-white rounded-xl border border-gray-200/90 px-5 py-8 sm:p-10 text-center">
            <h2 class="text-base sm:text-lg font-semibold text-gray-900">
                @if($totalBookings === 0)
                    Belum ada booking
                @else
                    Tidak ada booking aktif saat ini
                @endif
            </h2>
            <p class="mt-1.5 text-sm text-gray-600 max-w-md mx-auto">
                @if($totalBookings === 0)
                    Pilih tanggal menginap untuk memeriksa kamar yang tersedia.
                @else
                    Riwayat pemesanan Anda sebelumnya dapat dilihat di menu Booking.
                @endif
            </p>
            <div class="mt-5 flex flex-col sm:flex-row items-stretch sm:items-center justify-center gap-2.5">
                <a href="{{ route('home') }}#cari-kamar"
                   class="min-h-[44px] inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-primary-600 text-white rounded-lg text-sm font-semibold hover:bg-primary-700 active:scale-[0.98] transition">
                    Cari Kamar
                </a>
                <a href="{{ route('rooms.index') }}"
                   class="min-h-[44px] inline-flex items-center justify-center px-5 py-2.5 bg-white text-gray-700 border border-gray-300 rounded-lg text-sm font-semibold hover:bg-gray-50 transition">
                    Lihat Tipe Kamar
                </a>
            </div>
        </section>
    @endif

</div>
