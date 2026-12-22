@php $isAdmin = true; @endphp
@extends('mail.layouts.text')

@section('content')
Halo {{ $firstName }},

Akun admin Anda baru saja masuk dari alamat IP baru. Jika ini Anda, abaikan email ini.

Waktu     : {{ $loginTimeWita }}
Alamat IP : {{ $ipAddress }}
Perangkat : {{ $userAgent }}

Jika Anda tidak mengenali aktivitas ini, segera ganti kata sandi dan perbarui 2FA:
{!! $securityUrl !!}
@endsection
