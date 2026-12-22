@extends('layouts.member')

@section('title', 'Klaim Booking')

@section('content')
<div class="space-y-5">
    <x-page-header
        variant="member"
        title="Klaim Booking"
        subtitle="Hubungkan pemesanan lama yang dibuat dengan email akun Anda."
        :breadcrumbs="[
            ['label' => 'Ringkasan', 'url' => route('member.dashboard')],
            ['label' => 'Booking Saya', 'url' => route('member.bookings.index')],
            ['label' => 'Klaim Booking'],
        ]"
    />

    @if($claimable->isNotEmpty())
        <x-member-section title="Booking yang Dapat Diklaim">
            @foreach($claimable as $booking)
                <div class="px-4 py-4 sm:px-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3.5">
                    <div class="min-w-0">
                        <p class="font-mono text-xs font-medium text-gray-500">{{ $booking->booking_code }}</p>
                        <p class="text-sm sm:text-base font-semibold text-gray-900 mt-1">
                            {{ $booking->room_type_name_snapshot }}
                            @if($booking->room_name_snapshot)
                                <span class="font-normal text-gray-500">&middot; {{ $booking->room_name_snapshot }}</span>
                            @endif
                        </p>
                        <p class="text-sm text-gray-600 mt-0.5">
                            {{ $booking->check_in->translatedFormat('d M Y') }} &ndash; {{ $booking->check_out->translatedFormat('d M Y') }} &middot;
                            <strong class="text-gray-900 font-semibold tabular-nums">{{ $booking->formatted_total }}</strong>
                        </p>
                    </div>
                    <form method="POST" action="{{ route('member.claim.claim', $booking) }}" class="shrink-0"
                          x-data="{ submitting: false }" @submit="submitting = true" @pageshow.window="submitting = false">
                        @csrf
                        <button type="submit" :disabled="submitting"
                                class="w-full sm:w-auto min-h-[44px] inline-flex items-center justify-center px-4 py-2.5 bg-primary-600 text-white rounded-lg text-sm font-semibold hover:bg-primary-700 active:scale-[0.98] transition disabled:opacity-60 disabled:cursor-not-allowed">
                            <svg x-show="submitting" x-cloak class="animate-spin -ml-0.5 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span x-show="!submitting">Klaim ke Akun</span>
                            <span x-show="submitting" x-cloak>Mengklaim...</span>
                        </button>
                    </form>
                </div>
            @endforeach
        </x-member-section>
    @else
        <section class="bg-white rounded-xl border border-gray-200/90 px-5 py-8 text-center">
            <h2 class="text-base font-semibold text-gray-900">Tidak ada booking yang perlu diklaim</h2>
            <p class="mt-1 text-sm text-gray-600 max-w-md mx-auto">
                Saat ini tidak ada booking tamu dengan email terverifikasi Anda yang belum terhubung ke akun.
            </p>
        </section>
    @endif
</div>
@endsection
