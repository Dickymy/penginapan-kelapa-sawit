@extends('mail.layouts.text')

@section('content')
Halo {{ $firstName }},

Pesan Anda tentang "{{ $contactMessage->subject }}" sudah kami terima. Kami akan membalas secepatnya.

Isi pesan Anda:
"{{ $contactMessage->message }}"
@if(! empty($property['whatsapp_raw']))

Jika butuh respons lebih cepat, hubungi kami lewat WhatsApp di {{ $property['whatsapp_raw'] }}.
@endif
@endsection
