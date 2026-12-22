@extends('layouts.admin')

@section('title', 'Poin Loyalitas')
@section('page-title', 'Poin Loyalitas')

@section('content')
@php
    $rules = $loyaltyRules ?? app(\App\Services\LoyaltyPointService::class)->getRules();
    $pointValue = (int) ($rules['point_value'] ?? 1);
@endphp
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="min-w-0">
            <h1 class="text-xl sm:text-2xl font-bold text-gray-900">Poin Loyalitas</h1>
            <p class="text-sm text-gray-500 mt-0.5">
                @if($rules['enabled'])
                    {{ $rules['earn_rate_percent'] }}% per transaksi &middot; Min. tukar {{ number_format($rules['min_redeem'], 0, ',', '.') }} poin &middot; Maks. {{ $rules['max_redemption_percent'] }}%
                @else
                    Program poin sedang nonaktif
                @endif
            </p>
        </div>

        <a href="{{ route('admin.settings.edit', 'loyalty') }}"
           class="inline-flex items-center justify-center gap-1.5 min-h-[42px] px-4 py-2 rounded-xl bg-white border border-gray-200 text-xs sm:text-sm font-semibold text-gray-700 hover:bg-gray-50 transition self-start sm:self-auto shrink-0">
            Pengaturan Poin
        </a>
    </div>

    {{-- Ringkasan Poin --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-gray-100 p-4 sm:p-5 shadow-[0_8px_30px_rgb(0,0,0,0.04)]">
            <p class="text-xs font-medium text-gray-500">Poin Aktif</p>
            <p class="text-2xl font-bold text-primary-700 mt-1 tabular-nums">{{ number_format($totalActivePoints ?? 0, 0, ',', '.') }}</p>
            <p class="text-xs text-gray-500 mt-1 tabular-nums">Rp{{ number_format(($totalActivePoints ?? 0) * $pointValue, 0, ',', '.') }}</p>
        </div>

        <div class="bg-white rounded-2xl border border-gray-100 p-4 sm:p-5 shadow-[0_8px_30px_rgb(0,0,0,0.04)]">
            <p class="text-xs font-medium text-gray-500">Dipakai Bulan Ini</p>
            <p class="text-2xl font-bold text-gray-900 mt-1 tabular-nums">{{ number_format($redeemedThisMonth ?? 0, 0, ',', '.') }}</p>
            <p class="text-xs text-gray-500 mt-1 tabular-nums">Rp{{ number_format(($redeemedThisMonth ?? 0) * $pointValue, 0, ',', '.') }}</p>
        </div>

        <div class="bg-white rounded-2xl border border-gray-100 p-4 sm:p-5 shadow-[0_8px_30px_rgb(0,0,0,0.04)]">
            <p class="text-xs font-medium text-gray-500">Kedaluwarsa 30 Hari</p>
            <p class="text-2xl font-bold {{ ($expiringSoonPoints ?? 0) > 0 ? 'text-amber-700' : 'text-gray-900' }} mt-1 tabular-nums">{{ number_format($expiringSoonPoints ?? 0, 0, ',', '.') }}</p>
            <p class="text-xs text-gray-500 mt-1 tabular-nums">Rp{{ number_format(($expiringSoonPoints ?? 0) * $pointValue, 0, ',', '.') }}</p>
        </div>
    </div>

    {{-- Filter & Pencarian --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar">
            @foreach(['all' => 'Semua Member', 'has_balance' => 'Punya Saldo Poin'] as $key => $label)
                <a href="{{ route('admin.loyalty.index', array_filter(['filter' => $key === 'all' ? null : $key, 'search' => $search ?: null])) }}"
                   class="min-h-[40px] inline-flex items-center px-3.5 py-2 rounded-xl text-xs font-semibold border whitespace-nowrap transition
                          {{ ($filter ?? 'all') === $key ? 'bg-primary-600 text-white border-primary-600' : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-50' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.loyalty.index') }}" class="flex items-center gap-2 w-full sm:w-80">
            @if(($filter ?? 'all') !== 'all')
                <input type="hidden" name="filter" value="{{ $filter }}">
            @endif
            <input type="search" name="search" value="{{ $search ?? '' }}" placeholder="Cari nama, email, atau WA..."
                   class="flex-1 min-h-[42px] py-2 px-3.5 rounded-xl border-gray-300 text-sm focus:ring-primary-500 focus:border-primary-500 shadow-xs">
            <button type="submit" class="min-h-[42px] px-4 py-2 rounded-xl bg-primary-600 text-white text-sm font-semibold hover:bg-primary-700 transition shrink-0">
                Cari
            </button>
        </form>
    </div>

    {{-- Desktop Table --}}
    <div class="hidden md:block bg-white rounded-2xl border border-gray-100 shadow-[0_8px_30px_rgb(0,0,0,0.04)] overflow-hidden">
        <table class="min-w-full divide-y divide-gray-100 text-sm">
            <thead class="bg-gray-50/80">
                <tr>
                    <th class="px-5 py-3.5 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Member</th>
                    <th class="px-5 py-3.5 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Email</th>
                    <th class="px-5 py-3.5 text-right text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Saldo Poin</th>
                    <th class="px-5 py-3.5 text-right text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($users as $user)
                    <tr class="hover:bg-primary-50/30 transition-colors">
                        <td class="px-5 py-4 font-semibold text-gray-900">{{ $user->name }}</td>
                        <td class="px-5 py-4 text-gray-600">{{ $user->email }}</td>
                        <td class="px-5 py-4 text-right tabular-nums">
                            <span class="font-bold text-gray-900">{{ number_format($user->loyalty_balance_cache, 0, ',', '.') }}</span>
                            <span class="font-normal text-xs text-gray-400">poin</span>
                            <span class="block text-xs text-primary-700">Rp{{ number_format($user->loyalty_balance_cache * $pointValue, 0, ',', '.') }}</span>
                        </td>
                        <td class="px-5 py-4 text-right">
                            <a href="{{ route('admin.loyalty.show', $user) }}" class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-semibold text-primary-700 hover:bg-primary-50 transition">Kelola Poin</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-12 text-center">
                            <x-empty-state message="Belum ada member yang ditemukan." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Mobile Cards --}}
    <div class="md:hidden space-y-3">
        @forelse($users as $user)
            <a href="{{ route('admin.loyalty.show', $user) }}" class="block bg-white rounded-2xl border border-gray-100 p-4 shadow-[0_8px_30px_rgb(0,0,0,0.04)] hover:border-primary-200 transition">
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold text-gray-900 truncate">{{ $user->name }}</p>
                        <p class="text-xs text-gray-500 truncate mt-0.5">{{ $user->email }}</p>
                    </div>
                    <div class="text-right shrink-0 tabular-nums">
                        <p class="text-lg font-bold text-primary-700">{{ number_format($user->loyalty_balance_cache, 0, ',', '.') }}</p>
                        <p class="text-xs text-gray-500">Rp{{ number_format($user->loyalty_balance_cache * $pointValue, 0, ',', '.') }}</p>
                    </div>
                </div>
            </a>
        @empty
            <x-empty-state message="Belum ada member yang ditemukan." />
        @endforelse
    </div>

    <div class="pt-2">{{ $users->links() }}</div>
</div>
@endsection
