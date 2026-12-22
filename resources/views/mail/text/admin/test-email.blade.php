@php $isAdmin = true; @endphp
@extends('mail.layouts.text')

@section('content')
Email percobaan ini berhasil dikirim dari sistem {{ $property['property_name'] }}.

Mailer aktif : {{ $mailer }}
Alamat From  : {{ $fromAddress }}
Diminta oleh : {{ $requestedBy }}
Waktu kirim  : {{ $sentAtWita }}
@endsection
