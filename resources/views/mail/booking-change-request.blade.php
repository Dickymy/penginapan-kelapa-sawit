@php $isAdmin = true; @endphp
@extends('mail.layouts.base')

@section('content')
<p style="margin:0 0 14px 0;">
    Ada pengajuan baru dari <strong>{{ $guestName }}</strong> untuk booking <strong>{{ $bookingCode }}</strong>.
</p>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="email-box" style="background-color:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;margin:0 0 18px 0;">
    <tr>
        <td style="padding:14px 18px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size:14px;line-height:1.5;">
                <tr>
                    <td class="email-muted" style="padding:3px 0;color:#6b7280;width:36%;">Jenis pengajuan</td>
                    <td class="email-text" style="padding:3px 0;color:#111827;font-weight:600;">{{ $typeLabel }}</td>
                </tr>
                <tr>
                    <td class="email-muted" style="padding:3px 0;color:#6b7280;">Waktu masuk</td>
                    <td class="email-text" style="padding:3px 0;color:#111827;">{{ $submittedAt }}</td>
                </tr>
                <tr>
                    <td class="email-muted" style="padding:3px 0;color:#6b7280;">Selisih biaya</td>
                    <td class="email-text" style="padding:3px 0;color:#111827;font-weight:600;">
                        @if($priceDifference > 0)
                            <span style="color:#b91c1c;">+ {{ $priceDifferenceFormatted }} (kurang bayar)</span>
                        @elseif($priceDifference < 0)
                            <span style="color:#1d4ed8;">- {{ $priceDifferenceFormatted }} (refund)</span>
                        @else
                            Tidak ada selisih
                        @endif
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>

@if(! empty($originalRows))
<p class="email-muted" style="margin:0 0 6px 0;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Data sebelumnya</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size:14px;line-height:1.5;margin:0 0 14px 0;">
    @foreach($originalRows as $label => $val)
        <tr>
            <td class="email-muted" style="padding:2px 0;color:#6b7280;width:36%;">{{ $label }}</td>
            <td class="email-text" style="padding:2px 0;color:#374151;">{{ $val }}</td>
        </tr>
    @endforeach
</table>
@endif

@if(! empty($requestedRows))
<p class="email-muted" style="margin:0 0 6px 0;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:#6b7280;">Permintaan baru</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size:14px;line-height:1.5;margin:0 0 20px 0;">
    @foreach($requestedRows as $label => $val)
        <tr>
            <td class="email-muted" style="padding:2px 0;color:#6b7280;width:36%;vertical-align:top;">{{ $label }}</td>
            <td class="email-text" style="padding:2px 0;color:#111827;font-weight:500;">{{ $val }}</td>
        </tr>
    @endforeach
</table>
@endif

<p style="margin:0;">
    <a href="{{ $adminUrl }}" class="cta-btn" style="display:inline-block;background-color:#15803d;color:#ffffff;text-decoration:none;font-size:14px;font-weight:600;padding:12px 22px;border-radius:7px;">
        Tinjau pengajuan di panel admin
    </a>
</p>
@endsection
