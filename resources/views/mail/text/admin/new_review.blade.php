@php $isAdmin = true; @endphp
@extends('mail.layouts.text')

@section('content')
Ulasan baru dari {{ $review->booking?->guest_name ?? 'Tamu' }} ({{ $review->rating }}/5)
Booking: {{ $review->booking?->booking_code ?? '-' }}

@if($review->title){{ $review->title }}
@endif"{{ $review->comment }}"

Moderasi ulasan:
{!! $reviewsUrl !!}
@endsection
