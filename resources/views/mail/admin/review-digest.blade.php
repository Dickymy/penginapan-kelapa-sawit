@php $isAdmin = true; @endphp
@extends('mail.layouts.base')

@section('content')
<p style="margin:0 0 14px 0;">
    Ada <strong>{{ $count }} ulasan baru</strong> pada {{ $dateLabel }} (rata-rata rating <strong>{{ $averageRatingFormatted }} / 5</strong>).
</p>

@foreach($reviews as $item)
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="email-box" style="background-color:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;margin:0 0 12px 0;">
        <tr>
            <td style="padding:12px 16px;font-size:14px;line-height:1.5;">
                <p class="email-text" style="margin:0 0 4px 0;font-weight:600;color:#111827;">
                    {{ $item['guest_name'] }} · <span style="color:#15803d;">{{ $item['rating'] }}/5</span>
                </p>
                <p class="email-muted" style="margin:0 0 8px 0;font-size:12px;color:#6b7280;">
                    {{ $item['booking_code'] }} · {{ $item['room_type'] }} · {{ $item['created_at_wita'] }}
                </p>
                @if(! empty($item['title']))
                    <p class="email-text" style="margin:0 0 4px 0;font-weight:500;color:#111827;">{{ $item['title'] }}</p>
                @endif
                <p class="email-text" style="margin:0;color:#374151;">"{{ $item['comment'] }}"</p>
            </td>
        </tr>
    </table>
@endforeach

<p style="margin:18px 0 0 0;">
    <a href="{{ $reviewsUrl }}" class="cta-btn" style="display:inline-block;background-color:#15803d;color:#ffffff;text-decoration:none;font-size:14px;font-weight:600;padding:12px 22px;border-radius:7px;">
        Moderasi ulasan di panel admin
    </a>
</p>
@endsection
