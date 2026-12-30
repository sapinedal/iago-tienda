@extends('tienda.base', ['titulo' => 'Tratamiento de datos · iago'])
@section('contenido')
<section class="texto"><h1>Tratamiento de datos</h1><p>{!! nl2br(e(ajuste('privacidad'))) !!}</p></section>
@endsection
