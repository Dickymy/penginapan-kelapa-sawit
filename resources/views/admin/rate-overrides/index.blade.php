@extends('layouts.admin')

@section('title', 'Harga Dinamis - Admin')
@section('page-title', 'Harga Dinamis')

@section('content')
<div class="w-full space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-900">Harga Dinamis (Rate Override)</h1>
            <p class="text-sm text-gray-500 mt-1">Atur harga khusus per tanggal (akhir pekan, hari libur, atau musim ramai) untuk masing-masing tipe kamar.</p>
        </div>
    </div>

    {{-- Pilih Tipe Kamar --}}
    <div class="bg-white rounded-2xl border border-gray-100 shadow-[0_8px_30px_rgb(0,0,0,0.04)] p-4 sm:p-5">
        <form method="GET" action="{{ route('admin.rate-overrides.index') }}" class="flex flex-col sm:flex-row sm:items-center gap-3">
            <label for="room_type_id" class="text-sm font-semibold text-gray-700 shrink-0">Pilih Tipe Kamar:</label>
            <select name="room_type_id" id="room_type_id"
                    onchange="this.form.submit()"
                    class="w-full sm:w-80 min-h-[44px] py-2.5 px-3.5 rounded-xl border-gray-300 text-sm focus:border-primary-500 focus:ring-primary-500 shadow-xs">
                @foreach($roomTypes as $type)
                    <option value="{{ $type->id }}" {{ $selectedRoomTypeId == $type->id ? 'selected' : '' }}>
                        {{ $type->name }} (Dasar: Rp{{ number_format($type->base_price, 0, ',', '.') }})
                    </option>
                @endforeach
            </select>
        </form>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Kolom Form Set Harga Khusus --}}
        <div class="lg:col-span-4 bg-white rounded-2xl border border-gray-100 shadow-[0_8px_30px_rgb(0,0,0,0.04)] p-5 sm:p-6">
            <h2 class="text-base font-bold text-gray-900 mb-4">Set Harga Khusus</h2>

            @if($roomTypes->isEmpty())
                <p class="text-sm text-gray-500">Tambahkan tipe kamar aktif terlebih dahulu sebelum mengatur harga khusus.</p>
            @else
                <form action="{{ route('admin.rate-overrides.store') }}" method="POST" class="space-y-4"
                      x-data="{
                          start: '{{ old('start_date', date('Y-m-d')) }}',
                          end: '{{ old('end_date', date('Y-m-d')) }}'
                      }"
                      x-init="$watch('start', val => { if (end < val) end = val; })">
                    @csrf
                    <input type="hidden" name="room_type_id" value="{{ $selectedRoomTypeId }}">
                    <x-form-error field="room_type_id" />

                    <div>
                        <label for="start_date" class="block text-sm font-medium text-gray-700 mb-1">Tanggal Mulai <span class="text-red-500">*</span></label>
                        <input type="date" id="start_date" name="start_date" required min="{{ date('Y-m-d') }}" x-model="start"
                               class="w-full min-h-[44px] py-2.5 px-3.5 rounded-xl border-gray-300 text-sm focus:border-primary-500 focus:ring-primary-500 shadow-xs">
                        <x-form-error field="start_date" />
                    </div>

                    <div>
                        <label for="end_date" class="block text-sm font-medium text-gray-700 mb-1">Tanggal Selesai (Termasuk) <span class="text-red-500">*</span></label>
                        <input type="date" id="end_date" name="end_date" required :min="start" x-model="end"
                               class="w-full min-h-[44px] py-2.5 px-3.5 rounded-xl border-gray-300 text-sm focus:border-primary-500 focus:ring-primary-500 shadow-xs">
                        <x-form-error field="end_date" />
                        <p class="text-xs text-gray-500 mt-1">Isi tanggal yang sama dengan Tanggal Mulai untuk mengatur 1 hari saja (maks. 366 hari sekaligus).</p>
                    </div>

                    <div>
                        <label for="price" class="block text-sm font-medium text-gray-700 mb-1">Harga Baru (Rp) <span class="text-red-500">*</span></label>
                        <input type="number" id="price" name="price" inputmode="numeric" required min="0" step="1000" value="{{ old('price') }}" placeholder="Misal: 180000"
                               class="w-full min-h-[44px] py-2.5 px-3.5 rounded-xl border-gray-300 text-sm focus:border-primary-500 focus:ring-primary-500 shadow-xs placeholder:text-gray-400">
                        <x-form-error field="price" />
                    </div>

                    <div>
                        <label for="label" class="block text-sm font-medium text-gray-700 mb-1">Label (Opsional)</label>
                        <input type="text" id="label" name="label" value="{{ old('label') }}" placeholder="Misal: Tarif Lebaran atau Akhir Pekan"
                               class="w-full min-h-[44px] py-2.5 px-3.5 rounded-xl border-gray-300 text-sm focus:border-primary-500 focus:ring-primary-500 shadow-xs placeholder:text-gray-400">
                        <x-form-error field="label" />
                    </div>

                    <x-loading-button loading-text="Menyimpan..." class="w-full min-h-[44px]">
                        Simpan Harga Khusus
                    </x-loading-button>
                </form>
            @endif
        </div>

        {{-- Kolom Daftar Harga Khusus --}}
        <div class="lg:col-span-8 space-y-4">
            @if($overrides->count() > 0)
                {{-- Desktop Table --}}
                <div class="hidden md:block bg-white rounded-2xl border border-gray-100 shadow-[0_8px_30px_rgb(0,0,0,0.04)] overflow-hidden">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50/80 border-b border-gray-100">
                            <tr>
                                <th class="px-5 py-3.5 text-left text-[11px] font-semibold tracking-wider text-gray-500 uppercase">Tanggal</th>
                                <th class="px-5 py-3.5 text-left text-[11px] font-semibold tracking-wider text-gray-500 uppercase">Harga Baru</th>
                                <th class="px-5 py-3.5 text-left text-[11px] font-semibold tracking-wider text-gray-500 uppercase">Label</th>
                                <th class="px-5 py-3.5 text-right text-[11px] font-semibold tracking-wider text-gray-500 uppercase">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($overrides as $override)
                                <tr class="hover:bg-primary-50/30 transition-colors">
                                    <td class="px-5 py-4 text-gray-900 font-medium">
                                        {{ $override->date->translatedFormat('l, d M Y') }}
                                    </td>
                                    <td class="px-5 py-4 font-semibold text-primary-700">
                                        Rp{{ number_format($override->price, 0, ',', '.') }}
                                    </td>
                                    <td class="px-5 py-4 text-gray-600">
                                        {{ $override->label ?: '-' }}
                                    </td>
                                    <td class="px-5 py-4 text-right">
                                        <button type="button"
                                                @click="$dispatch('open-confirm', { id: 'delete-rate-{{ $override->id }}' })"
                                                class="min-h-[36px] px-3 py-1.5 rounded-lg text-xs font-semibold text-red-600 hover:bg-red-50 transition">
                                            Hapus
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Cards --}}
                <div class="md:hidden space-y-3">
                    @foreach($overrides as $override)
                        <div class="bg-white rounded-2xl border border-gray-100 p-4 shadow-[0_8px_30px_rgb(0,0,0,0.04)] flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-gray-900">{{ $override->date->translatedFormat('l, d M Y') }}</p>
                                <p class="text-sm font-bold text-primary-700 mt-0.5">Rp{{ number_format($override->price, 0, ',', '.') }}</p>
                                @if($override->label)
                                    <p class="text-xs text-gray-500 mt-0.5 truncate">{{ $override->label }}</p>
                                @endif
                            </div>
                            <button type="button"
                                    @click="$dispatch('open-confirm', { id: 'delete-rate-{{ $override->id }}' })"
                                    class="min-h-[44px] px-3.5 py-2 rounded-xl text-xs font-semibold text-red-600 bg-red-50 hover:bg-red-100 transition shrink-0">
                                Hapus
                            </button>
                        </div>
                    @endforeach
                </div>

                {{-- Confirm Modals --}}
                @foreach($overrides as $override)
                    <x-confirm-modal
                        id="delete-rate-{{ $override->id }}"
                        title="Hapus Harga Khusus"
                        message="Hapus harga khusus tanggal {{ $override->date->translatedFormat('d M Y') }}?"
                        confirm-text="Ya, Hapus"
                        cancel-text="Batal"
                        variant="danger"
                        form-action="{{ route('admin.rate-overrides.destroy', $override) }}"
                        method="DELETE"
                    />
                @endforeach

                <div class="pt-2">
                    {{ $overrides->links() }}
                </div>
            @else
                <div class="bg-white rounded-2xl border border-gray-100 shadow-[0_8px_30px_rgb(0,0,0,0.04)] py-12 px-4">
                    <x-empty-state message="Belum ada harga khusus untuk tipe kamar ini." />
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
