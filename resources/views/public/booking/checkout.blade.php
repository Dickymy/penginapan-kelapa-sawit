@extends('layouts.public')

@section('footer_class', 'pb-24 lg:pb-0')
@section('scroll_top_bottom', 'hidden lg:flex lg:bottom-8')

@section('title', 'Checkout & Ringkasan Booking — Penginapan Kelapa Sawit')

@section('content')
@php
    $checkInLabel = \App\Support\StayTimes::checkInLabel();
    $checkOutLabel = \App\Support\StayTimes::checkOutLabel();
    $checkInPhrase = \App\Support\StayTimes::checkInPhrase();
    $checkOutPhrase = \App\Support\StayTimes::checkOutPhrase();
    $loyaltyService = app(\App\Services\LoyaltyPointService::class);
    $loyaltyRules = $loyaltyRules ?? $loyaltyService->getRules();
    $loyaltyEnabled = (bool) ($loyaltyRules['enabled'] ?? true);
    $pointValue = (int) ($loyaltyRules['point_value'] ?? 1);
    $earnRatePercent = (int) ($loyaltyRules['earn_rate_percent'] ?? 5);
    $minRedeemPoints = (int) ($loyaltyRules['min_redeem'] ?? 5000);
    $maxRedeemPercent = (int) ($loyaltyRules['max_redemption_percent'] ?? 20);
    $initialEstimatedPoints = $initialEstimatedPoints ?? $loyaltyService->estimateEarnPoints((int) ($quote['eligible_loyalty_amount'] ?? $quote['total_amount']));
@endphp
@php
    $oldAddons = old('addons', []);
    $oldAddonsById = [];
    if (is_array($oldAddons)) {
        foreach ($oldAddons as $oldAddonRow) {
            if (is_array($oldAddonRow) && ! empty($oldAddonRow['addon_id'])) {
                $oldAddonsById[(int) $oldAddonRow['addon_id']] = max(1, min(20, (int) ($oldAddonRow['quantity'] ?? 1)));
            }
        }
    }
    $spendablePointBalance = $spendablePointBalance ?? ($user ? $loyaltyService->getSpendableBalance($user) : 0);
@endphp

