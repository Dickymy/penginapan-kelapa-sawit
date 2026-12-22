@extends('layouts.admin')

@section('title', 'Detail Poin - ' . $user->name)
@section('page-title', 'Detail Poin Loyalitas')

@section('content')
@php
    $rules = $loyaltyRules ?? app(\App\Services\LoyaltyPointService::class)->getRules();
    $pointValue = (int) ($rules['point_value'] ?? 1);
@endphp
<div class="space-y-6">
    <div class="flex items-center justify-between gap-3">
        <div class="min-w-0">
            <h1 class="text-xl sm:text-2xl font-bold text-gray-900 truncate">Poin: {{ $user->name }}</h1>
            <p class="text-sm text-gray-500 truncate">{{ $user->email }}</p>
        </div>
        <a href="{{ route('admin.loyalty.index') }}" class="inline-flex items-center min-h-[40px] px-3 py-2 text-sm font-medium text-gray-600 hover:text-gray-900 shrink-0">&larr; Kembali</a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        {{-- Balance Card --}}
        <div class="bg-white rounded-2xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] p-6 border border-gray-100">
            <h2 class="text-sm font-medium text-gray-500 mb-1">Saldo Poin</h2>
            <p class="text-3xl font-bold text-primary-700 tabular-nums">{{ number_format($balance, 0, ',', '.') }} <span class="text-sm font-medium text-gray-400">poin</span></p>
            <p class="text-xs text-gray-500 mt-1 tabular-nums">Setara Rp{{ number_format($balance * $pointValue, 0, ',', '.') }}</p>
        </div>

        {{-- Adjust Form --}}
        <div class="bg-white rounded-2xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] p-6 border border-gray-100"
             x-data="{
                 rawPoints: @js((string) old('points', '')),
                 pointValue: {{ $pointValue }},
                 get parsedDelta() {
                     const n = parseInt(this.rawPoints, 10);
                     return Number.isNaN(n) ? 0 : n;
                 },
                 formatNumber(val) {
                     return new Intl.NumberFormat('id-ID').format(Math.abs(val));
                 }
             }">
            <h2 class="text-sm font-semibold text-gray-800 mb-3">Penyesuaian Manual</h2>
            <form action="{{ route('admin.loyalty.adjust', $user) }}" method="POST" class="space-y-3.5">
                @csrf
                <div>
                    <label for="points" class="block text-xs font-medium text-gray-600 mb-1">Jumlah Poin (+/-)</label>
                    <input type="number" id="points" name="points" x-model="rawPoints" required class="w-full min-h-[42px] border border-gray-300 rounded-xl px-3.5 py-2 text-sm focus:ring-primary-500 focus:border-primary-500" placeholder="5000 atau -2000">
                    <p x-show="parsedDelta !== 0" x-cloak class="mt-1.5 text-xs font-medium tabular-nums" :class="parsedDelta > 0 ? 'text-emerald-700' : 'text-red-600'">
                        <span x-text="parsedDelta > 0 ? '+' : '-'"></span><span x-text="formatNumber(parsedDelta)"></span> poin &middot; Rp<span x-text="formatNumber(parsedDelta * pointValue)"></span>
                    </p>
                    @error('points') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="reason" class="block text-xs font-medium text-gray-600 mb-1">Alasan Penyesuaian</label>
                    <input type="text" id="reason" name="reason" value="{{ old('reason') }}" placeholder="Misal: Koreksi poin atau bonus tamu langganan" required maxlength="255" class="w-full min-h-[42px] border border-gray-300 rounded-xl px-3.5 py-2 text-sm placeholder:text-gray-400 focus:ring-primary-500 focus:border-primary-500">
                    @error('reason') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <x-loading-button loading-text="Menyimpan..." class="min-h-[42px]">Simpan Penyesuaian</x-loading-button>
            </form>
        </div>
    </div>

    {{-- Ledger: Desktop Table --}}
    <div class="hidden md:block bg-white rounded-2xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100">
            <h3 class="text-sm font-semibold text-gray-800">Riwayat Transaksi Poin</h3>
        </div>
        <table class="min-w-full divide-y divide-gray-100 text-sm">
            <thead class="bg-gray-50/80">
                <tr>
                    <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase">Tanggal</th>
                    <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase">Tipe</th>
                    <th class="px-5 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase">Keterangan</th>
                    <th class="px-5 py-3 text-right text-[11px] font-semibold text-gray-500 uppercase">Poin</th>
                    <th class="px-5 py-3 text-right text-[11px] font-semibold text-gray-500 uppercase">Saldo Akhir</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($transactions as $tx)
                    <tr>
                        <td class="px-5 py-3.5 text-gray-500">{{ $tx->created_at->format('d M Y, H:i') }} WITA</td>
                        <td class="px-5 py-3.5">
                            <span class="inline-flex px-2.5 py-0.5 text-xs font-medium rounded-full {{ $tx->points > 0 ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                                {{ $tx->type->label() }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-gray-700">{{ $tx->description }}</td>
                        <td class="px-5 py-3.5 text-right font-semibold tabular-nums {{ $tx->points > 0 ? 'text-green-600' : 'text-red-600' }}">
                            {{ $tx->points > 0 ? '+' : '' }}{{ number_format($tx->points, 0, ',', '.') }}
                        </td>
                        <td class="px-5 py-3.5 text-right text-gray-700 font-medium tabular-nums">{{ number_format($tx->balance_after, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-8 text-center text-gray-400">Belum ada transaksi poin.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Ledger: Mobile Cards --}}
    <div class="md:hidden space-y-3">
        <h3 class="text-sm font-semibold text-gray-800 px-1">Riwayat Transaksi Poin</h3>
        @forelse($transactions as $tx)
            <div class="bg-white rounded-2xl border border-gray-100 p-4 shadow-[0_8px_30px_rgb(0,0,0,0.04)] space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="inline-flex px-2.5 py-0.5 text-xs font-medium rounded-full {{ $tx->points > 0 ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                        {{ $tx->type->label() }}
                    </span>
                    <span class="text-sm font-bold tabular-nums {{ $tx->points > 0 ? 'text-green-600' : 'text-red-600' }}">
                        {{ $tx->points > 0 ? '+' : '' }}{{ number_format($tx->points, 0, ',', '.') }} poin
                    </span>
                </div>
                <p class="text-sm text-gray-800">{{ $tx->description }}</p>
                <div class="flex items-center justify-between text-xs text-gray-500 pt-1 border-t border-gray-50">
                    <span>{{ $tx->created_at->format('d M Y, H:i') }} WITA</span>
                    <span class="tabular-nums">Saldo: <strong class="text-gray-700">{{ number_format($tx->balance_after, 0, ',', '.') }}</strong></span>
                </div>
            </div>
        @empty
            <x-empty-state message="Belum ada transaksi poin." />
        @endforelse
    </div>

    <div>{{ $transactions->links() }}</div>
</div>
@endsection
