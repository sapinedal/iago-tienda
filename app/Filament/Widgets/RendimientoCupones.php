<?php

namespace App\Filament\Widgets;

use App\Enums\EstadoPedido;
use App\Filament\Widgets\Concerns\UsaPeriodo;
use App\Models\Cupon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RendimientoCupones extends TableWidget
{
    use UsaPeriodo;

    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Rendimiento de los cupones')
            ->query(function () {
                $todos = fn ($q) => $q->where('created_at', '>=', $this->desde());
                $ventas = fn ($q) => $todos($q)->whereIn('estado', EstadoPedido::efectivos());

                return Cupon::query()->withCount(['pedidos as en_pedidos' => $todos, 'pedidos as confirmados' => $ventas])
                    ->withSum(['pedidos as descontado' => $ventas], 'descuento')->withSum(['pedidos as vendido' => $ventas], 'total');
            })
            ->defaultSort('confirmados', 'desc')->defaultPaginationPageOption(5)->emptyStateHeading('Aún no hay cupones')
            ->columns([
                TextColumn::make('codigo')->label('Cupón')->description(fn (Cupon $record) => $record->resumen()),
                TextColumn::make('en_pedidos')->label('En pedidos')->sortable(),
                TextColumn::make('confirmados')->sortable(),
                TextColumn::make('descontado')->label('Descuento dado')->formatStateUsing(fn ($state) => pesos((int) $state))->placeholder('$0'),
                TextColumn::make('vendido')->label('Ventas')->formatStateUsing(fn ($state) => pesos((int) $state))->placeholder('$0')->sortable(),
            ]);
    }
}
