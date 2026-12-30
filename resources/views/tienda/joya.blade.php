@php
    $materiales = $producto->variantes->pluck('material')->unique()->values();
    $primero = $producto->variantes->first(fn ($v) => $v->disponible())?->material ?? $materiales->first();
    $opciones = $producto->variantes->pluck('opcion')->filter(fn ($o) => $o !== '')->unique()->values();
    $portada = $producto->fotoPara($primero);
    $datos = [
        'variantes' => $producto->variantes->map(fn ($v) => [
            'id' => $v->id, 'material' => $v->material, 'opcion' => $v->opcion, 'disponible' => $v->disponible(),
            'precio' => $v->precio === null ? 'Precio a consultar' : pesos($v->precio),
            'antes' => $v->precio !== null && $v->precio_anterior > $v->precio ? pesos($v->precio_anterior) : null,
            'quedan' => $v->existencias !== null && $v->existencias > 0 && $v->existencias <= 3 ? $v->existencias : null,
        ])->values(),
        'fotos' => $producto->fotos->map(fn ($f) => ['url' => $f->url(), 'material' => $f->material])->values(),
        'videos' => $producto->videos->map(fn ($v) => ['url' => $v->url(), 'video' => true])->values(),
    ];
    $rasterizada = $portada && ! str_ends_with($portada->ruta, '.svg');
@endphp
@extends('tienda.base', [
    'titulo' => $producto->nombre.' · iago',
    'descripcion' => Str::limit($producto->descripcion ?: ajuste('seo_descripcion'), 155),
    'imagen' => $rasterizada ? url($portada->url()) : null,
])
@section('contenido')
<article class="joya">
  <div class="galeria">
    <div class="foto"><img id="foto" src="{{ $portada?->url() }}" alt="{{ $producto->nombre }} en {{ $primero }}" @if (! $portada) hidden @endif><video id="video" controls playsinline preload="metadata" aria-label="Video de {{ $producto->nombre }}" hidden></video></div>
    <div class="miniaturas" id="miniaturas"></div>
  </div>
  <form class="joya-datos" id="joya-form" data-nombre="{{ $producto->nombre }}">
    <p class="migas"><a href="/#piezas">Piezas</a> / <a href="/?categoria={{ $producto->categoria->slug }}#piezas">{{ $producto->categoria->nombre }}</a></p>
    <h1>{{ $producto->nombre }}</h1>
    <p class="precio" aria-live="polite"><span id="precio">{{ $producto->precioDesde() }}</span> <s id="antes" hidden></s></p>
    @if ($producto->descripcion)<p class="descripcion">{!! nl2br(e($producto->descripcion)) !!}</p>@endif
    <fieldset><legend>Material</legend><div class="valores">
      @foreach ($materiales as $m)<label><input type="radio" name="material" value="{{ $m }}" required @checked($m === $primero)><span>{{ $m }}</span></label>@endforeach
    </div></fieldset>
    @if ($opciones->isNotEmpty())
    <fieldset><legend>{{ $producto->nombre_opcion ?: 'Opción' }}</legend><div class="valores">
      @foreach ($opciones as $o)<label><input type="radio" name="opcion" value="{{ $o }}" required><span>{{ $o }}</span></label>@endforeach
    </div></fieldset>
    @endif
    <p class="quedan" id="quedan" aria-live="polite"></p>
    <button class="boton" id="agregar" @disabled($producto->agotado())>{{ $producto->agotado() ? 'Agotada' : 'Agregar al pedido' }}</button>
  </form>
</article>
<script type="application/json" id="datos-joya">{!! json_encode($datos, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection
