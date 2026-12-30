<section class="ped">
  <h2>{{ $pedido->nombre }}</h2>
  <div>
    @if ($pedido->telefono)
      <a href="https://wa.me/{{ $pedido->telefono }}" target="_blank" rel="noopener">+{{ $pedido->telefono }}</a>
    @else
      <small>Sin número de WhatsApp</small>
    @endif
  </div>
  @if ($pedido->ciudad)<div>{{ $pedido->ciudad }}</div>@endif
  @if ($datos = array_filter(['Quiere pagar con' => $pedido->medio_pago, 'Nota del cliente' => $pedido->nota, 'Nota del equipo' => $pedido->nota_interna]))
    <dl class="ped-datos">
      @foreach ($datos as $nombre => $valor)<div><dt>{{ $nombre }}</dt><dd>{{ $valor }}</dd></div>@endforeach
    </dl>
  @endif
  <small class="ped-origen">{{ ucfirst($pedido->origen) }} · {{ $pedido->created_at->format('d/m/Y H:i') }}</small>
</section>
