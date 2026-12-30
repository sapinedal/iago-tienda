{{-- $nombre, $subido (opcional) --}}
@php($logo = App\Support\MediosPago::logo($nombre, $subido ?? null))
@if ($logo)<span class="logo-pago" @if ($logo['fondo']) style="background:{{ $logo['fondo'] }}" @endif><img src="{{ $logo['url'] }}" alt="{{ $alt ?? '' }}" loading="lazy"></span>@else<span class="logo-pago">{{ svg(App\Support\MediosPago::icono($nombre)) }}</span>@endif
