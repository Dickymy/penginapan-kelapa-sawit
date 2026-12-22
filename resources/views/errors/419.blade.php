@extends('layouts.public')

@section('title', 'Sesi Kedaluwarsa')

@section('content')
<div class="max-w-lg mx-auto px-4 py-20 text-center">
    <div class="mx-auto w-16 h-16 bg-yellow-50 rounded-full flex items-center justify-center mb-6">
        <svg class="w-8 h-8 text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
    </div>
    <h1 class="text-3xl font-bold text-gray-800 mb-3">Sesi Kedaluwarsa</h1>
    <p class="text-gray-500 mb-8">Sesi Anda telah berakhir. Silakan kembali ke halaman sebelumnya, muat ulang, lalu coba kembali.</p>
    @php
        $previousUrl = url()->previous();
        $safeBackUrl = ($previousUrl && $previousUrl !== url()->current()) ? $previousUrl : route('home');
    @endphp
    <div class="flex flex-col sm:flex-row items-center justify-center gap-3">
        <a href="{{ $safeBackUrl }}" class="w-full sm:w-auto min-h-[44px] inline-flex items-center justify-center px-6 py-2.5 bg-primary-600 text-white rounded-xl font-semibold hover:bg-primary-700 transition">
            Kembali &amp; Muat Ulang
        </a>
        <a href="{{ route('home') }}" class="w-full sm:w-auto min-h-[44px] inline-flex items-center justify-center px-6 py-2.5 bg-white border border-gray-300 text-gray-700 rounded-xl font-semibold hover:bg-gray-50 transition">
            Ke Beranda
        </a>
    </div>
</div>
@endsection
