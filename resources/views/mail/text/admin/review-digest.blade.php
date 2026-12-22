@php $isAdmin = true; @endphp
@extends('mail.layouts.text')

@section('content')
Ringkasan {{ $count }} ulasan baru ({{ $dateLabel }}) — rata-rata {{ $averageRatingFormatted }} / 5:

@foreach($reviews as $item)
- {{ $item['guest_name'] }} ({{ $item['rating'] }}/5) · {{ $item['booking_code'] }} · {{ $item['room_type'] }}
  @if(! empty($item['title'])){{ $item['title'] }} — @endif"{{ $item['comment'] }}"

@endforeach
Moderasi ulasan di panel admin:
{!! $reviewsUrl !!}
@endsection
