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
    <dl>@foreach (ajuste('medios_pago') as $m)<div><dt>{{ $m['nombre'] }}</dt><dd>{{ $m['detalle'] ?? '' }}</dd></div>@endforeach</dl>
  </div>
  @endif
  @if (ajuste('bancos'))
  <ul class="bancos" aria-label="Bancos y billeteras desde los que puedes transferir">
    @foreach (ajuste('bancos') as $b)<li>@if ($b['logo'] ?? null)<img src="{{ Storage::disk(config('filesystems.medios'))->url($b['logo']) }}" alt="{{ $b['nombre'] }}" loading="lazy">@else{{ $b['nombre'] }}@endif</li>@endforeach
  </ul>
  @endif
</section>
@endif
