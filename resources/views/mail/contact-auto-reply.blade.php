@extends('mail.layouts.base')

@section('content')
<p style="margin:0 0 14px 0;">Halo {{ $firstName }},</p>

<p style="margin:0 0 16px 0;">
    Pesan Anda tentang <strong>"{{ $contactMessage->subject }}"</strong> sudah kami terima. Kami akan membalas secepatnya.
</p>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="email-box" style="background-color:#f9fafb;border-left:3px solid #15803d;border-radius:4px;margin:0 0 18px 0;">
    <tr>
        <td style="padding:12px 16px;font-size:14px;line-height:1.6;color:#374151;" class="email-text">
            {!! nl2br(e($contactMessage->message)) !!}
        </td>
    </tr>
</table>

@if(! empty($property['whatsapp_raw']))
<p class="email-muted" style="margin:0;font-size:14px;color:#4b5563;">
    Jika butuh respons lebih cepat, Anda bisa langsung menghubungi kami lewat WhatsApp di <a href="{{ $property['whatsapp_url'] }}" style="color:#15803d;font-weight:500;">{{ $property['whatsapp_raw'] }}</a>.
</p>
@endif
@endsection
