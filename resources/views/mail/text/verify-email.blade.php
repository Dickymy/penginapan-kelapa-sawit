@extends('mail.layouts.text')

@section('content')
Halo {{ $firstName ?? $userName }},

Terima kasih sudah mendaftar. Buka tautan berikut untuk memverifikasi alamat email Anda:

{!! $url !!}

Jika Anda tidak merasa membuat akun, abaikan saja email ini.
@endsection
