<?php

namespace App\Filament\Widgets;

use App\Enums\EstadoPedido;
use App\Filament\Pages\Pagos;
use App\Filament\Resources\Pedidos\PedidoResource;
use App\Models\Pedido;
use Filament\Widgets\Widget;

/** Lo que espera una acción, antes que las estadísticas. */
class ParaHoy extends Widget
{
    protected static ?int $sort = 0;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.para-hoy';

    /** @return array{pendientes: list<array{texto: string, detalle: string, url: string}>} */
    protected function getViewData(): array
    {
        $nuevos = Pedido::where('estado', EstadoPedido::Iniciado)->count();
        $vencidos = Pedido::porCobrar()->with(['pagos', 'cuotas'])->get()->map(fn (Pedido $p) => $p->vencido())->filter();

        return ['pendientes' => array_values(array_filter([
            $nuevos ? [
                'texto' => $nuevos === 1 ? '1 pedido por confirmar' : "{$nuevos} pedidos por confirmar",
                'detalle' => 'Escríbele al cliente y márcalo como confirmado',
                'url' => PedidoResource::getUrl('index', ['filters' => ['estado' => ['values' => [EstadoPedido::Iniciado->value]]]]),
            ] : null,
            $vencidos->isNotEmpty() ? [
                'texto' => pesos((int) $vencidos->sum()).' en cuotas vencidas',
                'detalle' => $vencidos->count() === 1 ? '1 cliente está atrasado' : $vencidos->count().' clientes están atrasados',
                'url' => Pagos::getUrl(),
            ] : null,
        ]))];
    }
}
