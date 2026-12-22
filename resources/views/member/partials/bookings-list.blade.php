{{-- Lightweight Search (appears only when this tab has > 5 bookings or an active query) --}}
@if($showSearch)
    <form method="GET" action="{{ route('member.bookings.index') }}" class="flex items-center gap-2">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <div class="relative flex-1 min-w-0">
            <label for="booking-search" class="sr-only">Cari kode booking atau tipe kamar</label>
            <svg class="w-4 h-4 text-gray-400 pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input id="booking-search"
                   type="search"
                   name="q"
                   value="{{ $search }}"
                   placeholder="Cari kode atau tipe kamar..."
                   class="w-full min-h-[42px] pl-10 {{ $search !== '' ? 'pr-10' : 'pr-3.5' }} py-2 bg-white rounded-xl border-gray-200/90 text-sm text-gray-900 placeholder:text-gray-400 focus:border-primary-500 focus:ring-primary-500">
            @if($search !== '')
                <a href="{{ route('member.bookings.index', ['tab' => $tab]) }}"
                   aria-label="Hapus pencarian"
                   class="absolute right-1.5 top-1/2 -translate-y-1/2 h-8 w-8 inline-flex items-center justify-center rounded-lg text-gray-400 hover:text-gray-700 hover:bg-gray-100 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </a>
            @endif
        </div>
        <button type="submit"
                class="shrink-0 min-h-[42px] px-4 py-2 bg-white border border-gray-200/90 rounded-xl text-sm font-semibold text-gray-700 hover:bg-gray-50 active:bg-gray-100 transition-colors">
            Cari
        </button>
    </form>
@endif

{{-- Booking List --}}
@if($bookings->isNotEmpty())
    @if($tab === 'active')
        @php
            $collection = $bookings->getCollection();
            $activeGroups = collect([
                [
                    'key' => 'pending',
                    'title' => 'Perlu Dibayar',
                    'subtitle' => 'Selesaikan sebelum batas waktu agar kamar tetap terjaga.',
                    'tone' => 'warning',
                    'context' => 'pending',
                    'items' => $collection->filter(fn ($b) => $b->status->value === 'pending_payment')->values(),
                ],
                [
                    'key' => 'checked_in',
                    'title' => 'Sedang Menginap',
                    'subtitle' => null,
                    'tone' => 'default',
                    'context' => 'checked_in',
                    'items' => $collection->filter(fn ($b) => $b->status->value === 'checked_in')->values(),
                ],
                [
                    'key' => 'upcoming',
                    'title' => 'Akan Datang',
                    'subtitle' => null,
                    'tone' => 'default',
                    'context' => 'upcoming',
                    'items' => $collection->filter(fn ($b) => $b->status->value === 'confirmed' && $b->check_in->startOfDay()->gte(today()))->values(),
                ],
                [
                    'key' => 'past_confirmed',
                    'title' => 'Jadwal Check-in Terlewat',
                    'subtitle' => 'Check-in melewati jadwal, masa menginap masih berlangsung. Hubungi resepsionis bila memerlukan bantuan.',
                    'tone' => 'default',
                    'context' => 'past_confirmed',
                    'items' => $collection->filter(fn ($b) => $b->status->value === 'confirmed' && $b->check_in->startOfDay()->lt(today()))->values(),
                ],
            ])->filter(fn ($group) => $group['items']->isNotEmpty())->values();
        @endphp

        <div class="space-y-4">
            @foreach($activeGroups as $group)
                <x-member-section
                    :title="$group['title']"
                    :subtitle="$group['subtitle']"
                    :tone="$group['tone']">
                    @foreach($group['items'] as $booking)
                        @include('member.partials.booking-row', [
                            'booking' => $booking,
                            'context' => $group['context'],
                            'showCancel' => $group['key'] === 'pending',
                            'cancelModalPrefix' => 'cancel-booking',
                            'payHref' => route('booking.pay', $booking->booking_code),
                        ])
                    @endforeach
                </x-member-section>
            @endforeach
        </div>
    @else
        <x-member-section>
            @foreach($bookings as $booking)
                @include('member.partials.booking-row', [
                    'booking' => $booking,
                    'context' => 'list',
                ])
            @endforeach
        </x-member-section>
    @endif

    <x-member-pagination :paginator="$bookings" item-label="booking" />
@else
    <section class="bg-white rounded-xl border border-gray-200/90 px-5 py-8 sm:p-10 text-center">
        @if($search !== '')
            <h2 class="text-base font-semibold text-gray-900">Booking tidak ditemukan</h2>
            <p class="mt-1.5 text-sm text-gray-600 max-w-sm mx-auto">Tidak ada pesanan yang cocok dengan kata kunci "{{ $search }}".</p>
            <div class="mt-4">
                <a href="{{ route('member.bookings.index', ['tab' => $tab]) }}"
                   class="min-h-[42px] inline-flex items-center justify-center px-4 py-2 bg-white text-gray-700 border border-gray-300 rounded-lg text-sm font-semibold hover:bg-gray-50 transition">
                    Tampilkan Semua
                </a>
            </div>
        @elseif($tab === 'active')
            <h2 class="text-base sm:text-lg font-semibold text-gray-900">Belum ada booking aktif</h2>
            <p class="mt-1.5 text-sm text-gray-600 max-w-sm mx-auto">Pilih tanggal menginap untuk melihat kamar yang tersedia.</p>
            <div class="mt-5 flex flex-col sm:flex-row items-stretch sm:items-center justify-center gap-2.5">
                <a href="{{ route('home') }}#cari-kamar"
                   class="min-h-[44px] inline-flex items-center justify-center px-5 py-2.5 bg-primary-600 text-white rounded-lg text-sm font-semibold hover:bg-primary-700 active:scale-[0.98] transition">
                    Cari Kamar
                </a>
                <a href="{{ route('member.claim.index') }}"
                   class="min-h-[44px] inline-flex items-center justify-center px-5 py-2.5 bg-white text-gray-700 border border-gray-300 rounded-lg text-sm font-semibold hover:bg-gray-50 transition">
                    Klaim Booking
                </a>
            </div>
        @elseif($tab === 'completed')
            <h2 class="text-base sm:text-lg font-semibold text-gray-900">Belum ada riwayat selesai</h2>
            <p class="mt-1.5 text-sm text-gray-600 max-w-sm mx-auto">Pemesanan yang telah selesai akan tampil di sini.</p>
        @else
            <h2 class="text-base sm:text-lg font-semibold text-gray-900">Tidak ada booking batal</h2>
            <p class="mt-1.5 text-sm text-gray-600 max-w-sm mx-auto">Belum ada pemesanan yang dibatalkan atau kedaluwarsa.</p>
        @endif
    </section>
@endif
