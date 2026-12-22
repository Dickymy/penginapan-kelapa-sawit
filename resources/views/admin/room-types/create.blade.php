@extends('layouts.admin')

@section('title', 'Tambah Tipe Kamar - Admin')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-800">Tambah Tipe Kamar</h1>
    <a href="{{ route('admin.room-types.index') }}" class="text-sm text-primary-600 hover:text-primary-800">&larr; Kembali</a>
</div>

<form action="{{ route('admin.room-types.store') }}" method="POST" enctype="multipart/form-data" class="bg-white rounded-lg shadow p-6 space-y-5">
    @csrf

    <div>
        <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Nama <span class="text-red-500">*</span></label>
        <input type="text" name="name" id="name" value="{{ old('name') }}" placeholder="Misal: King Bed - Tipe A" required class="w-full border-gray-300 rounded-lg shadow-sm focus:ring-primary-500 focus:border-primary-500 placeholder:text-gray-400">
        <x-form-error field="name" />
    </div>

    <div>
        <label for="slug" class="block text-sm font-medium text-gray-700 mb-1">Slug <span class="text-gray-400">(opsional, auto-generate)</span></label>
        <input type="text" name="slug" id="slug" value="{{ old('slug') }}" placeholder="Kosongkan untuk otomatis dari nama" class="w-full border-gray-300 rounded-lg shadow-sm focus:ring-primary-500 focus:border-primary-500 placeholder:text-gray-400">
        <x-form-error field="slug" />
    </div>

    <div>
        <label for="short_description" class="block text-sm font-medium text-gray-700 mb-1">Deskripsi Singkat</label>
        <input type="text" name="short_description" id="short_description" value="{{ old('short_description') }}" placeholder="Ringkasan 1 kalimat untuk daftar kamar" class="w-full border-gray-300 rounded-lg shadow-sm focus:ring-primary-500 focus:border-primary-500 placeholder:text-gray-400">
        <x-form-error field="short_description" />
    </div>

    <div>
        <label for="description" class="block text-sm font-medium text-gray-700 mb-1">Deskripsi</label>
        <textarea name="description" id="description" rows="4" placeholder="Jelaskan kondisi kamar, tempat tidur, dan kamar mandi" class="w-full border-gray-300 rounded-lg shadow-sm focus:ring-primary-500 focus:border-primary-500 placeholder:text-gray-400">{{ old('description') }}</textarea>
        <x-form-error field="description" />
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <label for="capacity" class="block text-sm font-medium text-gray-700 mb-1">Kapasitas (orang) <span class="text-red-500">*</span></label>
            <input type="number" name="capacity" id="capacity" value="{{ old('capacity', 2) }}" min="1" required class="w-full border-gray-300 rounded-lg shadow-sm focus:ring-primary-500 focus:border-primary-500">
            <x-form-error field="capacity" />
        </div>
        <div>
            <label for="bed_count" class="block text-sm font-medium text-gray-700 mb-1">Jumlah Tempat Tidur</label>
            <input type="number" name="bed_count" id="bed_count" value="{{ old('bed_count', 1) }}" min="1" class="w-full border-gray-300 rounded-lg shadow-sm focus:ring-primary-500 focus:border-primary-500">
            <x-form-error field="bed_count" />
        </div>
        <div>
            <label for="bed_type" class="block text-sm font-medium text-gray-700 mb-1">Tipe Tempat Tidur</label>
            <input type="text" name="bed_type" id="bed_type" value="{{ old('bed_type') }}" placeholder="Twin / Double / Single" class="w-full border-gray-300 rounded-lg shadow-sm focus:ring-primary-500 focus:border-primary-500">
            <x-form-error field="bed_type" />
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label for="base_price" class="block text-sm font-medium text-gray-700 mb-1">Harga per Malam (Rp) <span class="text-red-500">*</span></label>
            <input type="number" name="base_price" id="base_price" value="{{ old('base_price') }}" min="0" placeholder="Misal: 150000" required class="w-full border-gray-300 rounded-lg shadow-sm focus:ring-primary-500 focus:border-primary-500 placeholder:text-gray-400">
            <x-form-error field="base_price" />
        </div>
        <div>
            <label for="sort_order" class="block text-sm font-medium text-gray-700 mb-1">Urutan</label>
            <input type="number" name="sort_order" id="sort_order" value="{{ old('sort_order', 0) }}" min="0" class="w-full border-gray-300 rounded-lg shadow-sm focus:ring-primary-500 focus:border-primary-500">
            <x-form-error field="sort_order" />
        </div>
    </div>

    <div>
        <label class="inline-flex items-center">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }} class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
            <span class="ml-2 text-sm text-gray-700">Aktif</span>
        </label>
    </div>

    @if($facilities->isNotEmpty())
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">Fasilitas</label>
        <div class="grid grid-cols-2 md:grid-cols-3 gap-2">
            @foreach($facilities as $facility)
            <label class="inline-flex items-center">
                <input type="checkbox" name="facilities[]" value="{{ $facility->id }}" {{ in_array($facility->id, old('facilities', [])) ? 'checked' : '' }} class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                <span class="ml-2 text-sm text-gray-700">{{ $facility->name }}</span>
            </label>
            @endforeach
        </div>
    </div>
    @endif

    <div>
        <x-image-uploader 
            name="images" 
            directory="room-images" 
            :multiple="true" 
            :variants="true" 
            :max-files="10" 
            :max-size-mb="15" 
            label="Gambar"
            hint="Maksimal 10 gambar per tipe kamar. JPG/PNG/WEBP hingga 15MB." />
        <x-form-error field="images" />
        <x-form-error field="images.*" />
    </div>

    <div class="pt-4">
        <x-button type="submit">Simpan</x-button>
    </div>
</form>
@endsection
