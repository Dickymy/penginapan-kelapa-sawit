@extends('layouts.member')

@section('title', 'Tulis Ulasan')

@section('content')
<div class="max-w-2xl space-y-5">
    <x-page-header
        variant="member"
        title="Tulis Ulasan"
        :subtitle="$booking->room_type_name_snapshot . ' · ' . $booking->check_in->translatedFormat('d M') . ' – ' . $booking->check_out->translatedFormat('d M Y')"
        :breadcrumbs="[
            ['label' => 'Ringkasan', 'url' => route('member.dashboard')],
            ['label' => 'Booking ' . $booking->booking_code, 'url' => route('member.bookings.show', $booking)],
            ['label' => 'Tulis Ulasan'],
        ]"
    />

    <x-member-section title="Ulasan Kunjungan">
        <form action="{{ route('member.reviews.store') }}" method="POST"
              class="p-4 sm:p-5 space-y-5"
              x-data="{ rating: {{ max(1, min(5, (int) old('rating', 5))) }}, hoverRating: 0, submitting: false }"
              @submit="submitting = true"
              @pageshow.window="submitting = false">
            @csrf
            <input type="hidden" name="booking_id" value="{{ $booking->id }}">

            {{-- Booking Summary --}}
            <div class="bg-sand-50 border border-sand-200/80 rounded-lg px-3.5 py-3 text-sm">
                <p class="font-semibold text-gray-900">
                    {{ $booking->room_type_name_snapshot }}
                    @if($booking->room_name_snapshot)
                        <span class="font-normal text-gray-600">&middot; {{ $booking->room_name_snapshot }}</span>
                    @endif
                </p>
                <p class="text-xs text-gray-500 mt-0.5">
                    {{ $booking->check_in->translatedFormat('d M Y') }} &ndash; {{ $booking->check_out->translatedFormat('d M Y') }}
                </p>
            </div>

            {{-- Star Rating --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Penilaian Anda <span class="text-red-500">*</span>
                </label>
                <div class="flex items-center gap-1" @mouseleave="hoverRating = 0">
                    <template x-for="i in 5" :key="i">
                        <button type="button"
                                @click="rating = i"
                                @mouseenter="hoverRating = i"
                                :aria-label="'Beri ' + i + ' bintang'"
                                class="min-w-[44px] min-h-[44px] inline-flex items-center justify-center rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 transition-transform active:scale-95">
                            <svg class="w-8 h-8 transition-colors" :class="i <= (hoverRating || rating) ? 'text-amber-400' : 'text-gray-300'" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                            </svg>
                        </button>
                    </template>
                    <input type="hidden" name="rating" x-model="rating">
                </div>
                <x-form-error field="rating" />
            </div>

            {{-- Title --}}
            <div>
                <label for="title" class="block text-sm font-medium text-gray-700 mb-1.5">Judul Ulasan (Opsional)</label>
                <input type="text" id="title" name="title" value="{{ old('title') }}"
                       placeholder="Misal: Kamar bersih dan tenang"
                       class="block w-full min-h-[44px] rounded-lg border-gray-300 text-sm px-3.5 py-2.5 focus:border-primary-500 focus:ring-primary-500 placeholder:text-gray-400">
                <x-form-error field="title" />
            </div>

            {{-- Comment --}}
            <div>
                <label for="comment" class="block text-sm font-medium text-gray-700 mb-1.5">
                    Kesan Selama Menginap <span class="text-red-500">*</span>
                </label>
                <textarea id="comment" name="comment" rows="5" required
                          placeholder="Tulis kesan Anda soal kamar, kebersihan, lokasi, atau pelayanan kami"
                          class="block w-full rounded-lg border-gray-300 text-sm px-3.5 py-2.5 focus:border-primary-500 focus:ring-primary-500 placeholder:text-gray-400">{{ old('comment') }}</textarea>
                <p class="mt-1 text-xs text-gray-500">Minimal 10 karakter.</p>
                <x-form-error field="comment" />
            </div>

            {{-- Actions --}}
            <div class="pt-1 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
                <a href="{{ route('member.dashboard') }}"
                   class="min-h-[44px] inline-flex items-center justify-center px-4 py-2.5 border border-gray-300 text-gray-700 text-sm font-semibold rounded-lg hover:bg-gray-50 transition">
                    Batal
                </a>
                <button type="submit" :disabled="submitting"
                        class="min-h-[44px] inline-flex items-center justify-center px-5 py-2.5 bg-primary-600 text-white text-sm font-semibold rounded-lg hover:bg-primary-700 active:scale-[0.98] transition disabled:opacity-60 disabled:cursor-not-allowed">
                    <svg x-show="submitting" x-cloak class="animate-spin -ml-0.5 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span x-show="!submitting">Kirim Ulasan</span>
                    <span x-show="submitting" x-cloak>Mengirim...</span>
                </button>
            </div>
        </form>
    </x-member-section>
</div>
@endsection
