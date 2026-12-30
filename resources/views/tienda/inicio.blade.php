@extends('tienda.base')
@section('contenido')
@php($wa = fn (string $texto) => App\Services\MensajeWhatsApp::url(ajuste('whatsapp'), $texto))
<section class="portada">
  <div class="portada-texto">
    <h1>{{ ajuste('portada_titulo') }}</h1>
    @if (ajuste('portada_texto'))<p>{{ ajuste('portada_texto') }}</p>@endif
    <a class="boton claro" href="#piezas">{{ ajuste('portada_boton') }}</a>
  </div>
  <img class="portada-joya" src="{{ ajuste('portada_imagen') ? Storage::disk(config('filesystems.medios'))->url(ajuste('portada_imagen')) : asset('tienda/img/colgante-estrella-oro.svg') }}" alt="">
  <div class="hilo" aria-hidden="true"><svg viewBox="0 0 240 240"><path d="M120 20C136 104 136 104 220 120C136 136 136 136 120 220C104 136 104 136 20 120C104 104 104 104 120 20Z"/></svg></div>
</section>

<section class="piezas" id="piezas">
  <div class="piezas-cab">
    <h2>{{ $coleccion->nombre ?? ajuste('piezas_titulo') }}</h2>
    <div>
      <nav class="filtros" aria-label="Tipo de joya">
        <a href="/#piezas" @if (! $categoria && ! $coleccion) aria-current="true" @endif>Todas</a>
        @foreach ($categorias as $c)
          <a href="/?categoria={{ $c->slug }}#piezas" @if ($c->is($categoria)) aria-current="true" @endif>{{ $c->nombre }}</a>
        @endforeach
      </nav>
      @if ($colecciones->isNotEmpty())
      <nav class="filtros" aria-label="Colecciones">
        <span>Colecciones:</span>
        @foreach ($colecciones as $c)
          <a href="/?coleccion={{ $c->slug }}#piezas" @if ($c->is($coleccion)) aria-current="true" @endif>{{ $c->nombre }}</a>
        @endforeach
      </nav>
      @endif
    </div>
  </div>
  @if ($productos->isEmpty())
    <p>Pronto publicaremos nuevas piezas aquí.</p>
  @endif
  <div class="rejilla">
    @foreach ($productos as $p)
      @php($foto = $p->fotoPara($p->variantes->first()?->material))
      <a class="pieza" href="{{ route('joya', $p->slug) }}">
        <div class="foto">@if ($foto)<img src="{{ $foto->url() }}" alt="" loading="lazy">@endif</div>
        <h3>{{ $p->nombre }}</h3>
        <p>{{ $p->precioDesde() }}</p>
      </a>
    @endforeach
  </div>
  @if ($productos->hasPages())
    <nav class="paginas" aria-label="Páginas">
      @if ($productos->previousPageUrl())<a href="{{ $productos->previousPageUrl() }}">Anteriores</a>@endif
      <span>Página {{ $productos->currentPage() }} de {{ $productos->lastPage() }}</span>
      @if ($productos->nextPageUrl())<a href="{{ $productos->nextPageUrl() }}">Siguientes</a>@endif
    </nav>
  @endif
</section>

@if (ajuste('pasos_visible') && ajuste('pasos'))
<section class="comprar">
  <h2>{{ ajuste('pasos_titulo') }}</h2>
  <ol>@foreach (ajuste('pasos') as $paso)<li><h3>{{ $paso['titulo'] }}</h3><p>{{ $paso['texto'] }}</p></li>@endforeach</ol>
</section>
@endif

@if (ajuste('medida_visible'))
<section class="medida" id="medida">
  <div>
    <h2>{{ ajuste('medida_titulo') }}</h2>
    <p>{{ ajuste('medida_texto') }}</p>
    @if (ajuste('medida_boton'))<a class="boton claro" href="{{ $wa((string) ajuste('medida_mensaje')) }}" target="_blank" rel="noopener">{{ ajuste('medida_boton') }}</a>@endif
  </div>
  <img src="{{ asset('tienda/img/sello.svg') }}" alt="Sello de iago" width="420" height="420" loading="lazy">
</section>
@endif

@if (ajuste('historia_visible'))
<section class="historia" id="historia">
  <p class="yod" lang="he" dir="rtl" aria-hidden="true">י</p>
  <div>
    <h2>{{ ajuste('historia_titulo') }}</h2>
    <p>{!! nl2br(e(ajuste('historia_texto'))) !!}</p>
    @if (ajuste('historia_frase'))<p class="frase">{{ ajuste('historia_frase') }}</p>@endif
  </div>
</section>
@endif
@endsection
