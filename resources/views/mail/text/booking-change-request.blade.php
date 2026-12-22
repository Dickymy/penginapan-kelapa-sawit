@php $isAdmin = true; @endphp
@extends('mail.layouts.text')

@section('content')
Pengajuan baru dari {{ $guestName }} untuk booking {{ $bookingCode }}.

Jenis       : {{ $typeLabel }}
Waktu masuk : {{ $submittedAt }}
Selisih     : @if($priceDifference > 0)+ {{ $priceDifferenceFormatted }} (kurang bayar)@elseif($priceDifference < 0)- {{ $priceDifferenceFormatted }} (refund)@else Tidak ada selisih @endif
@if(! empty($originalRows))

Data sebelumnya:
@foreach($originalRows as $label => $val)
- {{ $label }}: {{ $val }}
@endforeach
@endif
@if(! empty($requestedRows))

Permintaan baru:
@foreach($requestedRows as $label => $val)
- {{ $label }}: {{ $val }}
@endforeach
@endif

Tinjau di panel admin:
{!! $adminUrl !!}
@endsection
