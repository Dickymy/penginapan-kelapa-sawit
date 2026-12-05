@extends('layouts.member')

@section('title', 'Klaim Booking')

@section('content')
<div class="space-y-6 pb-8">
    <x-page-header
        variant="member"
        eyebrow="Sinkronisasi Reservasi"
        title="Klaim Booking"
        subtitle="Booking yang dibuat menggunakan email Anda sebelum mendaftar member dapat dihubungkan ke akun Anda di halaman ini."
        :breadcrumbs="[
            ['label' => 'Ringkasan', 'url' => route('member.dashboard')],
            ['label' => 'Klaim Booking'],
        ]"
    />

    <div class="space-y-3.5">
        @forelse($claimable as $booking)
        <div class="bg-white rounded-2xl border border-gray-200/80 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="min-w-0">
                <p class="font-mono text-xs font-semibold text-gray-500">{{ $booking->booking_code }}</p>
                <p class="font-semibold text-gray-900 mt-0.5">{{ $booking->room_type_name_snapshot }} — {{ $booking->room_name_snapshot }}</p>
                <p class="text-sm text-gray-600 mt-1">{{ $booking->check_in->format('d M Y') }} &ndash; {{ $booking->check_out->format('d M Y') }} &middot; <strong class="text-gray-800">{{ $booking->formatted_total }}</strong></p>
            </div>
            <form method="POST" action="{{ route('member.claim.claim', $booking) }}" class="shrink-0">
                @csrf
                <button type="submit" class="w-full sm:w-auto min-h-[44px] px-5 py-2.5 bg-primary-600 text-white rounded-xl text-sm font-semibold hover:bg-primary-700 active:scale-[0.98] transition">
                    Klaim ke Akun
                </button>
            </form>
        </div>
        @empty
        <div class="bg-white rounded-2xl border border-gray-200/80 p-8 text-center">
            <p class="text-sm text-gray-600">Saat ini tidak ada booking tamu dengan email terverifikasi Anda yang belum diklaim.</p>
        </div>
        @endforelse
    </div>
</div>
@endsection
