<?php

namespace App\Filament\Widgets\Pagos;

use App\Filament\Resources\Pedidos\PedidoResource;
use App\Models\Pedido;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class PorCobrar extends TableWidget
{
    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Por cobrar')
            ->query(fn () => Pedido::porCobrar()->with(['items', 'pagos', 'cuotas'])->porProximaFecha())
            ->defaultPaginationPageOption(5)
            ->emptyStateHeading('Nadie te debe')->emptyStateDescription('Aquí aparecen las ventas a crédito y los pedidos sin pagar.')
            ->recordUrl(fn (Pedido $record) => PedidoResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('nombre')->label('Cliente')->weight('bold')->searchable(['nombre', 'telefono', 'numero'])->description(fn (Pedido $record) => $record->numero),
                TextColumn::make('fecha')->label('Próximo pago')->placeholder('Sin fecha')
                    ->state(fn (Pedido $record) => $record->proximaCuota()?->vence_en->format('d/m/Y'))
                    ->color(fn (Pedido $record) => $record->proximaCuota()?->vence_en->lt(today()) ? 'danger' : null)
                    ->description(fn (Pedido $record) => ($c = $record->proximaCuota()) ? 'Cuota '.$c->numero.': '.pesos($record->faltaPorCuota()[$c->id]) : null),
                TextColumn::make('saldo')->state(fn (Pedido $record) => pesos($record->saldo()))->description(fn (Pedido $record) => 'de '.pesos($record->total)),
            ])
            ->recordActions([PedidoResource::accionPago()->button(), PedidoResource::accionCobro()->button()]);
    }
}