<div class="bg-[#f7f6f2] min-h-screen"
     x-data="{
         baseSubtotal: {{ (int) $quote['subtotal'] }},
         baseTotal: {{ (int) $quote['total_amount'] }},
         addonTotal: 0,
         usePoints: {{ old('use_points') ? 'true' : 'false' }},
         showPolicyError: false,
         mobileSummaryOpen: false,
         promoInput: @js((string) old('promo_code', '')),
         promoCode: @js((string) old('promo_code', '')),
         promoDiscount: 0,
         promoDetails: null,
         promoLoading: false,
         promoError: '',
         promoSuccess: '',
         showOtherPromos: false,
         loyaltyEnabled: {{ $loyaltyEnabled ? 'true' : 'false' }},
         pointBalance: {{ (int) $spendablePointBalance }},
         pointValue: {{ $pointValue }},
         earnRatePercent: {{ $earnRatePercent }},
         minRedeem: {{ $minRedeemPoints }},
         maxRedeemPercent: {{ $maxRedeemPercent }},

         get maxPointsByRoomCap() {
             if (!this.loyaltyEnabled || this.pointValue <= 0) return 0;
             let maxAllowed = Math.floor(this.baseSubtotal * (this.maxRedeemPercent / 100));
             let remaining = Math.max(0, this.baseSubtotal + this.addonTotal);
             return Math.floor(Math.min(maxAllowed, remaining) / this.pointValue);
         },
         get usablePoints() {
             if (!this.loyaltyEnabled) return 0;
             let candidate = Math.min(this.pointBalance, this.maxPointsByRoomCap);
             return candidate >= this.minRedeem ? candidate : 0;
         },
         get canUsePoints() {
             return this.loyaltyEnabled && this.usablePoints >= this.minRedeem;
         },
         get pointsUsed() {
             if (!this.usePoints || !this.canUsePoints || this.promoDiscount > 0) return 0;
             return this.usablePoints;
         },
         get discountedSubtotal() {
             return Math.max(0, this.baseSubtotal - this.promoDiscount);
         },
         get maxPointDiscount() {
             return this.pointsUsed * this.pointValue;
         },
         get pointDiscount() {
             return this.maxPointDiscount;
         },
         get totalSavings() {
             return this.promoDiscount + this.pointDiscount;
         },
         get finalTotal() {
             return Math.max(0, this.baseSubtotal + this.addonTotal - this.promoDiscount - this.pointDiscount);
         },
         get estimatedPoints() {
             if (!this.loyaltyEnabled || this.earnRatePercent <= 0) return 0;
             return Math.floor((this.finalTotal * this.earnRatePercent) / 100);
         },
         async applyPromo(codeToApply = null) {
             const code = (codeToApply !== null ? codeToApply : this.promoInput).trim().toUpperCase();
             if (!code) {
                 this.promoError = 'Silakan masukkan kode promo terlebih dahulu.';
                 this.promoSuccess = '';
                 return;
             }
             this.promoLoading = true;
             this.promoError = '';
             this.promoSuccess = '';

             try {
                 const csrf = document.querySelector('meta[name=\'csrf-token\']')?.getAttribute('content');
                 const res = await fetch('{{ route('booking.apply-promo') }}', {
                     method: 'POST',
                     headers: {
                         'Content-Type': 'application/json',
                         'Accept': 'application/json',
                         'X-CSRF-TOKEN': csrf || ''
                     },
                     body: JSON.stringify({
                         promo_code: code,
                         room_type_id: {{ $roomType->id }},
                         check_in: '{{ $checkIn->format('Y-m-d') }}',
                         check_out: '{{ $checkOut->format('Y-m-d') }}'
                     })
                 });
                 const data = await res.json();
                 if (res.ok && data.success) {
                     this.promoCode = data.code;
                     this.promoInput = data.code;
                     this.promoDiscount = data.discount;
                     this.promoDetails = data;
                     this.promoSuccess = data.message;
                     this.promoError = '';
                     this.showOtherPromos = false;
                     if (this.usePoints) {
                         this.usePoints = false;
                     }
                 } else {
                     this.promoError = data.message || 'Kode promo tidak valid atau belum memenuhi ketentuan.';
                     this.promoSuccess = '';
                     this.promoDiscount = 0;
                     this.promoCode = '';
                     this.promoDetails = null;
                 }
             } catch (err) {
                 console.error('Error applying promo:', err);
                 this.promoError = 'Gagal memeriksa kode promo. Periksa koneksi internet Anda.';
             } finally {
                 this.promoLoading = false;
             }
         },
         removePromo() {
             this.promoCode = '';
             this.promoInput = '';
             this.promoDiscount = 0;
             this.promoDetails = null;
             this.promoError = '';
             this.promoSuccess = '';
             this.showOtherPromos = false;
         },
         togglePoints() {
             if (this.usePoints && this.promoCode) {
                 this.removePromo();
             }
         },
         updateAddonTotal() {
             let total = 0;
             document.querySelectorAll('.addon-item').forEach(item => {
                 if (item.querySelector('.addon-checkbox').checked) {
                     let price = parseInt(item.dataset.price);
                     let qty = parseInt(item.querySelector('.addon-qty').value) || 1;
                     total += price * qty;
                 }
             });
             this.addonTotal = total;
         },
         formatPrice(val) {
             return new Intl.NumberFormat('id-ID').format(Math.max(0, Math.round(val)));
         }
     }"
     x-init="
         $store.checkoutForm.submitting = false;
         $nextTick(() => updateAddonTotal());
         if (promoCode) {
             applyPromo(promoCode);
         }
     "
     @pageshow.window="$store.checkoutForm.submitting = false; $nextTick(() => updateAddonTotal())"
     x-effect="
         if (mobileSummaryOpen) {
             document.documentElement.classList.add('overflow-hidden');
             document.body.classList.add('overflow-hidden', 'touch-none');
         } else {
             document.documentElement.classList.remove('overflow-hidden');
             document.body.classList.remove('overflow-hidden', 'touch-none');
         }
     "
     @keydown.escape.window="mobileSummaryOpen = false">

    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 sm:pt-7 pb-28 lg:pb-16">

        {{-- Top Navigation & Quiet Step Indicator --}}
        <div class="flex items-center justify-between gap-4 mb-4 sm:mb-6">
            <a href="{{ route('availability.search', ['check_in' => $checkIn->format('Y-m-d'), 'check_out' => $checkOut->format('Y-m-d'), 'guest_count' => $guestCount]) }}"
               class="inline-flex items-center gap-1.5 min-h-[44px] -ml-1 px-1 text-sm font-medium text-stone-600 hover:text-stone-900 transition-colors">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
                <span>Ubah tanggal / tamu</span>
            </a>

            <nav aria-label="Tahapan Pemesanan" class="shrink-0">
                <span class="sm:hidden text-xs font-medium text-stone-500">Langkah 2 dari 4</span>
                <ol class="hidden sm:flex items-center gap-2 text-xs text-stone-400">
                    <li class="text-stone-600">Pilih Kamar</li>
                    <li aria-hidden="true">/</li>
                    <li class="text-stone-900 font-semibold" aria-current="step">Data &amp; Ringkasan</li>
                    <li aria-hidden="true">/</li>
                    <li>Konfirmasi</li>
                    <li aria-hidden="true">/</li>
                    <li>Pembayaran</li>
                </ol>
            </nav>
        </div>

        {{-- Page Title --}}
        <header class="mb-5 sm:mb-7">
            <h1 class="font-display text-2xl sm:text-[30px] font-semibold text-stone-900 tracking-[-0.02em] leading-tight">
                Checkout Pesanan
            </h1>
            <p class="text-sm text-stone-600 mt-1">
                Lengkapi data tamu dan periksa rincian sebelum lanjut ke pembayaran.
            </p>
        </header>

        {{-- Validation Errors --}}
        @if($errors->any())
            <x-alert type="error" title="Mohon periksa kembali data berikut:" class="mb-5">
                <ul class="list-disc list-inside space-y-1 mt-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        {{-- Main Grid: 2 Columns Form + 1 Column Sticky Receipt --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-8 items-start">

            {{-- Left Column --}}
            <div class="lg:col-span-7 xl:col-span-8 space-y-4 sm:space-y-5">

                {{-- Mobile Compact Room Strip (No duplicate total price — bottom bar owns live total) --}}
                <div class="lg:hidden bg-white rounded-2xl border border-stone-200/80 p-3.5 flex items-center gap-3.5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
                    @if($roomType->cover_image)
                        <img src="{{ $roomType->cover_image->thumb_url ?? $roomType->cover_image->url }}"
                             alt="{{ $roomType->name }}"
                             class="w-14 h-14 rounded-xl object-cover shrink-0 bg-stone-100">
                    @else
                        <div class="w-14 h-14 rounded-xl bg-stone-100 flex items-center justify-center text-stone-400 shrink-0">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        </div>
                    @endif

                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold text-stone-900 truncate">{{ $roomType->name }}</p>
                        <p class="text-xs text-stone-500 mt-0.5 truncate">
                            {{ $checkIn->translatedFormat('d M') }} &ndash; {{ $checkOut->translatedFormat('d M Y') }} &middot; {{ $quote['nights'] }} Malam &middot; {{ $guestCount }} Tamu
                        </p>
                    </div>

                    <button type="button"
                            @click.stop="mobileSummaryOpen = true"
                            class="shrink-0 inline-flex items-center gap-1 min-h-[44px] pl-2.5 pr-1 text-xs font-semibold text-primary-700 hover:text-primary-800 active:opacity-70 transition cursor-pointer">
                        <span>Rincian</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </button>
                </div>

                <form action="{{ route('booking.store') }}" method="POST" id="checkout-form" class="space-y-4 sm:space-y-5"
                      @submit.prevent="
                          if ($store.checkoutForm.submitting) return;
                          if (!document.getElementById('policy_accepted').checked) {
                              showPolicyError = true;
                              document.getElementById('policy_container').scrollIntoView({behavior: 'smooth', block: 'center'});
                              return;
                          }
                          $store.checkoutForm.submitting = true;
                          window.pksSubmit($el);
                      ">
                    @csrf

                    {{-- Hidden Form Fields --}}
                    <input type="hidden" name="room_type_id" value="{{ $roomType->id }}">
                    <input type="hidden" name="check_in" value="{{ $checkIn->format('Y-m-d') }}">
                    <input type="hidden" name="check_out" value="{{ $checkOut->format('Y-m-d') }}">
                    <input type="hidden" name="guest_count" value="{{ $guestCount }}">
                    <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
                    <input type="hidden" name="promo_code" :value="promoCode">

                    {{-- 1. Data Pemesan / Tamu --}}
                    <section class="bg-white rounded-2xl border border-stone-200/80 p-5 sm:p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
                        <div class="mb-4">
                            <h2 class="text-base sm:text-[17px] font-semibold text-stone-900 tracking-[-0.01em]">
                                Data Pemesan / Tamu
                            </h2>
                            <p class="text-xs text-stone-500 mt-0.5">
                                Bukti reservasi dan invoice dikirim ke kontak ini.
                            </p>
                        </div>

                        @guest
                            <div class="mb-5 flex items-center justify-between gap-3 rounded-xl bg-[#f7f6f2] border border-stone-200/70 px-3.5 py-2.5">
                                <p class="text-xs text-stone-600 leading-snug min-w-0">
                                    Tidak perlu akun untuk memesan. Sudah jadi member?
                                </p>
                                <a href="{{ route('login', ['redirect' => request()->getRequestUri()]) }}"
                                   class="shrink-0 inline-flex items-center gap-0.5 min-h-[36px] px-2 text-xs font-semibold text-primary-700 hover:text-primary-800 whitespace-nowrap transition-colors">
                                    <span>Masuk</span>
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                    </svg>
                                </a>
                            </div>
                        @else
                            <div class="mb-5 flex items-center gap-2 text-xs text-stone-600 pb-3.5 border-b border-stone-100">
                                <svg class="w-4 h-4 text-primary-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                                <span>Data terisi otomatis dari akun member <strong class="font-semibold text-stone-900">{{ $user->name }}</strong>.</span>
                            </div>
                        @endguest

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="md:col-span-2">
                                <label for="guest_name" class="block text-[13px] font-medium text-stone-700 mb-1.5">
                                    Nama Lengkap <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="guest_name" id="guest_name"
                                       value="{{ old('guest_name', $user->name ?? '') }}"
                                       placeholder="Nama lengkap tamu"
                                       required
                                       autocomplete="name"
                                       enterkeyhint="next"
                                       class="w-full min-h-[46px] rounded-xl border-stone-300 bg-white text-stone-900 focus:border-primary-600 focus:ring-1 focus:ring-primary-600 text-base sm:text-sm transition py-2.5 px-3.5 placeholder:text-stone-400">
                                <x-form-error field="guest_name" />
                            </div>

                            <div>
                                <label for="guest_email" class="block text-[13px] font-medium text-stone-700 mb-1.5">
                                    Alamat Email <span class="text-red-500">*</span>
                                </label>
                                <input type="email" name="guest_email" id="guest_email"
                                       value="{{ old('guest_email', $user->email ?? '') }}"
                                       placeholder="nama@email.com"
                                       required
                                       autocomplete="email"
                                       autocorrect="off"
                                       autocapitalize="none"
                                       spellcheck="false"
                                       enterkeyhint="next"
                                       class="w-full min-h-[46px] rounded-xl border-stone-300 bg-white text-stone-900 focus:border-primary-600 focus:ring-1 focus:ring-primary-600 text-base sm:text-sm transition py-2.5 px-3.5 placeholder:text-stone-400">
                                <p class="text-xs text-stone-500 mt-1.5">Invoice dikirim ke email ini.</p>
                                <x-form-error field="guest_email" />
                            </div>

                            <div>
                                <label for="guest_whatsapp" class="block text-[13px] font-medium text-stone-700 mb-1.5">
                                    Nomor WhatsApp Aktif <span class="text-red-500">*</span>
                                </label>
                                <input type="tel" name="guest_whatsapp" id="guest_whatsapp"
                                       value="{{ old('guest_whatsapp', $user->whatsapp ?? '') }}"
                                       placeholder="08xxxxxxxxxx"
                                       required
                                       autocomplete="tel"
                                       inputmode="tel"
                                       enterkeyhint="next"
                                       class="w-full min-h-[46px] rounded-xl border-stone-300 bg-white text-stone-900 focus:border-primary-600 focus:ring-1 focus:ring-primary-600 text-base sm:text-sm transition py-2.5 px-3.5 placeholder:text-stone-400">
                                <x-form-error field="guest_whatsapp" />
                            </div>
                        </div>
                    </section>

                    {{-- 2. Voucher & Kode Promo --}}
                    <section class="bg-white rounded-2xl border border-stone-200/80 p-5 sm:p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
                        <div class="flex items-baseline justify-between gap-2 mb-3.5">
                            <h2 class="text-base sm:text-[17px] font-semibold text-stone-900 tracking-[-0.01em]">
                                Voucher &amp; Kode Promo
                            </h2>
                            <span x-show="!promoCode || promoDiscount === 0" class="text-xs text-stone-400">Opsional</span>
                            <span x-show="promoCode && promoDiscount > 0" x-cloak class="text-xs font-medium text-primary-700">Terpasang</span>
                        </div>

                        {{-- Applied Voucher Ticket (Single clean hospitality voucher — zero duplication) --}}
                        <div x-show="promoCode && promoDiscount > 0"
                             x-cloak
                             class="rounded-xl border border-stone-200 border-l-[3.5px] border-l-primary-600 bg-white overflow-hidden">
                            <div class="px-4 py-3.5 flex items-start justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-semibold text-stone-900 leading-snug truncate"
                                       x-text="promoDetails?.name || 'Promo Diterapkan'"></p>
                                    <p class="mt-1 flex items-center gap-1.5 text-xs text-stone-500">
                                        <span class="font-mono font-semibold text-stone-700 tracking-wide" x-text="promoCode"></span>
                                        <span aria-hidden="true">&middot;</span>
                                        <span>Potongan aktif</span>
                                    </p>
                                </div>
                                <div class="shrink-0 text-right tabular-nums">
                                    <p class="text-[15px] font-bold text-primary-700 leading-snug">
                                        -Rp<span x-text="formatPrice(promoDiscount)"></span>
                                    </p>
                                </div>
                            </div>

                            <div class="border-t border-dashed border-stone-200 bg-[#faf9f6] px-4 py-2 flex items-center justify-between gap-3">
                                @if(isset($activePromos) && $activePromos->count() > 1)
                                    <button type="button"
                                            @click="showOtherPromos = !showOtherPromos"
                                            class="inline-flex items-center gap-1 min-h-[36px] text-xs font-medium text-stone-600 hover:text-stone-900 transition-colors cursor-pointer">
                                        <span x-text="showOtherPromos ? 'Sembunyikan promo lain' : 'Ganti promo'">Ganti promo</span>
                                        <svg class="w-3.5 h-3.5 transition-transform duration-150"
                                             :class="showOtherPromos ? 'rotate-180' : ''"
                                             fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </button>
                                @elseif(isset($activePromos) && $activePromos->count() === 1)
                                    <button type="button"
                                            x-show="promoCode !== @js($activePromos->first()->code)"
                                            x-cloak
                                            @click="showOtherPromos = !showOtherPromos"
                                            class="inline-flex items-center gap-1 min-h-[36px] text-xs font-medium text-stone-600 hover:text-stone-900 transition-colors cursor-pointer">
                                        <span x-text="showOtherPromos ? 'Sembunyikan promo lain' : 'Ganti promo'">Ganti promo</span>
                                    </button>
                                    <span x-show="promoCode === @js($activePromos->first()->code)" class="text-xs text-stone-500">
                                        Otomatis memotong total tagihan
                                    </span>
                                @else
                                    <span class="text-xs text-stone-500">Otomatis memotong total tagihan</span>
                                @endif

                                <button type="button"
                                        @click="removePromo()"
                                        class="shrink-0 inline-flex items-center min-h-[36px] px-1 text-xs font-semibold text-stone-600 hover:text-red-600 active:text-red-700 transition-colors cursor-pointer">
                                    Hapus
                                </button>
                            </div>
                        </div>

                        {{-- Manual Promo Input (Compact inline bar on mobile & desktop) --}}
                        <div x-show="!promoCode || promoDiscount === 0" class="space-y-2.5">
                            <div class="flex items-stretch gap-2">
                                <input type="text"
                                       x-model="promoInput"
                                       @keydown.enter.prevent="applyPromo()"
                                       aria-label="Kode Promo"
                                       autocorrect="off"
                                       autocapitalize="characters"
                                       spellcheck="false"
                                       placeholder="Masukkan kode promo"
                                       class="flex-1 min-w-0 min-h-[46px] rounded-xl border-stone-300 bg-white text-stone-900 uppercase font-mono text-base sm:text-sm tracking-wide placeholder:normal-case placeholder:font-sans placeholder:tracking-normal placeholder:text-stone-400 focus:border-primary-600 focus:ring-1 focus:ring-primary-600 px-3.5 py-2.5 transition">
                                <button type="button"
                                        @click="applyPromo()"
                                        :disabled="promoLoading || !promoInput.trim()"
                                        class="shrink-0 min-h-[46px] px-4 sm:px-5 rounded-xl text-sm font-semibold transition flex items-center justify-center gap-1.5 cursor-pointer"
                                        :class="(promoLoading || !promoInput.trim()) ? 'bg-stone-100 text-stone-400 cursor-not-allowed' : 'bg-stone-900 text-white hover:bg-stone-800 active:scale-[0.98]'">
                                    <svg x-show="promoLoading" x-cloak class="animate-spin h-4 w-4" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"/>
                                    </svg>
                                    <span x-show="!promoLoading">Terapkan</span>
                                    <span x-show="promoLoading" x-cloak>Cek...</span>
                                </button>
                            </div>

                            <div x-show="promoError"
                                 x-cloak
                                 x-transition
                                 role="status"
                                 aria-live="polite"
                                 class="text-xs text-red-600 flex items-start gap-1.5 pt-0.5">
                                <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <span x-text="promoError"></span>
                            </div>
                        </div>

                        {{-- Available Promos (Hidden when a promo is already applied unless switching) --}}
                        @if(isset($activePromos) && $activePromos->isNotEmpty())
                            <div x-show="(!promoCode || promoDiscount === 0) || showOtherPromos"
                                 class="mt-4 pt-4 border-t border-stone-100">
                                <p class="text-xs font-medium text-stone-500 mb-2.5"
                                   x-text="promoCode && promoDiscount > 0 ? 'Pilih promo lain' : 'Promo tersedia'">Promo tersedia</p>
                                <div class="grid grid-cols-1 {{ $activePromos->count() > 1 ? 'sm:grid-cols-2' : '' }} gap-2.5">
                                    @foreach($activePromos as $ap)
                                        <div x-show="promoCode !== @js($ap->code)"
                                             class="rounded-xl border border-stone-200/90 hover:border-stone-300 bg-white p-3.5 transition-colors flex items-center justify-between gap-3">
                                            <div class="min-w-0 flex-1">
                                                <p class="text-sm font-semibold text-stone-900 leading-snug">
                                                    @if($ap->type->value === 'percentage')
                                                        Diskon {{ $ap->value }}%
                                                    @else
                                                        Potongan Rp{{ number_format($ap->value, 0, ',', '.') }}
                                                    @endif
                                                </p>
                                                <p class="text-xs text-stone-600 mt-0.5 truncate" title="{{ $ap->name }}">{{ $ap->name }}</p>
                                                <p class="mt-1.5 flex items-center gap-1.5 text-xs text-stone-500 flex-wrap">
                                                    <span class="font-mono text-[11px] font-medium text-stone-600 bg-stone-100 px-1.5 py-0.5 rounded tracking-wide">{{ $ap->code }}</span>
                                                    @if($ap->minimum_booking_amount > 0)
                                                        <span>Min. Rp{{ number_format($ap->minimum_booking_amount, 0, ',', '.') }}</span>
                                                    @endif
                                                </p>
                                            </div>

                                            <button type="button"
                                                    @click="applyPromo(@js($ap->code))"
                                                    :disabled="promoLoading"
                                                    class="shrink-0 min-h-[38px] px-3.5 py-1.5 rounded-lg border border-stone-300 bg-white text-stone-800 hover:border-stone-900 hover:bg-stone-900 hover:text-white active:scale-[0.98] text-xs font-semibold transition cursor-pointer disabled:opacity-50">
                                                Pakai
                                            </button>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </section>

                    {{-- 3. Layanan Tambahan (Add-ons) --}}
                    @if(isset($addons) && $addons->isNotEmpty())
                        <section class="bg-white rounded-2xl border border-stone-200/80 p-5 sm:p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
                            <div class="flex items-baseline justify-between gap-2 mb-3.5">
                                <h2 class="text-base sm:text-[17px] font-semibold text-stone-900 tracking-[-0.01em]">
                                    Layanan Tambahan
                                </h2>
                                <span class="text-xs text-stone-400">Opsional</span>
                            </div>

                            @if($guestCount > $roomType->capacity)
                                <div class="mb-4 rounded-xl bg-amber-50/70 border border-amber-200/80 px-3.5 py-3">
                                    <p class="text-xs font-semibold text-amber-950">Rekomendasi Penambahan Kasur (Extra Bed)</p>
                                    <p class="text-xs text-amber-900/90 mt-0.5 leading-relaxed">
                                        Anda memesan untuk <strong>{{ $guestCount }} tamu</strong>, melebihi kapasitas standar <strong>{{ $roomType->name }}</strong> ({{ $roomType->capacity }} tamu). Centang <strong>Extra Bed</strong> di bawah agar istirahat tetap nyaman.
                                    </p>
                                </div>
                            @endif

                            <div class="divide-y divide-stone-100">
                                @foreach($addons as $index => $addon)
                                    @php
                                        $isRecommendedExtraBed = $guestCount > $roomType->capacity && $addon->isExtraBed();
                                        $wasSelected = array_key_exists((int) $addon->id, $oldAddonsById);
                                        $initialQty = $oldAddonsById[(int) $addon->id] ?? 1;
                                    @endphp
                                    <div class="addon-item flex flex-col sm:flex-row sm:items-center justify-between gap-3 {{ $isRecommendedExtraBed ? 'my-1 rounded-xl bg-amber-50/40 border border-amber-200/80 px-3.5 py-3' : 'py-3 first:pt-1 last:pb-0' }}"
                                         data-price="{{ $addon->price }}"
                                         x-data="{ selected: {{ $wasSelected ? 'true' : 'false' }}, qty: {{ $initialQty }} }">
                                        <label for="addon-{{ $index }}" class="flex items-start gap-3 cursor-pointer flex-1 min-w-0">
                                            <input type="checkbox" id="addon-{{ $index }}" name="addons[{{ $index }}][addon_id]" value="{{ $addon->id }}"
                                                   x-model="selected"
                                                   @change="$nextTick(() => updateAddonTotal())"
                                                   class="addon-checkbox mt-0.5 h-5 w-5 rounded border-stone-300 text-primary-600 focus:ring-primary-600 cursor-pointer shrink-0">
                                            <span class="min-w-0 flex-1">
                                                <span class="flex flex-wrap items-center gap-2">
                                                    <span class="text-sm font-medium text-stone-900">{{ $addon->name }}</span>
                                                    @if($isRecommendedExtraBed)
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold bg-amber-100 text-amber-900">
                                                            Disarankan
                                                        </span>
                                                    @endif
                                                </span>
                                                @if($addon->description)
                                                    <span class="block text-xs text-stone-500 mt-0.5 leading-relaxed">{{ $addon->description }}</span>
                                                @endif
                                                <span class="block text-xs font-semibold text-stone-800 mt-1 tabular-nums">
                                                    {{ $addon->formatted_price }}@if($addon->isQuantityBased()) <span class="text-stone-400 font-normal">/ unit</span>@endif
                                                </span>
                                            </span>
                                        </label>

                                        <div x-show="selected" x-cloak class="shrink-0 pl-8 sm:pl-0">
                                            @if($addon->isQuantityBased())
                                                <div class="inline-flex items-center gap-1 rounded-lg border border-stone-200 bg-stone-50 p-0.5">
                                                    <button type="button"
                                                            aria-label="Kurangi jumlah {{ $addon->name }}"
                                                            @click="if(qty > 1) { qty--; $nextTick(() => updateAddonTotal()); }"
                                                            class="w-9 h-9 rounded-md bg-white text-stone-700 flex items-center justify-center hover:bg-stone-100 active:bg-stone-200 font-semibold cursor-pointer">−</button>
                                                    <input type="number" name="addons[{{ $index }}][quantity]" x-model="qty" min="1" max="20" @input="$nextTick(() => updateAddonTotal())" :disabled="!selected" aria-label="Jumlah {{ $addon->name }}" class="addon-qty w-9 text-center border-0 bg-transparent p-0 text-sm font-semibold text-stone-900 tabular-nums" readonly>
                                                    <button type="button"
                                                            aria-label="Tambah jumlah {{ $addon->name }}"
                                                            @click="if(qty < 20) { qty++; $nextTick(() => updateAddonTotal()); }"
                                                            :disabled="qty >= 20"
                                                            class="w-9 h-9 rounded-md bg-white text-stone-700 flex items-center justify-center hover:bg-stone-100 active:bg-stone-200 font-semibold cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">+</button>
                                                </div>
                                            @else
                                                <input type="hidden" name="addons[{{ $index }}][quantity]" value="1" class="addon-qty" :disabled="!selected">
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </section>
                    @endif

                    {{-- 4. Poin Loyalitas --}}
                    @if($loyaltyEnabled)
                        @auth
                            <section x-show="pointBalance > 0" x-cloak class="bg-white rounded-2xl border border-stone-200/80 p-5 sm:p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
                                <label for="use_points" class="flex items-start justify-between gap-4 min-h-[44px]" :class="canUsePoints ? 'cursor-pointer' : 'opacity-70 cursor-not-allowed'">
                                    <div class="min-w-0 flex-1">
                                        <h2 class="text-base sm:text-[17px] font-semibold text-stone-900 tracking-[-0.01em]">Gunakan Poin Loyalitas</h2>
                                        <p class="text-xs sm:text-sm text-stone-600 mt-1 tabular-nums">
                                            Saldo <strong class="font-semibold text-stone-900" x-text="formatPrice(pointBalance) + ' poin'"></strong> &middot; Setara Rp<span x-text="formatPrice(pointBalance * pointValue)"></span>
                                        </p>
                                        <p x-show="canUsePoints && !usePoints" class="text-xs text-stone-500 mt-1">
                                            Bisa memotong hingga <strong class="text-stone-700 tabular-nums" x-text="'Rp' + formatPrice(usablePoints * pointValue)"></strong> (maks. {{ $maxRedeemPercent }}% tarif kamar, tidak digabung promo).
                                        </p>
                                        <p x-show="canUsePoints && usePoints" x-cloak class="text-xs font-semibold text-primary-700 mt-1 tabular-nums">
                                            Memakai <span x-text="formatPrice(pointsUsed)"></span> poin &middot; Potongan Rp<span x-text="formatPrice(pointDiscount)"></span>
                                        </p>
                                        <p x-show="!canUsePoints && pointBalance < minRedeem" x-cloak class="text-xs text-amber-700 mt-1 tabular-nums">
                                            Minimal <strong x-text="formatPrice(minRedeem)"></strong> poin untuk ditukar (kurang <span x-text="formatPrice(Math.max(0, minRedeem - pointBalance))"></span> poin).
                                        </p>
                                        <p x-show="!canUsePoints && pointBalance >= minRedeem" x-cloak class="text-xs text-amber-700 mt-1 tabular-nums">
                                            Batas potongan kamar ini belum mencapai minimal <span x-text="formatPrice(minRedeem)"></span> poin.
                                        </p>
                                    </div>
                                    <div class="flex items-center shrink-0 pt-0.5">
                                        <span class="relative inline-flex items-center">
                                            <input type="checkbox" name="use_points" id="use_points" value="1"
                                                   role="switch"
                                                   :aria-checked="usePoints ? 'true' : 'false'"
                                                   x-model="usePoints"
                                                   :disabled="!canUsePoints"
                                                   @change="togglePoints()"
                                                   class="sr-only peer">
                                            <span class="w-11 h-6 rounded-full bg-stone-200 transition-colors peer-focus-visible:ring-2 peer-focus-visible:ring-primary-600 peer-focus-visible:ring-offset-2 peer-checked:bg-primary-600 peer-disabled:opacity-50"></span>
                                            <span class="pointer-events-none absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow-xs transition-transform peer-checked:translate-x-5"></span>
                                        </span>
                                    </div>
                                </label>
                            </section>
                        @else
                            <a x-show="estimatedPoints > 0"
                               href="{{ route('login', ['redirect' => request()->getRequestUri()]) }}"
                               class="group flex items-center justify-between gap-3 bg-white rounded-2xl border border-stone-200/80 hover:border-stone-300 px-5 py-4 shadow-[0_1px_2px_rgba(15,23,42,0.03)] transition-colors">
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-semibold text-stone-900 tabular-nums">
                                        Dapat +<span class="text-primary-700" x-text="formatPrice(estimatedPoints)">{{ number_format($initialEstimatedPoints, 0, ',', '.') }}</span> poin dari pesanan ini
                                    </p>
                                    <p class="text-xs text-stone-500 mt-0.5">Masuk sebagai member agar poin bisa dipakai untuk potongan menginap berikutnya.</p>
                                </div>
                                <span class="shrink-0 inline-flex items-center gap-0.5 text-xs font-semibold text-primary-700 group-hover:text-primary-800 whitespace-nowrap">
                                    <span>Masuk</span>
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                    </svg>
                                </span>
                            </a>
                        @endauth
                    @endif

                    {{-- 5. Perkiraan Kedatangan & Catatan --}}
                    <section class="bg-white rounded-2xl border border-stone-200/80 p-5 sm:p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
                        <div class="flex items-baseline justify-between gap-2 mb-4">
                            <h2 class="text-base sm:text-[17px] font-semibold text-stone-900 tracking-[-0.01em]">
                                Informasi Tambahan
                            </h2>
                            <span class="text-xs text-stone-400">Opsional</span>
                        </div>

                        <div class="space-y-4">
                            <div>
                                <label for="arrival_estimate" class="block text-[13px] font-medium text-stone-700 mb-1.5">
                                    Perkiraan Jam Kedatangan (Check-in)
                                </label>
                                <select name="arrival_estimate" id="arrival_estimate"
                                        class="w-full min-h-[46px] rounded-xl border-stone-300 bg-white text-stone-900 text-base sm:text-sm focus:border-primary-600 focus:ring-1 focus:ring-primary-600 transition py-2.5 px-3.5">
                                    <option value="">Pilih perkiraan jam kedatangan</option>
                                    @foreach(\App\Support\ArrivalTimeSlots::generate() as $value => $label)
                                        <option value="{{ $value }}" {{ old('arrival_estimate') === $value ? 'selected' : '' }}>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-form-error field="arrival_estimate" />
                            </div>

                            <div>
                                <label for="special_request" class="block text-[13px] font-medium text-stone-700 mb-1.5">
                                    Permintaan Khusus
                                </label>
                                <textarea name="special_request" id="special_request" rows="2"
                                          placeholder="Misal: datang malam, minta bantal tambahan, atau catatan lain"
                                          class="w-full rounded-xl border-stone-300 bg-white text-stone-900 text-base sm:text-sm focus:border-primary-600 focus:ring-1 focus:ring-primary-600 transition py-2.5 px-3.5 placeholder:text-stone-400">{{ old('special_request') }}</textarea>
                                <x-form-error field="special_request" />
                            </div>
                        </div>
                    </section>

                    {{-- 6. Persetujuan Kebijakan --}}
                    <div id="policy_container"
                         class="bg-white rounded-2xl border border-stone-200/80 p-5 sm:p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03)] transition-all duration-200"
                         :class="{ 'ring-2 ring-red-500 border-red-300 bg-red-50/40': showPolicyError }">
                        <div class="flex items-start gap-3">
                            <input type="checkbox" name="policy_accepted" id="policy_accepted" value="1"
                                   {{ old('policy_accepted') ? 'checked' : '' }}
                                   @change="showPolicyError = false"
                                   class="mt-0.5 h-5 w-5 rounded border-stone-300 text-primary-600 focus:ring-primary-600 transition-colors cursor-pointer shrink-0"
                                   :class="{ 'border-red-500': showPolicyError }">
                            <label for="policy_accepted" class="text-sm text-stone-700 leading-relaxed cursor-pointer">
                                Saya telah membaca dan menyetujui
                                <a href="{{ route('policy') }}" target="_blank" class="text-stone-900 font-semibold underline decoration-stone-300 underline-offset-2 hover:decoration-stone-900">aturan menginap</a>,
                                termasuk check-in {{ $checkInPhrase }}, check-out {{ $checkOutPhrase }}, dan ketentuan pembatalan.
                                <span class="text-red-500">*</span>
                            </label>
                        </div>
                        <p x-show="showPolicyError" x-cloak x-transition role="alert" class="text-xs text-red-600 mt-2.5 font-medium flex items-center gap-1.5">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            Anda wajib mencentang persetujuan kebijakan untuk melanjutkan pemesanan.
                        </p>
                        <x-form-error field="policy_accepted" />
                    </div>

                    {{-- Desktop Submit CTA --}}
                    <div class="hidden lg:block pt-1">
                        <button type="submit"
                                :disabled="$store.checkoutForm.submitting"
                                class="w-full min-h-[52px] bg-primary-600 text-white py-3.5 px-6 rounded-xl font-semibold text-base hover:bg-primary-700 active:scale-[0.99] transition-all duration-150 disabled:opacity-60 disabled:cursor-not-allowed flex items-center justify-center gap-2 cursor-pointer shadow-xs">
                            <svg x-show="$store.checkoutForm.submitting" x-cloak class="animate-spin -ml-1 mr-1.5 h-5 w-5 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span x-show="!$store.checkoutForm.submitting" class="flex items-center gap-2 tabular-nums">
                                <span x-text="finalTotal === 0 ? 'Konfirmasi Reservasi' : 'Lanjut ke Pembayaran'"></span>
                                <span aria-hidden="true">&middot;</span>
                                <span x-text="'Rp' + formatPrice(finalTotal)">Rp{{ number_format($quote['total_amount'], 0, ',', '.') }}</span>
                                <svg class="w-4 h-4 ml-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                                </svg>
                            </span>
                            <span x-show="$store.checkoutForm.submitting" x-cloak>Memproses pemesanan...</span>
                        </button>
                        <p class="text-center text-xs text-stone-500 mt-2.5 flex items-center justify-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-stone-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                            </svg>
                            Pembayaran terenkripsi melalui saluran resmi (QRIS, Virtual Account, E-Wallet).
                        </p>
                    </div>

                    {{-- Mobile Sticky Bottom Checkout Bar --}}
                    <div class="fixed bottom-0 inset-x-0 bg-white/95 backdrop-blur-md border-t border-stone-200/90 px-4 pt-3 pb-[calc(0.85rem+env(safe-area-inset-bottom,0px))] lg:hidden z-40 shadow-[0_-6px_24px_rgba(15,23,42,0.06)]">
                        <div class="flex items-center justify-between gap-3 max-w-lg mx-auto">
                            <button type="button"
                                    @click.stop="mobileSummaryOpen = true"
                                    class="flex-1 min-w-0 text-left cursor-pointer active:opacity-75 transition-opacity">
                                <div class="flex items-center gap-1 text-xs text-stone-500">
                                    <span>Total</span>
                                    <span aria-hidden="true">&middot;</span>
                                    <span class="inline-flex items-center gap-0.5 font-medium text-stone-700">
                                        Rincian
                                        <svg class="w-3 h-3 text-stone-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/>
                                        </svg>
                                    </span>
                                </div>
                                <div class="flex items-baseline gap-1.5 mt-0.5 flex-wrap tabular-nums">
                                    <p class="text-[19px] font-bold text-stone-900 leading-tight tracking-tight">
                                        Rp<span x-text="formatPrice(finalTotal)">{{ number_format($quote['total_amount'], 0, ',', '.') }}</span>
                                    </p>
                                    <span x-show="totalSavings > 0" x-cloak class="text-xs text-stone-400 line-through" x-text="'Rp' + formatPrice(baseSubtotal + addonTotal)"></span>
                                </div>
                                <p x-show="totalSavings > 0" x-cloak class="text-[11px] font-semibold text-primary-700 leading-tight mt-0.5 tabular-nums">
                                    Hemat Rp<span x-text="formatPrice(totalSavings)"></span>
                                </p>
                            </button>

                            <button type="submit"
                                    :disabled="$store.checkoutForm.submitting"
                                    class="shrink-0 min-h-[46px] bg-primary-600 text-white py-2.5 px-5 rounded-xl font-semibold text-sm hover:bg-primary-700 active:scale-[0.98] transition shadow-xs disabled:opacity-60 flex items-center gap-1.5 cursor-pointer">
                                <svg x-show="$store.checkoutForm.submitting" x-cloak class="animate-spin -ml-0.5 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span x-show="!$store.checkoutForm.submitting" x-text="finalTotal === 0 ? 'Konfirmasi' : 'Lanjut Bayar'">Lanjut Bayar</span>
                                <span x-show="$store.checkoutForm.submitting" x-cloak>Memproses...</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            {{-- Right Column: Sticky Receipt Sidebar (Desktop Only) --}}
            <aside class="hidden lg:block lg:col-span-5 xl:col-span-4 relative">
                <div class="sticky top-24 max-h-[calc(100vh-6.5rem)] overflow-y-auto overscroll-contain custom-scrollbar">
                    <div class="bg-white rounded-2xl border border-stone-200/80 shadow-[0_2px_16px_rgba(15,23,42,0.04)] p-6 space-y-5">

                        {{-- Room Preview --}}
                        <div class="flex items-start gap-3.5">
                            @if($roomType->cover_image)
                                <img src="{{ $roomType->cover_image->thumb_url ?? $roomType->cover_image->url }}"
                                     alt="{{ $roomType->name }}"
                                     class="w-16 h-16 rounded-xl object-cover shrink-0 bg-stone-100">
                            @else
                                <div class="w-16 h-16 rounded-xl bg-stone-100 flex items-center justify-center text-stone-400 shrink-0">
                                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                                </div>
                            @endif
                            <div class="min-w-0 flex-1">
                                <p class="text-[11px] font-medium uppercase tracking-wider text-stone-400">Ringkasan Booking</p>
                                <h2 class="font-semibold text-stone-900 text-[15px] leading-snug mt-0.5">{{ $roomType->name }}</h2>
                                <div class="flex items-center gap-1.5 text-xs text-stone-500 mt-1 flex-wrap">
                                    <span>{{ $quote['nights'] }} Malam</span>
                                    <span aria-hidden="true">&middot;</span>
                                    <span>{{ $guestCount }} Tamu</span>
                                    @if($guestCount > $roomType->capacity)
                                        <span class="text-amber-700 font-medium">&middot; Kapasitas standar {{ $roomType->capacity }}</span>
                                    @endif
                                    @if($roomType->bed_type)
                                        <span aria-hidden="true">&middot;</span>
                                        <span>{{ $roomType->bed_type }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Check-in / Check-out Hairline Strip --}}
                        <div class="grid grid-cols-2 gap-4 py-3.5 border-y border-stone-100 text-xs">
                            <div>
                                <span class="text-[11px] font-medium uppercase tracking-wider text-stone-400 block">Check-in</span>
                                <span class="font-semibold text-stone-900 text-sm block mt-0.5">{{ $checkIn->translatedFormat('d M Y') }}</span>
                                <span class="text-xs text-stone-500 block mt-0.5">{{ $checkInLabel }}</span>
                            </div>
                            <div class="border-l border-stone-100 pl-4">
                                <span class="text-[11px] font-medium uppercase tracking-wider text-stone-400 block">Check-out</span>
                                <span class="font-semibold text-stone-900 text-sm block mt-0.5">{{ $checkOut->translatedFormat('d M Y') }}</span>
                                <span class="text-xs text-stone-500 block mt-0.5">{{ $checkOutLabel }}</span>
                            </div>
                        </div>

                        {{-- Price Breakdown --}}
                        <div class="space-y-2.5 text-sm tabular-nums">
                            <div class="flex justify-between items-center text-stone-600">
                                <span>Sewa Kamar ({{ $quote['nights'] }} malam)</span>
                                <span class="font-medium text-stone-900">Rp{{ number_format($quote['subtotal'], 0, ',', '.') }}</span>
                            </div>

                            @if(isset($quote['night_prices']) && count($quote['night_prices']) > 1)
                                <div class="pl-3 border-l-2 border-stone-100 space-y-1 text-xs py-0.5">
                                    @foreach($quote['night_prices'] as $np)
                                        <div class="flex justify-between gap-2 text-stone-500">
                                            <span class="min-w-0">
                                                {{ \Carbon\Carbon::parse($np['date'])->translatedFormat('d M') }}
                                                @if($np['label'])
                                                    <span class="text-[11px] text-stone-600 ml-1">({{ $np['label'] }})</span>
                                                @endif
                                            </span>
                                            <span class="text-stone-700 shrink-0">Rp{{ number_format($np['price'], 0, ',', '.') }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            <div class="flex justify-between items-center text-stone-600" x-show="addonTotal > 0" x-cloak>
                                <span>Layanan Tambahan</span>
                                <span class="font-medium text-stone-900">+Rp<span x-text="formatPrice(addonTotal)"></span></span>
                            </div>

                            <div class="flex justify-between items-center gap-2 text-primary-700" x-show="promoDiscount > 0" x-cloak>
                                <span class="flex items-center gap-1.5 min-w-0">
                                    <span class="shrink-0">Promo</span>
                                    <span class="font-mono text-[11px] font-semibold bg-stone-100 text-stone-700 px-1.5 py-0.5 rounded truncate" x-text="promoCode"></span>
                                </span>
                                <span class="font-semibold shrink-0">-Rp<span x-text="formatPrice(promoDiscount)"></span></span>
                            </div>

                            <div class="flex justify-between items-center gap-2 text-primary-700" x-show="usePoints && pointDiscount > 0" x-cloak>
                                <span>Potongan Poin (<span x-text="formatPrice(pointsUsed)"></span> poin)</span>
                                <span class="font-semibold shrink-0">-Rp<span x-text="formatPrice(pointDiscount)"></span></span>
                            </div>

                            {{-- Final Total --}}
                            <div class="pt-3.5 mt-3.5 border-t border-stone-200">
                                <div class="flex justify-between items-baseline gap-2">
                                    <div>
                                        <span class="text-sm font-semibold text-stone-900 block">Total Pembayaran</span>
                                        <span class="text-xs text-stone-500">Termasuk pajak &amp; biaya layanan</span>
                                    </div>
                                    <div class="text-right">
                                        <span x-show="totalSavings > 0" x-cloak class="text-xs text-stone-400 line-through block" x-text="'Rp' + formatPrice(baseSubtotal + addonTotal)"></span>
                                        <span class="text-xl font-bold text-stone-900 tracking-tight">Rp<span x-text="formatPrice(finalTotal)">{{ number_format($quote['total_amount'], 0, ',', '.') }}</span></span>
                                    </div>
                                </div>

                                <p x-show="totalSavings > 0" x-cloak class="text-xs font-medium text-primary-700 text-right mt-1">
                                    Hemat Rp<span x-text="formatPrice(totalSavings)"></span>
                                </p>

                                <div x-show="estimatedPoints > 0" class="mt-3 pt-3 border-t border-stone-100 flex items-center justify-between gap-2 text-xs text-stone-500">
                                    <span>@auth Estimasi poin didapat @else Estimasi poin member @endauth</span>
                                    <span class="font-medium text-stone-700">+<span x-text="formatPrice(estimatedPoints)">{{ number_format($initialEstimatedPoints, 0, ',', '.') }}</span> poin</span>
                                </div>
                            </div>
                        </div>

                        {{-- Quiet Trust Guarantees --}}
                        <div class="pt-4 border-t border-stone-100 space-y-2 text-xs text-stone-500">
                            <div class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-primary-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                                <span>Konfirmasi langsung setelah pembayaran diterima</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-primary-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                </svg>
                                <span>Pembayaran aman (QRIS, VA, E-Wallet)</span>
                            </div>
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    </div>

    {{-- Mobile Bottom Sheet: Full Breakdown --}}
    <div x-show="mobileSummaryOpen"
         x-cloak
         class="fixed inset-0 z-50 lg:hidden"
         role="dialog"
         aria-modal="true"
         aria-labelledby="mobile-summary-title">

        {{-- Backdrop --}}
        <div class="fixed inset-0 bg-stone-950/45 backdrop-blur-[2px] transition-opacity duration-200"
             x-show="mobileSummaryOpen"
             x-transition:enter="ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="mobileSummaryOpen = false"
             @touchmove.prevent
             aria-hidden="true"></div>

        {{-- Slide-up Sheet --}}
        <div class="fixed inset-x-0 bottom-0 max-h-[85vh] bg-white rounded-t-3xl shadow-[0_-12px_40px_rgba(15,23,42,0.18)] flex flex-col will-change-transform z-10 touch-auto"
             x-show="mobileSummaryOpen"
             x-transition:enter="transform transition-transform ease-out duration-250"
             x-transition:enter-start="translate-y-full"
             x-transition:enter-end="translate-y-0"
             x-transition:leave="transform transition-transform ease-in duration-200"
             x-transition:leave-start="translate-y-0"
             x-transition:leave-end="translate-y-full"
             @click.stop>

            {{-- Sheet Header --}}
            <div class="shrink-0 pt-3 pb-3.5 px-5 border-b border-stone-100">
                <div class="w-10 h-1 bg-stone-300 rounded-full mx-auto mb-3"></div>
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h3 id="mobile-summary-title" class="text-base font-semibold text-stone-900">
                            Rincian Pemesanan
                        </h3>
                        <p class="text-xs text-stone-500 mt-0.5">{{ $quote['nights'] }} Malam &middot; {{ $guestCount }} Tamu</p>
                    </div>
                    <button type="button"
                            @click="mobileSummaryOpen = false"
                            class="w-11 h-11 -mr-1.5 rounded-full text-stone-500 hover:bg-stone-100 active:bg-stone-200 flex items-center justify-center transition cursor-pointer shrink-0"
                            aria-label="Tutup Rincian">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>

            {{-- Sheet Body --}}
            <div class="flex-1 overflow-y-auto overscroll-contain px-5 py-4 space-y-4 text-sm custom-scrollbar">
                {{-- Room --}}
                <div class="flex items-center gap-3.5">
                    @if($roomType->cover_image)
                        <img src="{{ $roomType->cover_image->thumb_url ?? $roomType->cover_image->url }}"
                             alt="{{ $roomType->name }}"
                             class="w-14 h-14 rounded-xl object-cover shrink-0 bg-stone-100">
                    @else
                        <div class="w-14 h-14 rounded-xl bg-stone-100 flex items-center justify-center text-stone-400 shrink-0">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        </div>
                    @endif
                    <div class="min-w-0 flex-1">
                        <h4 class="font-semibold text-stone-900 text-sm truncate">{{ $roomType->name }}</h4>
                        <p class="text-xs text-stone-500 mt-0.5 flex items-center gap-1.5 flex-wrap">
                            <span>{{ $guestCount }} Tamu</span>
                            @if($guestCount > $roomType->capacity)
                                <span class="text-amber-700 font-medium">&middot; Kapasitas standar {{ $roomType->capacity }}</span>
                            @endif
                            <span aria-hidden="true">&middot;</span>
                            <span>{{ $roomType->bed_type ?? '1 Tempat Tidur' }}</span>
                        </p>
                    </div>
                </div>

                {{-- Check-in / Check-out --}}
                <div class="grid grid-cols-2 gap-4 py-3.5 border-y border-stone-100 text-xs">
                    <div>
                        <span class="text-[11px] uppercase font-medium text-stone-400 tracking-wider block">Check-in</span>
                        <p class="font-semibold text-stone-900 mt-0.5 text-sm">{{ $checkIn->translatedFormat('d M Y') }}</p>
                        <p class="text-xs text-stone-500 mt-0.5">{{ $checkInLabel }}</p>
                    </div>
                    <div class="border-l border-stone-100 pl-4">
                        <span class="text-[11px] uppercase font-medium text-stone-400 tracking-wider block">Check-out</span>
                        <p class="font-semibold text-stone-900 mt-0.5 text-sm">{{ $checkOut->translatedFormat('d M Y') }}</p>
                        <p class="text-xs text-stone-500 mt-0.5">{{ $checkOutLabel }}</p>
                    </div>
                </div>

                {{-- Breakdown --}}
                <div class="space-y-2.5 text-sm tabular-nums">
                    <div class="flex justify-between items-center text-stone-600">
                        <span>Sewa Kamar ({{ $quote['nights'] }} malam)</span>
                        <span class="font-medium text-stone-900">Rp{{ number_format($quote['subtotal'], 0, ',', '.') }}</span>
                    </div>

                    @if(isset($quote['night_prices']) && count($quote['night_prices']) > 1)
                        <div class="pl-3 border-l-2 border-stone-100 space-y-1 text-xs py-0.5">
                            @foreach($quote['night_prices'] as $np)
                                <div class="flex justify-between gap-2 text-stone-500">
                                    <span class="min-w-0 truncate">{{ \Carbon\Carbon::parse($np['date'])->translatedFormat('D, d M Y') }}</span>
                                    <span class="text-stone-700 shrink-0">Rp{{ number_format($np['price'], 0, ',', '.') }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="flex justify-between items-center text-stone-600" x-show="addonTotal > 0" x-cloak>
                        <span>Layanan Tambahan</span>
                        <span class="font-medium text-stone-900">+Rp<span x-text="formatPrice(addonTotal)"></span></span>
                    </div>

                    <div class="flex justify-between items-center gap-2 text-primary-700" x-show="promoDiscount > 0" x-cloak>
                        <span class="flex items-center gap-1.5 min-w-0">
                            <span class="shrink-0">Promo</span>
                            <span class="font-mono text-[11px] font-semibold bg-stone-100 text-stone-700 px-1.5 py-0.5 rounded truncate" x-text="promoCode"></span>
                        </span>
                        <span class="font-semibold shrink-0">-Rp<span x-text="formatPrice(promoDiscount)"></span></span>
                    </div>

                    <div class="flex justify-between items-center gap-2 text-primary-700" x-show="usePoints && pointDiscount > 0" x-cloak>
                        <span>Potongan Poin (<span x-text="formatPrice(pointsUsed)"></span> poin)</span>
                        <span class="font-semibold shrink-0">-Rp<span x-text="formatPrice(pointDiscount)"></span></span>
                    </div>

                    <div class="pt-3.5 mt-2 border-t border-stone-200 flex justify-between items-baseline gap-2">
                        <div>
                            <span class="text-sm font-semibold text-stone-900 block">Total Tagihan</span>
                            <span class="text-xs text-stone-500">Termasuk pajak &amp; biaya layanan</span>
                        </div>
                        <div class="text-right">
                            <span x-show="totalSavings > 0" x-cloak class="text-xs text-stone-400 line-through block" x-text="'Rp' + formatPrice(baseSubtotal + addonTotal)"></span>
                            <span class="text-xl font-bold text-stone-900 tracking-tight">Rp<span x-text="formatPrice(finalTotal)"></span></span>
                        </div>
                    </div>

                    <p x-show="totalSavings > 0" x-cloak class="text-xs font-medium text-primary-700 text-right">
                        Total hemat Rp<span x-text="formatPrice(totalSavings)"></span>
                    </p>

                    <div x-show="estimatedPoints > 0" class="pt-2.5 border-t border-stone-100 flex items-center justify-between gap-2 text-xs text-stone-500">
                        <span>@auth Estimasi poin didapat @else Estimasi poin member @endauth</span>
                        <span class="font-medium text-stone-700">+<span x-text="formatPrice(estimatedPoints)">{{ number_format($initialEstimatedPoints, 0, ',', '.') }}</span> poin</span>
                    </div>
                </div>
            </div>

            {{-- Sheet Footer --}}
            <div class="shrink-0 p-4 border-t border-stone-100 bg-white pb-[max(1.1rem,env(safe-area-inset-bottom))]">
                <button type="button"
                        @click="mobileSummaryOpen = false"
                        class="w-full min-h-[46px] bg-stone-900 hover:bg-stone-800 active:scale-[0.98] text-white py-3 rounded-xl font-semibold text-sm transition cursor-pointer">
                    Tutup Rincian
                </button>
            </div>
        </div>
    </div>
</div>
@endsection
