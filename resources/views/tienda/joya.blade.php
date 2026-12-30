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
    $pregunta = 'Hola, iago. Me interesa '.$producto->nombre.': '.route('joya', $producto->slug);
    $rasterizada = $portada && ! str_ends_with($portada->ruta, '.svg');
@endphp
@extends('tienda.base', [
    'titulo' => $producto->nombre.' · iago',
    'descripcion' => Str::limit($producto->descripcion ?: ajuste('seo_descripcion'), 155),
    'imagen' => $rasterizada ? url($portada->url()) : null,
    'mensajeWa' => 'Hola, iago. Me interesa '.$producto->nombre.': '.route('joya', $producto->slug),
])
@section('contenido')
<article class="joya">
  <div class="galeria">
    <div class="foto" id="marco" style="view-transition-name:joya-{{ $producto->id }}"><img id="foto" src="{{ $portada?->url() }}" alt="{{ $producto->nombre }} en {{ $primero }}" @if (! $portada) hidden @endif><video id="video" controls playsinline preload="metadata" aria-label="Video de {{ $producto->nombre }}" hidden></video></div>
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
    @if (Str::contains($producto->nombre_opcion, 'talla', true))
    <details class="mas"><summary>¿Cuál es mi talla?</summary>
      <p>Rodea tu dedo con un hilo, marca dónde se cruza y mide ese largo en milímetros. Hazlo por la tarde, cuando el dedo está en su tamaño normal.</p>
      <table><thead><tr><th>Talla</th><th>Largo del hilo</th><th>Diámetro</th></tr></thead><tbody>
        @foreach ([5 => [49.3, 15.7], 6 => [51.9, 16.5], 7 => [54.4, 17.3], 8 => [57.0, 18.1], 9 => [59.5, 19.0], 10 => [62.1, 19.8]] as $t => [$largo, $diametro])<tr><td>{{ $t }}</td><td>{{ number_format($largo, 1, ',') }} mm</td><td>{{ number_format($diametro, 1, ',') }} mm</td></tr>@endforeach
      </tbody></table>
      <p>Si quedas entre dos tallas, elige la mayor. También podemos ayudarte por WhatsApp.</p>
    </details>
    @endif
    <button class="boton" id="agregar" @disabled($producto->agotado())>{{ $producto->agotado() ? 'Agotada' : 'Agregar al pedido' }}</button>
    @if (ajuste('whatsapp'))<a class="preguntar" href="{{ App\Services\MensajeWhatsApp::url(ajuste('whatsapp'), $pregunta) }}" target="_blank" rel="noopener">Preguntar por esta pieza</a>@endif
    <dl class="promesas">
      @if (ajuste('entregas'))<div><dt>Entrega</dt><dd>@foreach (ajuste('entregas') as $e)<span>{{ $e['zona'] }}: {{ Str::lcfirst($e['tiempo']) }}</span>@endforeach</dd></div>@endif
      @if (ajuste('garantia_corta'))<div><dt>Garantía</dt><dd>{{ ajuste('garantia_corta') }}</dd></div>@endif
      @if (ajuste('medios_pago'))<div><dt>Pago</dt><dd>{{ collect(ajuste('medios_pago'))->pluck('nombre')->implode(', ') }}<span class="bancos mini">@foreach (ajuste('bancos') ?? [] as $b)@if (App\Support\MediosPago::logo($b['nombre'], $b['logo'] ?? null))@include('tienda._marca_pago', ['nombre' => $b['nombre'], 'subido' => $b['logo'] ?? null, 'alt' => $b['nombre']])@endif @endforeach</span></dd></div>@endif
    </dl>
    @if (ajuste('cuidados_texto'))<details class="mas"><summary>Cuidados</summary><p>{!! nl2br(e(ajuste('cuidados_texto'))) !!}</p></details>@endif
    @if (ajuste('garantia_texto'))<details class="mas"><summary>Garantía</summary><p>{!! nl2br(e(ajuste('garantia_texto'))) !!}</p></details>@endif
  </form>
</article>
<div class="barra-compra" id="barra-compra" hidden><span><b>{{ $producto->nombre }}</b><span id="barra-precio"></span></span><button class="boton" type="button">Agregar</button></div>
@if ($relacionadas->isNotEmpty())
<section class="piezas relacionadas">
  <h2>También te puede gustar</h2>
  <div class="rejilla">@foreach ($relacionadas as $p)@include('tienda._pieza')@endforeach</div>
</section>
@endif
<dialog class="visor" id="visor" aria-label="Foto ampliada de {{ $producto->nombre }}"><button class="cerrar" type="button" aria-label="Cerrar">×</button><img alt=""></dialog>
<script type="application/json" id="datos-joya">{!! json_encode($datos, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection
