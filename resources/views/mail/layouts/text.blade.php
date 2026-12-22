@php
    $prop = $property ?? \App\Support\MailContext::property();
    $isAdminEmail = (bool) ($isAdmin ?? false);
@endphp
{{ $prop['property_name'] }}
========================================

@yield('content')

@if(! $isAdminEmail)
Salam,
Tim {{ $prop['property_name'] }}
@endif

----------------------------------------
{{ $prop['property_name'] }}
{{ $prop['address'] }}
@if(! empty($prop['whatsapp_url']))
WhatsApp: {!! $prop['whatsapp_url'] !!}
@endif
@if(! empty($prop['map_url']))
Peta lokasi: {!! $prop['map_url'] !!}
@endif
@if(! empty($unsubscribeUrl ?? null))
Berhenti menerima pengingat: {!! $unsubscribeUrl !!}
@endif
