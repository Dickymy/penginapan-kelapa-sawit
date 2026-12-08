@extends('layouts.admin')

@section('title', 'Layanan Tambahan (Add-ons)')
@section('page-title', 'Layanan Tambahan')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-900">Layanan Tambahan</h1>
            <p class="text-sm text-gray-500 mt-0.5">Kelola layanan ekstra (misalnya Extra Bed, sarapan, atau antar-jemput) saat pemesanan kamar.</p>
        </div>
        <a href="{{ route('admin.addons.create') }}" class="inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 py-2.5 bg-primary-600 text-white rounded-xl text-sm font-semibold hover:bg-primary-700 active:scale-[0.98] transition self-start sm:self-auto shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah Add-on
        </a>
    </div>

    {{-- Desktop Table --}}
    <div class="hidden md:block bg-white rounded-2xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] border border-gray-100 overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50/80 text-gray-500 border-b border-gray-100">
                <tr>
                    <th class="px-5 py-3.5 text-[11px] font-semibold uppercase tracking-wider">Nama Layanan</th>
                    <th class="px-5 py-3.5 text-[11px] font-semibold uppercase tracking-wider">Harga</th>
                    <th class="px-5 py-3.5 text-[11px] font-semibold uppercase tracking-wider">Tipe</th>
                    <th class="px-5 py-3.5 text-[11px] font-semibold uppercase tracking-wider">Status</th>
                    <th class="px-5 py-3.5 text-[11px] font-semibold uppercase tracking-wider text-center">Urutan</th>
                    <th class="px-5 py-3.5 text-[11px] font-semibold uppercase tracking-wider text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($addons as $addon)
                    <tr class="hover:bg-primary-50/30 transition-colors">
                        <td class="px-5 py-4">
                            <p class="font-semibold text-gray-900">{{ $addon->name }}</p>
                            @if($addon->description)
                                <p class="text-xs text-gray-500 mt-0.5 line-clamp-1">{{ $addon->description }}</p>
                            @endif
                        </td>
                        <td class="px-5 py-4 font-medium text-gray-800">{{ $addon->formatted_price }}</td>
                        <td class="px-5 py-4">
                            <span class="inline-flex px-2.5 py-0.5 rounded-lg text-xs font-medium bg-blue-50 text-blue-700 border border-blue-200">
                                {{ $addon->isSingle() ? 'Hanya Ceklis' : 'Kuantitas' }}
                            </span>
                        </td>
                        <td class="px-5 py-4">
                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium {{ $addon->is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700' }}">
                                {{ $addon->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="px-5 py-4 text-center text-gray-600">{{ $addon->sort_order }}</td>
                        <td class="px-5 py-4 text-right space-x-2">
                            <a href="{{ route('admin.addons.edit', $addon) }}" class="inline-flex items-center px-2.5 py-1.5 rounded-lg text-xs font-semibold text-primary-700 hover:bg-primary-50 transition">Edit</a>
                            <button type="button" @click="$dispatch('open-confirm', { id: 'delete-addon-{{ $addon->id }}' })" class="inline-flex items-center px-2.5 py-1.5 rounded-lg text-xs font-semibold text-red-600 hover:bg-red-50 transition">Hapus</button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-10">
                            <x-empty-state message="Belum ada layanan tambahan." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Mobile Cards --}}
    <div class="md:hidden space-y-3">
        @forelse($addons as $addon)
            <div class="bg-white rounded-2xl border border-gray-100 p-4 shadow-[0_8px_30px_rgb(0,0,0,0.04)] space-y-3">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold text-gray-900 truncate">{{ $addon->name }}</p>
                        @if($addon->description)
                            <p class="text-xs text-gray-500 mt-0.5 line-clamp-2">{{ $addon->description }}</p>
                        @endif
                    </div>
                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium shrink-0 {{ $addon->is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700' }}">
                        {{ $addon->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>
                <div class="flex items-center justify-between text-xs text-gray-600 pt-2 border-t border-gray-100">
                    <div>
                        <span class="font-bold text-gray-900 text-sm">{{ $addon->formatted_price }}</span>
                        <span class="mx-1.5 text-gray-300">&bull;</span>
                        <span>{{ $addon->isSingle() ? 'Hanya Ceklis' : 'Kuantitas' }}</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <a href="{{ route('admin.addons.edit', $addon) }}" class="min-h-[38px] inline-flex items-center px-3 py-1.5 rounded-lg bg-primary-50 text-primary-700 font-semibold">Edit</a>
                        <button type="button" @click="$dispatch('open-confirm', { id: 'delete-addon-{{ $addon->id }}' })" class="min-h-[38px] inline-flex items-center px-3 py-1.5 rounded-lg bg-red-50 text-red-600 font-semibold">Hapus</button>
                    </div>
                </div>
            </div>
        @empty
            <x-empty-state message="Belum ada layanan tambahan." />
        @endforelse
    </div>

    {{-- Confirm Delete Modals (with method="DELETE") --}}
    @foreach($addons as $addon)
        <x-confirm-modal
            id="delete-addon-{{ $addon->id }}"
            title="Hapus Layanan Tambahan"
            message="Apakah Anda yakin ingin menghapus layanan {{ $addon->name }}?"
            confirm-text="Ya, Hapus"
            cancel-text="Batal"
            variant="danger"
            form-action="{{ route('admin.addons.destroy', $addon) }}"
            method="DELETE"
        />
    @endforeach
</div>
@endsection
