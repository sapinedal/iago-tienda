@php
    $foto = $p->fotoPara($p->variantes->first()?->material);
    $segunda = $foto ? $p->fotos->first(fn ($f) => ! $f->is($foto)) : null;
@endphp
<a class="pieza" href="{{ route('joya', $p->slug) }}">
  <div class="foto" style="view-transition-name:joya-{{ $p->id }}">
    @if ($foto)<img src="{{ $foto->url() }}" alt="" loading="lazy">@endif
    @if ($segunda)<img class="segunda" src="{{ $segunda->url() }}" alt="" loading="lazy">@endif
    <svg class="destello" viewBox="0 0 240 240" aria-hidden="true"><path d="M120 20C136 104 136 104 220 120C136 136 136 136 120 220C104 136 104 136 20 120C104 104 104 104 120 20Z"/></svg>
  </div>
  <h3>{{ $p->nombre }}</h3>
  <p>{{ $p->precioDesde() }}</p>
</a>
