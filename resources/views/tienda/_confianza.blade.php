@if (ajuste('entregas') || ajuste('garantia_corta') || ajuste('medios_pago'))
<section class="confianza" aria-label="Entrega, garantía y pago">
  @if (ajuste('entregas'))
  <div>
    <h2>Entrega</h2>
    <dl>@foreach (ajuste('entregas') as $e)<div><dt>{{ $e['zona'] }}</dt><dd>{{ $e['tiempo'] }}</dd></div>@endforeach</dl>
  </div>
  @endif
  @if (ajuste('garantia_corta'))
  <div>
    <h2>Garantía</h2>
    <dl><div><dt>{{ ajuste('garantia_corta') }}</dt><dd>{{ ajuste('garantia_texto') }}</dd></div></dl>
  </div>
  @endif
  @if (ajuste('medios_pago'))
  <div>
    <h2>Cómo pagar</h2>
    <dl>@foreach (ajuste('medios_pago') as $m)<div class="con-logo">@include('tienda._marca_pago', ['nombre' => $m['nombre']])<dt>{{ $m['nombre'] }}</dt><dd>{{ $m['detalle'] ?? '' }}</dd></div>@endforeach</dl>
  </div>
  @endif
  @if (ajuste('bancos'))
  <ul class="bancos" aria-label="Bancos y billeteras desde los que puedes transferir">
    @foreach (ajuste('bancos') as $b)
    <li>@if (App\Support\MediosPago::logo($b['nombre'], $b['logo'] ?? null))@include('tienda._marca_pago', ['nombre' => $b['nombre'], 'subido' => $b['logo'] ?? null, 'alt' => $b['nombre']])@else<span class="logo-pago">{{ $b['nombre'] }}</span>@endif</li>
    @endforeach
  </ul>
  @endif
</section>
@endif
