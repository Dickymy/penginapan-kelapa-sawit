@php $isAdmin = true; @endphp
@extends('mail.layouts.base')

@section('content')
<p style="margin:0 0 14px 0;">
    Tamu <strong>{{ $review->booking?->guest_name ?? 'Tamu' }}</strong> mengirim ulasan baru ({{ $review->rating }}/5).
</p>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="email-box" style="background-color:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;margin:0 0 18px 0;">
    <tr>
        <td style="padding:14px 18px;font-size:14px;line-height:1.55;">
            <p class="email-muted" style="margin:0 0 6px 0;font-size:12px;color:#6b7280;">
                {{ $review->booking?->booking_code ?? '-' }} · {{ $review->booking?->room_type_name_snapshot ?? '-' }}
            </p>
            @if($review->title)
                <p class="email-text" style="margin:0 0 6px 0;font-weight:600;color:#111827;">{{ $review->title }}</p>
            @endif
            <p class="email-text" style="margin:0;color:#374151;">"{{ $review->comment }}"</p>
        </td>
    </tr>
</table>

<p style="margin:0;">
    <a href="{{ $reviewsUrl }}" class="cta-btn" style="display:inline-block;background-color:#15803d;color:#ffffff;text-decoration:none;font-size:14px;font-weight:600;padding:12px 22px;border-radius:7px;">
        Moderasi ulasan
    </a>
</p>
@endsection
