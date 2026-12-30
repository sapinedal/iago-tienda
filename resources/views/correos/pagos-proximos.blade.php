<x-mail::message>
@if ($pagos->isEmpty())
# El correo funciona

Aquí te llegarán los avisos cuando se acerque la fecha de un pago.
@else
# Pagos por cobrar

@foreach ($pagos as ['cuota' => $cuota, 'falta' => $falta])
<x-mail::panel>
**{{ $cuota->pedido->nombre }}** · pedido {{ $cuota->pedido->numero }}<br>
Cuota {{ $cuota->numero }} de {{ $cuota->pedido->cuotas->count() }}: **{{ pesos($falta) }}**<br>
@if ($cuota->vence_en->isToday())
Vence hoy
@elseif ($cuota->vence_en->isPast())
Venció el {{ $cuota->vence_en->format('d/m/Y') }}
@else
Vence el {{ $cuota->vence_en->format('d/m/Y') }}
@endif
<br>
Saldo del pedido: {{ pesos($cuota->pedido->saldo()) }}<br>
<a href="{{ url('/admin/pedidos/'.$cuota->pedido_id) }}">Ver el pedido</a>
</x-mail::panel>
@endforeach
@endif
</x-mail::message>
