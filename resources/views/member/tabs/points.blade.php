@php
    $loyaltyService = app(\App\Services\LoyaltyPointService::class);
    $loyaltyRules = $loyaltyRules ?? $loyaltyService->getRules();
    $loyaltyEnabled = (bool) ($loyaltyRules['enabled'] ?? true);
    $earnRatePercent = (int) ($loyaltyRules['earn_rate_percent'] ?? 5);
    $minRedeem = max(1, (int) ($loyaltyRules['min_redeem'] ?? 5000));
    $maxPercent = (int) ($loyaltyRules['max_redemption_percent'] ?? 20);
    $expiryMonths = (int) ($loyaltyRules['expiry_months'] ?? 18);
    $pointValue = max(1, (int) ($pointValue ?? ($loyaltyRules['point_value'] ?? 1)));
    $hasAnyHistory = ($filterCounts['all'] ?? 0) > 0;
    $redeemProgressPercent = min(100, (int) round(($balance / $minRedeem) * 100));
    $pointsNeeded = max(0, $minRedeem - $balance);
    $expiringLots = $expiringLots ?? collect();
    $sampleAmounts = [100000, 150000, 200000];
@endphp

<div class="space-y-5">
    <x-page-header
        variant="member"
        title="Poin Saya"
        subtitle="Kumpulkan poin dari setiap kunjungan untuk potongan menginap berikutnya."
        :breadcrumbs="[
            ['label' => 'Ringkasan', 'url' => route('member.dashboard')],
            ['label' => 'Poin Saya'],
        ]"
    />

    {{-- Saldo Poin Card (stays static when switching Semua / Masuk / Terpakai) --}}
    <section class="bg-forest-900 rounded-xl p-5 sm:p-6 text-white space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="min-w-0">
                <p class="text-xs font-medium text-sand-200">Saldo Poin Aktif</p>
                <div class="flex items-baseline gap-2 mt-1">
                    <p class="font-display text-3xl sm:text-4xl font-semibold tracking-tight text-white tabular-nums">{{ number_format($balance, 0, ',', '.') }}</p>
                    <span class="text-sand-200 text-sm">poin</span>
                </div>
                <p class="mt-1.5 text-sand-200 text-sm">
                    Setara <strong class="text-white font-semibold tabular-nums">Rp{{ number_format($balance * $pointValue, 0, ',', '.') }}</strong>
                </p>
            </div>

            <div class="shrink-0">
                <a href="{{ route('home') }}#cari-kamar"
                   class="inline-flex items-center justify-center w-full sm:w-auto min-h-[44px] px-4 py-2.5 bg-white text-forest-950 rounded-lg text-sm font-semibold hover:bg-sand-100 active:scale-[0.98] transition">
                    Gunakan Saat Booking
                </a>
            </div>
        </div>

        {{-- Minimum Redemption Progress --}}
        <div class="pt-3.5 border-t border-white/10">
            @if(! $loyaltyEnabled)
                <p class="text-xs text-sand-200">
                    Penukaran poin sedang ditutup sementara. Saldo Anda tetap aman.
                </p>
            @elseif($pointsNeeded > 0)
                <div class="flex items-center justify-between gap-3 text-xs text-sand-200 mb-2">
                    <span class="tabular-nums">{{ number_format($balance, 0, ',', '.') }} dari {{ number_format($minRedeem, 0, ',', '.') }} poin untuk mulai ditukar</span>
                    <span class="text-white font-medium tabular-nums shrink-0">Kurang {{ number_format($pointsNeeded, 0, ',', '.') }} poin</span>
                </div>
                <div class="h-1.5 w-full rounded-full bg-white/15 overflow-hidden" role="progressbar" aria-valuenow="{{ $balance }}" aria-valuemin="0" aria-valuemax="{{ $minRedeem }}" aria-label="Progres penukaran minimum poin">
                    <div class="h-full rounded-full bg-sand-200 transition-all duration-300" style="width: {{ $redeemProgressPercent }}%"></div>
                </div>
            @else
                <p class="text-xs text-sand-200">
                    Siap ditukar saat memesan kamar.
                </p>
            @endif
        </div>
    </section>

    {{-- Masa Berlaku Lot Poin (only shown when active expiring lots exist) --}}
    @if($expiringLots->isNotEmpty())
        <x-member-section
            title="Masa Berlaku Poin"
            subtitle="Poin dengan batas waktu terdekat digunakan lebih dulu.">
            @foreach($expiringLots as $lot)
                <div class="px-4 py-3 sm:px-5 flex items-center justify-between gap-3 text-sm">
                    <span class="font-semibold text-gray-900 tabular-nums">{{ number_format($lot['points'], 0, ',', '.') }} poin</span>
                    <span class="text-xs text-right tabular-nums {{ $lot['is_soon'] ? 'font-medium text-amber-800' : 'text-gray-500' }}">
                        Berakhir {{ $lot['expires_at']->translatedFormat('d M Y') }}
                        @if($lot['is_soon'])
                            <span>&middot; {{ $lot['days_left'] === 0 ? 'hari ini' : $lot['days_left'] . ' hari lagi' }}</span>
                        @endif
                    </span>
                </div>
            @endforeach
        </x-member-section>
    @endif

    {{-- Riwayat Transaksi Poin --}}
    <div class="space-y-3">
        @if($hasAnyHistory)
            <div class="bg-gray-200/70 p-1 rounded-xl grid grid-cols-3 gap-1" role="tablist" aria-label="Filter riwayat poin">
                @foreach([
                    'all' => 'Semua',
                    'in' => 'Masuk',
                    'out' => 'Terpakai',
                ] as $key => $label)
                    @php
                        $active = $filter === $key;
                        $count = (int) ($filterCounts[$key] ?? 0);
                    @endphp
                    <a href="{{ route('member.points.index', $key === 'all' ? [] : ['filter' => $key]) }}"
                       role="tab"
                       data-subtab-link="points"
                       data-subtab-key="{{ $key }}"
                       aria-selected="{{ $active ? 'true' : 'false' }}"
                       class="group min-h-[40px] px-2 inline-flex items-center justify-center gap-1.5 rounded-lg text-sm transition-colors text-center text-gray-600 font-medium hover:text-gray-900 aria-[selected=true]:bg-white aria-[selected=true]:text-gray-900 aria-[selected=true]:font-semibold aria-[selected=true]:shadow-xs">
                        <span>{{ $label }}</span>
                        <span data-subtab-count="{{ $key }}"
                              @if($count <= 0) hidden @endif
                              class="text-xs tabular-nums text-gray-400 group-aria-[selected=true]:text-gray-500 group-aria-[selected=true]:font-medium">{{ $count }}</span>
                    </a>
                @endforeach
            </div>
        @endif

        {{-- Dynamic Sub-tab Panel (only this list skeletons/swaps when switching Semua/Masuk/Terpakai or paginating) --}}
        <div data-subtab-panel="points"
             data-current-subtab="{{ $filter }}"
             aria-live="polite"
             aria-busy="false"
             class="space-y-3">
            @include('member.partials.points-list')
        </div>

        <template data-subtab-skeleton="points">
            <span class="sr-only">Memuat riwayat transaksi poin...</span>
            @include('member.skeletons.points-list')
        </template>
    </div>

    {{-- Ketentuan Poin (Collapsible; stays static below ledger) --}}
    <x-member-section title="Ketentuan Poin">
        <details class="group">
            <summary class="px-4 py-3.5 sm:px-5 min-h-[48px] flex items-center justify-between gap-3 cursor-pointer list-none select-none hover:bg-gray-50/70 transition-colors">
                <span class="text-sm font-medium text-gray-900">Cara mendapatkan poin</span>
                <svg class="w-4 h-4 text-gray-400 transition-transform duration-150 group-open:rotate-180 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            </summary>
            <div class="px-4 pb-4 sm:px-5 space-y-3 text-sm text-gray-600">
                <ul class="space-y-1.5 list-disc pl-4">
                    <li>Dapat poin <strong class="text-gray-900 font-medium">{{ $earnRatePercent }}%</strong> dari total pembayaran setelah selesai menginap.</li>
                    <li>Poin masuk otomatis dan berlaku selama <strong class="text-gray-900 font-medium">{{ $expiryMonths }} bulan</strong>.</li>
                </ul>
                @if($earnRatePercent > 0)
                <div class="bg-sand-50 border border-sand-200/80 rounded-lg px-3.5 py-2.5 text-xs space-y-1">
                    @foreach($sampleAmounts as $sampleAmount)
                        @php $samplePoints = (int) floor(($sampleAmount * $earnRatePercent) / 100); @endphp
                        <div class="flex justify-between gap-2">
                            <span class="text-gray-600">Transaksi Rp{{ number_format($sampleAmount, 0, ',', '.') }}</span>
                            <span class="font-semibold text-primary-700 tabular-nums">+{{ number_format($samplePoints, 0, ',', '.') }} poin</span>
                        </div>
                    @endforeach
                </div>
                @endif
            </div>
        </details>

        <details class="group">
            <summary class="px-4 py-3.5 sm:px-5 min-h-[48px] flex items-center justify-between gap-3 cursor-pointer list-none select-none hover:bg-gray-50/70 transition-colors">
                <span class="text-sm font-medium text-gray-900">Ketentuan penukaran poin</span>
                <svg class="w-4 h-4 text-gray-400 transition-transform duration-150 group-open:rotate-180 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            </summary>
            <div class="px-4 pb-4 sm:px-5 space-y-3 text-sm text-gray-600">
                <ul class="space-y-1.5 list-disc pl-4">
                    <li>Nilai poin <strong class="text-gray-900 font-medium">setara Rupiah</strong>.</li>
                    <li>Minimal penukaran <strong class="text-gray-900 font-medium">{{ number_format($minRedeem, 0, ',', '.') }} poin</strong>.</li>
                    <li>Maksimal potongan <strong class="text-gray-900 font-medium">{{ $maxPercent }}%</strong> dari harga kamar, tidak digabung kode promo.</li>
                </ul>
                <div class="bg-sand-50 border border-sand-200/80 rounded-lg px-3.5 py-2.5 text-xs space-y-1">
                    <div class="flex justify-between gap-2">
                        <span class="text-gray-600">{{ number_format($minRedeem, 0, ',', '.') }} poin</span>
                        <span class="font-semibold text-gray-900 tabular-nums">Potongan Rp{{ number_format($minRedeem * $pointValue, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-gray-600">{{ number_format($minRedeem * 3, 0, ',', '.') }} poin</span>
                        <span class="font-semibold text-gray-900 tabular-nums">Potongan Rp{{ number_format($minRedeem * 3 * $pointValue, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </details>
    </x-member-section>
</div>
