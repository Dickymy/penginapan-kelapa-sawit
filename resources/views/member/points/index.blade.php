@extends('layouts.member')

@section('title', 'Poin Saya')

@section('content')
@php
    $earnDivisor = max(1, (int) config('loyalty.earn_divisor', 1000));
    $minRedeem = (int) config('loyalty.min_redeem', 100);
    $maxPercent = (int) config('loyalty.max_redemption_percent', 20);
    $expiryMonths = (int) config('loyalty.expiry_months', 18);
@endphp

<div class="space-y-6 pb-8">
    <x-page-header
        variant="member"
        eyebrow="Program Loyalitas"
        title="Poin Loyalitas"
        subtitle="Kumpulkan poin dari setiap kunjungan yang selesai dan tukarkan sebagai potongan harga pemesanan berikutnya."
        :breadcrumbs="[
            ['label' => 'Ringkasan', 'url' => route('member.dashboard')],
            ['label' => 'Poin Saya'],
        ]"
    />

    {{-- Saldo Poin Card --}}
    <div class="bg-forest-900 rounded-2xl p-6 sm:p-8 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-5">
        <div>
            <span class="text-xs font-semibold uppercase tracking-[0.14em] text-earth-300">Saldo Poin Aktif</span>
            <div class="flex items-baseline gap-2.5 mt-2">
                <p class="font-display text-4xl sm:text-5xl font-semibold tracking-tight text-white">{{ number_format($balance) }}</p>
                <span class="text-sand-200 text-base">poin</span>
            </div>
            <p class="mt-2.5 text-sand-200 text-sm">
                Setara nilai potongan <strong class="text-white font-semibold">Rp{{ number_format($balance * $pointValue, 0, ',', '.') }}</strong>
            </p>
        </div>
        <div class="sm:text-right">
            <a href="{{ route('home') }}#cari-kamar"
               class="inline-flex items-center justify-center w-full sm:w-auto min-h-[44px] px-5 py-2.5 bg-primary-600 text-white rounded-xl text-sm font-semibold hover:bg-primary-500 active:scale-[0.98] transition">
                Gunakan Saat Booking
            </a>
        </div>
    </div>

    {{-- Info Grid --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5 sm:gap-6">
        {{-- Cara Mendapatkan Poin --}}
        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-gray-200/80 flex flex-col justify-between">
            <div>
                <h2 class="font-display text-lg sm:text-xl font-semibold text-gray-900 mb-4">Cara Mendapatkan Poin</h2>
                <ul class="text-sm text-gray-600 space-y-3 mb-6">
                    <li class="flex items-start gap-2.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-primary-600 mt-2 shrink-0" aria-hidden="true"></span>
                        <span>Setiap kelipatan transaksi kamar <strong class="text-gray-900 font-semibold">Rp{{ number_format($earnDivisor, 0, ',', '.') }}</strong> menghasilkan <strong class="text-primary-700 font-semibold">1 poin</strong>.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-primary-600 mt-2 shrink-0" aria-hidden="true"></span>
                        <span>Poin masuk ke akun setelah masa menginap selesai (status booking selesai).</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-primary-600 mt-2 shrink-0" aria-hidden="true"></span>
                        <span>Masa berlaku poin adalah <strong class="text-gray-900 font-semibold">{{ $expiryMonths }} bulan</strong> sejak tanggal diterbitkan.</span>
                    </li>
                </ul>
            </div>

            <div class="bg-sand-50 rounded-xl p-4 border border-sand-200/80">
                <p class="text-xs font-semibold uppercase tracking-wider text-earth-700 mb-2.5">Contoh Perolehan</p>
                <div class="space-y-1.5 text-sm">
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600">Transaksi Rp150.000</span>
                        <span class="font-semibold text-primary-700">+{{ number_format(intdiv(150000, $earnDivisor), 0, ',', '.') }} poin</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600">Transaksi Rp300.000</span>
                        <span class="font-semibold text-primary-700">+{{ number_format(intdiv(300000, $earnDivisor), 0, ',', '.') }} poin</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Cara Menukarkan Poin --}}
        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-gray-200/80 flex flex-col justify-between">
            <div>
                <h2 class="font-display text-lg sm:text-xl font-semibold text-gray-900 mb-4">Ketentuan Penukaran Poin</h2>
                <ul class="text-sm text-gray-600 space-y-3 mb-6">
                    <li class="flex items-start gap-2.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-earth-600 mt-2 shrink-0" aria-hidden="true"></span>
                        <span>Setiap <strong class="text-gray-900 font-semibold">1 poin</strong> bernilai potongan <strong class="text-gray-900 font-semibold">Rp{{ number_format($pointValue, 0, ',', '.') }}</strong> saat checkout.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-earth-600 mt-2 shrink-0" aria-hidden="true"></span>
                        <span>Minimum penukaran sebesar <strong class="text-gray-900 font-semibold">{{ number_format($minRedeem, 0, ',', '.') }} poin</strong>.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-earth-600 mt-2 shrink-0" aria-hidden="true"></span>
                        <span>Maksimal potongan poin adalah <strong class="text-gray-900 font-semibold">{{ $maxPercent }}%</strong> dari subtotal kamar dan tidak digabung dengan kode promo.</span>
                    </li>
                </ul>
            </div>

            <div class="bg-sand-50 rounded-xl p-4 border border-sand-200/80">
                <p class="text-xs font-semibold uppercase tracking-wider text-earth-700 mb-2.5">Contoh Penukaran</p>
                <div class="space-y-1.5 text-sm">
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600">Tukar {{ number_format($minRedeem, 0, ',', '.') }} poin</span>
                        <span class="font-semibold text-gray-900">Potongan Rp{{ number_format($minRedeem * $pointValue, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600">Tukar {{ number_format($minRedeem * 5, 0, ',', '.') }} poin</span>
                        <span class="font-semibold text-gray-900">Potongan Rp{{ number_format($minRedeem * 5 * $pointValue, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Riwayat Transaksi Poin: Desktop Table --}}
    <div class="hidden md:block bg-white rounded-2xl border border-gray-200/80 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100">
            <h2 class="font-display text-lg font-semibold text-gray-900">Riwayat Transaksi Poin</h2>
        </div>
        <table class="w-full text-sm">
            <thead class="bg-gray-50/80 border-b border-gray-100">
                <tr>
                    <th class="px-5 py-3.5 text-left text-[11px] font-semibold tracking-wider text-gray-500 uppercase">Tanggal</th>
                    <th class="px-5 py-3.5 text-left text-[11px] font-semibold tracking-wider text-gray-500 uppercase">Tipe</th>
                    <th class="px-5 py-3.5 text-left text-[11px] font-semibold tracking-wider text-gray-500 uppercase">Keterangan</th>
                    <th class="px-5 py-3.5 text-right text-[11px] font-semibold tracking-wider text-gray-500 uppercase">Poin</th>
                    <th class="px-5 py-3.5 text-right text-[11px] font-semibold tracking-wider text-gray-500 uppercase">Saldo</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($transactions as $tx)
                    <tr class="hover:bg-gray-50/60 transition-colors">
                        <td class="px-5 py-3.5 text-gray-500 whitespace-nowrap">{{ $tx->created_at->format('d M Y, H:i') }} WITA</td>
                        <td class="px-5 py-3.5">
                            <span class="inline-flex px-2.5 py-0.5 text-xs font-medium rounded-full {{ $tx->points > 0 ? 'bg-green-50 text-green-700 border border-green-200' : 'bg-red-50 text-red-700 border border-red-200' }}">
                                {{ $tx->type->label() }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-gray-700">{{ $tx->description }}</td>
                        <td class="px-5 py-3.5 text-right font-semibold {{ $tx->points > 0 ? 'text-green-700' : 'text-red-600' }}">
                            {{ $tx->points > 0 ? '+' : '' }}{{ number_format($tx->points) }}
                        </td>
                        <td class="px-5 py-3.5 text-right text-gray-700">{{ number_format($tx->balance_after) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-10 text-center text-gray-500 text-sm">Belum ada transaksi poin pada akun Anda.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Riwayat Transaksi Poin: Mobile Cards --}}
    <div class="md:hidden space-y-3">
        <h2 class="font-display text-lg font-semibold text-gray-900 px-1">Riwayat Transaksi Poin</h2>
        @forelse($transactions as $tx)
            <div class="bg-white rounded-2xl border border-gray-200/80 p-4 space-y-2.5">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold text-gray-900">{{ $tx->description }}</p>
                        <p class="text-xs text-gray-500 mt-0.5">{{ $tx->created_at->format('d M Y, H:i') }} WITA</p>
                    </div>
                    <span class="text-sm font-bold shrink-0 {{ $tx->points > 0 ? 'text-green-700' : 'text-red-600' }}">
                        {{ $tx->points > 0 ? '+' : '' }}{{ number_format($tx->points) }}
                    </span>
                </div>
                <div class="pt-2 border-t border-gray-100 flex items-center justify-between text-xs text-gray-500">
                    <span>{{ $tx->type->label() }}</span>
                    <span>Saldo akhir: <strong class="text-gray-800">{{ number_format($tx->balance_after) }}</strong></span>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-gray-200/80 p-6 text-center text-sm text-gray-500">
                Belum ada transaksi poin pada akun Anda.
            </div>
        @endforelse
    </div>

    @if($transactions->hasPages())
    <div>
        {{ $transactions->links() }}
    </div>
    @endif
</div>
@endsection
