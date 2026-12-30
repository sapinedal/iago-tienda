<?php

namespace App\Filament\Widgets;

use App\Enums\EstadoPedido;
use App\Filament\Widgets\Concerns\UsaPeriodo;
use App\Models\Evento;
use App\Models\Pedido;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class Cifras extends StatsOverviewWidget
{
    use UsaPeriodo;

    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $eventos = Evento::where('created_at', '>=', $this->desde())
            ->selectRaw("count(distinct visitante) as visitantes, count(*) filter (where tipo = 'clic') as clics, count(*) filter (where tipo = 'agregado') as agregados")->first();
        $pedidos = Pedido::where('created_at', '>=', $this->desde());
        $total = (clone $pedidos)->count();
        $ventas = (clone $pedidos)->whereIn('estado', EstadoPedido::efectivos());
        $confirmados = (clone $ventas)->count();

        return [
            Stat::make('Visitantes', number_format($eventos->visitantes, 0, ',', '.'))->description('Únicos por día'),
            Stat::make('Clics en joyas', number_format($eventos->clics, 0, ',', '.'))->description($eventos->agregados.((int) $eventos->agregados === 1 ? ' agregada' : ' agregadas').' a un pedido'),
            Stat::make('Pedidos', $total)->description($confirmados.' confirmados'),
            Stat::make('Ventas confirmadas', pesos((int) $ventas->sum('total')))->description('Confirmados, pagados y enviados'),
        ];
    }
}
