@extends('mail.layouts.text')

@section('content')
Halo {{ $firstName ?? $userName }},

Kami menerima permintaan untuk mengatur ulang kata sandi akun Anda. Buka tautan berikut untuk membuat kata sandi baru (berlaku {{ $expireMinutes }} menit):

{!! $url !!}

Jika Anda tidak meminta reset kata sandi, abaikan saja email ini.
@endsection
