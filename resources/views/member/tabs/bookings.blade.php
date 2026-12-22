<div class="space-y-4 sm:space-y-5">
    <x-page-header
        variant="member"
        title="Booking Saya"
        :breadcrumbs="[
            ['label' => 'Ringkasan', 'url' => route('member.dashboard')],
            ['label' => 'Booking Saya'],
        ]">
        <x-slot:actions>
            <a href="{{ route('home') }}#cari-kamar"
               class="inline-flex items-center justify-center gap-1.5 min-h-[44px] px-3.5 py-2 bg-primary-600 text-white rounded-lg text-sm font-semibold hover:bg-primary-700 active:scale-[0.98] transition whitespace-nowrap">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span class="sm:hidden">Pesan</span>
                <span class="hidden sm:inline">Pesan Kamar</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    {{-- Claimable Guest Booking Suggestion (shown only when matching verified email exists) --}}
    @if(($claimableCount ?? 0) > 0)
        <a href="{{ route('member.claim.index') }}"
           class="group flex items-center justify-between gap-3 bg-white rounded-xl border border-gray-200/90 hover:border-primary-300 px-4 py-3.5 sm:px-5 transition-colors active:bg-gray-50/70">
            <div class="min-w-0 flex-1">
                <p class="text-sm font-semibold text-gray-900">{{ $claimableCount }} booking tamu bisa diklaim</p>
                <p class="text-xs text-gray-500 mt-0.5 truncate">Cocok dengan email akun Anda. Klaim agar masuk ke riwayat dan poin.</p>
            </div>
            <span class="shrink-0 inline-flex items-center gap-1 min-h-[36px] px-3 py-1.5 rounded-lg text-xs font-semibold text-primary-700 bg-primary-50 group-hover:bg-primary-100/80 transition-colors">
                <span>Klaim</span>
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </span>
        </a>
    @endif

    {{-- Fixed 3-Column Segmented Filter (stays static; active pill switches instantaneously via aria-selected) --}}
    <div class="bg-gray-200/70 p-1 rounded-xl grid grid-cols-3 gap-1" role="tablist" aria-label="Filter status booking">
        @foreach([
            'active' => 'Aktif',
            'completed' => 'Selesai',
            'cancelled' => 'Batal',
        ] as $key => $label)
            @php
                $isActive = $tab === $key;
                $count = (int) ($tabCounts[$key] ?? 0);
            @endphp
            <a href="{{ route('member.bookings.index', ['tab' => $key]) }}"
               role="tab"
               data-subtab-link="bookings"
               data-subtab-key="{{ $key }}"
               aria-selected="{{ $isActive ? 'true' : 'false' }}"
               class="group min-h-[40px] px-2 inline-flex items-center justify-center gap-1.5 rounded-lg text-sm transition-colors text-center text-gray-600 font-medium hover:text-gray-900 aria-[selected=true]:bg-white aria-[selected=true]:text-gray-900 aria-[selected=true]:font-semibold aria-[selected=true]:shadow-xs">
                <span>{{ $label }}</span>
                <span data-subtab-count="{{ $key }}"
                      @if($count <= 0) hidden @endif
                      class="text-xs tabular-nums text-gray-400 group-aria-[selected=true]:text-gray-500 group-aria-[selected=true]:font-medium">{{ $count }}</span>
            </a>
        @endforeach
    </div>

    {{-- Dynamic Sub-tab Panel (only this section skeletons/swaps when switching Aktif/Selesai/Batal or paginating/searching) --}}
    <div data-subtab-panel="bookings"
         data-current-subtab="{{ $tab }}"
         aria-live="polite"
         aria-busy="false"
         class="space-y-4">
        @include('member.partials.bookings-list')
    </div>

    <template data-subtab-skeleton="bookings">
        <span class="sr-only">Memuat daftar booking...</span>
        @include('member.skeletons.bookings-list')
    </template>
</div>
