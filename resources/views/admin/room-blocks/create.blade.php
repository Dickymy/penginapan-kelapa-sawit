@extends('layouts.admin')

@section('title', 'Block Kamar Baru')
@section('page-title', 'Blokir Kamar Baru')

@section('content')
<div>
    <a href="{{ route('admin.room-blocks.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700 mb-4">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        Kembali
    </a>

    <h1 class="text-xl font-bold text-gray-800 mb-1">Blokir Kamar</h1>
    <p class="text-sm text-gray-500 mb-6">Kamar yang diblokir tidak akan tersedia untuk reservasi selama periode ini.</p>

    <form method="POST" action="{{ route('admin.room-blocks.store') }}" 
          class="space-y-5 bg-white rounded-xl border border-gray-200 p-4 md:p-5" 
          x-data="{ loading: false }" 
          @submit="loading = true"
          @pageshow.window="loading = false">
        @csrf

        @php
            $prefillBlockRoomId = (string) old('room_id', is_scalar(request('room_id')) ? request('room_id') : '');
            $rawStart = old('start_date', is_string(request('start_date')) ? request('start_date') : date('Y-m-d'));
            try {
                $prefillStartCarbon = \Carbon\Carbon::parse((string) $rawStart);
            } catch (\Throwable) {
                $prefillStartCarbon = now();
            }
            $prefillStart = $prefillStartCarbon->format('Y-m-d');
            $rawEnd = old('end_date', $prefillStartCarbon->copy()->addDay()->format('Y-m-d'));
            try {
                $prefillEnd = \Carbon\Carbon::parse((string) $rawEnd)->format('Y-m-d');
            } catch (\Throwable) {
                $prefillEnd = $prefillStartCarbon->copy()->addDay()->format('Y-m-d');
            }
        @endphp
        <div>
            <label for="room_id" class="block text-sm font-medium text-gray-700">Kamar</label>
            <select name="room_id" id="room_id" required class="mt-1 block w-full rounded-lg border-gray-300 text-sm focus:border-primary-500 focus:ring-primary-500">
                <option value="">Pilih Kamar</option>
                @foreach($rooms as $room)
                    <option value="{{ $room->id }}" @selected($prefillBlockRoomId == $room->id)>
                        {{ $room->name }} ({{ $room->roomType->name }})
                    </option>
                @endforeach
            </select>
            <x-form-error field="room_id" />
        </div>

        <div x-data="{
            start: @js($prefillStart),
            end: @js($prefillEnd),
            isIndefinite: {{ old('is_indefinite') ? 'true' : 'false' }},
            get minEnd() {
                if (!this.start) return @js(date('Y-m-d', strtotime('+1 day')));
                const d = new Date(this.start + 'T00:00:00');
                if (Number.isNaN(d.getTime())) return @js(date('Y-m-d', strtotime('+1 day')));
                d.setDate(d.getDate() + 1);
                return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
            }
        }" x-init="$watch('start', val => {
            if (!val) return;
            if (!end || end <= val) end = minEnd;
        })">

            <div class="mb-5 flex items-start mt-2">
                <div class="flex items-center h-5">
                    <input type="checkbox" id="is_indefinite" name="is_indefinite" value="1" x-model="isIndefinite"
                           class="w-4 h-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                </div>
                <div class="ml-3 text-sm">
                    <label for="is_indefinite" class="font-medium text-gray-700">Blokir tanpa batas waktu</label>
                    <p class="text-gray-500">Kamar akan terus diblokir sampai Anda mengaktifkannya kembali secara manual.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="start_date" class="block text-sm font-medium text-gray-700">Tanggal Mulai</label>
                    <input type="date" name="start_date" id="start_date" x-model="start" required min="{{ date('Y-m-d') }}"
                           class="mt-1 block w-full rounded-lg border-gray-300 text-sm focus:border-primary-500 focus:ring-primary-500">
                    <x-form-error field="start_date" />
                </div>
                <div x-show="!isIndefinite" x-cloak x-transition>
                    <label for="end_date" class="block text-sm font-medium text-gray-700">Tanggal Selesai</label>
                    <input type="date" name="end_date" id="end_date" x-model="end" :disabled="isIndefinite" :required="!isIndefinite" :min="minEnd"
                           class="mt-1 block w-full rounded-lg border-gray-300 text-sm focus:border-primary-500 focus:ring-primary-500 disabled:bg-gray-50 disabled:text-gray-500">
                    <x-form-error field="end_date" />
                </div>
            </div>
        </div>

        <div>
            <label for="reason_type" class="block text-sm font-medium text-gray-700">Tipe Alasan</label>
            <select name="reason_type" id="reason_type" required class="mt-1 block w-full rounded-lg border-gray-300 text-sm focus:border-primary-500 focus:ring-primary-500">
                <option value="">Pilih</option>
                <option value="maintenance" @selected(old('reason_type') === 'maintenance')>Maintenance / Perbaikan</option>
                <option value="renovation" @selected(old('reason_type') === 'renovation')>Renovasi</option>
                <option value="reserved" @selected(old('reason_type') === 'reserved')>Penggunaan Internal</option>
                <option value="other" @selected(old('reason_type') === 'other')>Lainnya</option>
            </select>
            <x-form-error field="reason_type" />
        </div>

        <div>
            <label for="reason" class="block text-sm font-medium text-gray-700">Keterangan</label>
            <input type="text" name="reason" id="reason" value="{{ old('reason') }}" placeholder="Misal: Perbaikan AC atau cat ulang kamar" required maxlength="255"
                   class="mt-1 block w-full rounded-lg border-gray-300 text-sm focus:border-primary-500 focus:ring-primary-500 placeholder:text-gray-400">
            <x-form-error field="reason" />
        </div>

        <div>
            <label for="notes" class="block text-sm font-medium text-gray-700">Catatan <span class="text-gray-400 font-normal">(opsional)</span></label>
            <textarea name="notes" id="notes" rows="2" placeholder="Catatan tambahan untuk staf (opsional)" class="mt-1 block w-full rounded-lg border-gray-300 text-sm focus:border-primary-500 focus:ring-primary-500 placeholder:text-gray-400">{{ old('notes') }}</textarea>
            <x-form-error field="notes" />
        </div>

        <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3 pt-2">
            <a href="{{ route('admin.room-blocks.index') }}" class="px-4 py-2.5 border border-gray-300 rounded-lg text-sm text-gray-700 hover:bg-gray-50 transition text-center">Batal</a>
            <button type="submit" :disabled="loading"
                    class="inline-flex items-center justify-center px-5 py-2.5 bg-primary-600 text-white rounded-lg text-sm font-semibold hover:bg-primary-700 transition disabled:opacity-60">
                <svg x-show="loading" x-cloak class="animate-spin -ml-1 mr-2 h-4 w-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"/></svg>
                <span x-show="!loading">Blokir Kamar</span>
                <span x-show="loading" x-cloak>Memproses...</span>
            </button>
        </div>
    </form>
</div>
@endsection
