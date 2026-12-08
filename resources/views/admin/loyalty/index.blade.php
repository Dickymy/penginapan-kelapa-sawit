@extends('layouts.admin')

@section('title', 'Poin Loyalitas')
@section('page-title', 'Poin Loyalitas')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-900">Poin Loyalitas Member</h1>
            <p class="text-sm text-gray-500 mt-0.5">Lihat saldo, riwayat mutasi, atau sesuaikan poin untuk setiap member terdaftar.</p>
        </div>

        <form method="GET" action="{{ route('admin.loyalty.index') }}" class="flex items-center gap-2 w-full sm:w-80">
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
                        <td class="px-5 py-4 text-right font-bold text-gray-900">{{ number_format($user->loyalty_balance_cache) }} <span class="font-normal text-xs text-gray-400">poin</span></td>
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
                    <div class="text-right shrink-0">
                        <p class="text-lg font-bold text-primary-700">{{ number_format($user->loyalty_balance_cache) }}</p>
                        <p class="text-[11px] text-gray-400">poin</p>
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
