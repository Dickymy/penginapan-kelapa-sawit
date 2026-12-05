@extends('layouts.public')

@section('title', 'Halaman Tidak Ditemukan - ' . \App\Models\Setting::get('general', 'property_name', 'Penginapan Kelapa Sawit'))

@section('content')
<section class="bg-sand-50 min-h-[68vh] flex items-center justify-center py-16 sm:py-24 border-b border-sand-200/80">
    <div class="max-w-lg mx-auto px-4 sm:px-6 text-center">
        <p class="font-display text-6xl sm:text-7xl font-semibold text-primary-800 tracking-tight mb-4">404</p>
        <div class="w-10 h-px bg-earth-600 mx-auto mb-5" aria-hidden="true"></div>

        <h1 class="font-display text-2xl sm:text-3xl font-semibold text-gray-900 mb-3">Halaman Tidak Ditemukan</h1>
        <p class="text-sm sm:text-base text-gray-600 mb-8 leading-relaxed text-pretty">
            Alamat halaman yang Anda tuju tidak tersedia atau sudah berpindah. Silakan kembali ke beranda atau lihat daftar kamar yang tersedia.
        </p>

        <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-center gap-3">
            <a href="{{ route('home') }}" class="w-full sm:w-auto min-h-[44px] inline-flex justify-center items-center px-6 py-3 bg-primary-600 text-white rounded-xl text-sm font-semibold hover:bg-primary-700 active:scale-[0.98] transition">
                Kembali ke Beranda
            </a>
            <a href="{{ route('rooms.index') }}" class="w-full sm:w-auto min-h-[44px] inline-flex justify-center items-center px-6 py-3 bg-white border border-gray-300 text-gray-700 rounded-xl text-sm font-semibold hover:bg-gray-50 active:scale-[0.98] transition">
                Lihat Kamar
            </a>
        </div>
    </div>
</section>
@endsection
