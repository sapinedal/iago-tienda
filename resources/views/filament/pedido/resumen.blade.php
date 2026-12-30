@php
  $saldo = $pedido->saldo();
  $cuota = $pedido->proximaCuota();
  $cancelado = $pedido->estado === App\Enums\EstadoPedido::Cancelado;
  $tarde = ! $cancelado && $pedido->vencido() > 0;
  $consultar = $pedido->porConsultar();
@endphp
<section class="ped">
  <div class="ped-saldo">
    <div>
      <small>{{ $cancelado ? 'Total' : ($consultar || $saldo ? 'Por cobrar' : 'Pagado') }}</small>
      <strong>{{ pesos($cancelado || ! $saldo ? $pedido->total : $saldo) }}</strong>
      @if ($cuota && ! $cancelado)
        <small @class(['ped-tarde' => $tarde])>{{ $tarde ? 'Venció el' : 'Se paga el' }} {{ $cuota->vence_en->format('d/m/Y') }}@if ($pedido->cuotas->count() > 1), cuota {{ $cuota->numero }} de {{ $pedido->cuotas->count() }} por {{ pesos($pedido->faltaPorCuota()[$cuota->id]) }}@endif</small>
      @elseif ($consultar && ! $cancelado)
        <small>Faltan precios por acordar</small>
      @endif
    </div>
    <x-filament::badge :color="$pedido->estado->getColor()">{{ $pedido->estado->getLabel() }}</x-filament::badge>
  </div>
  @if ($pedido->pagado() && $saldo && ! $cancelado)
    <div class="ped-avance" aria-hidden="true"><i style="width: {{ min(100, (int) round($pedido->pagado() / max(1, $pedido->total) * 100)) }}%"></i></div>
    <small>Pagado {{ pesos($pedido->pagado()) }} de {{ pesos($pedido->total) }}</small>
  @endif

  <ul class="ped-piezas">
    @foreach ($pedido->items as $item)
      <li>
        <span>{{ $item->nombre }}
          @if ($detalle = collect([$item->detalle(), $item->cantidad > 1 ? $item->cantidad.' unidades' : null])->filter()->implode(' · '))<small>{{ $detalle }}</small>@endif
        </span>
        <b>{{ $item->precio === null ? 'A consultar' : pesos($item->precio * $item->cantidad) }}</b>
      </li>
    @endforeach
  </ul>
  <dl class="ped-cuenta">
    @if ($pedido->cupon_codigo)
      <div><dt>Cupón {{ $pedido->cupon_codigo }}</dt><dd>{{ $pedido->descuento ? '-'.pesos($pedido->descuento) : 'Envío gratis' }}</dd></div>
    @endif
    @if (! $pedido->envio_gratis && $pedido->envio !== 0)
      <div><dt>Envío</dt><dd>{{ $pedido->envio === null ? 'Por acordar' : pesos($pedido->envio) }}</dd></div>
    @endif
    <div class="total"><dt>Total</dt><dd>{{ pesos($pedido->total) }}{{ $consultar ? ' + piezas a consultar' : '' }}</dd></div>
  </dl>
</section>
