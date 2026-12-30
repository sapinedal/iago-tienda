<?php

namespace App\Filament\Widgets\Pagos;

use App\Enums\EstadoPedido;
use App\Filament\Resources\Pedidos\PedidoResource;
use App\Models\Pago;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;

#[On('pagos-actualizados')]
class PagosRecibidos extends TableWidget
{
    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Pagos recibidos')
            ->query(fn () => Pago::query()->with('pedido'))
            ->defaultSort(fn (Builder $query) => $query->orderByDesc('pagado_en')->orderByDesc('id'))
            ->emptyStateHeading('Todavía no hay pagos')->emptyStateDescription('Se registran aquí, dentro del pedido o al crear una venta.')
            ->recordUrl(fn (Pago $record) => PedidoResource::getUrl('view', ['record' => $record->pedido_id]))
            ->columns([
                TextColumn::make('pagado_en')->label('Fecha')->date('d/m/Y')->sortable(),
                TextColumn::make('pedido.nombre')->label('Cliente')->searchable()->description(fn (Pago $record) => $record->pedido->numero
                    .($record->pedido->estado === EstadoPedido::Cancelado ? ' · cancelado' : '')),
                TextColumn::make('valor')->sortable()->weight('bold')->formatStateUsing(fn ($state) => pesos($state))
                    ->summarize(Sum::make()->label('Total')->formatStateUsing(fn ($state) => pesos((int) $state))),
                TextColumn::make('medio')->placeholder('—'),
                TextColumn::make('nota')->placeholder('—')->wrap()->visibleFrom('md'),
            ])
            ->filters([
                SelectFilter::make('medio')->label('Medio de pago')->options(PedidoResource::medios()),
                Filter::make('fechas')->schema([DatePicker::make('desde'), DatePicker::make('hasta')])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['desde'] ?? null, fn ($q, $d) => $q->whereDate('pagado_en', '>=', $d))
                        ->when($data['hasta'] ?? null, fn ($q, $d) => $q->whereDate('pagado_en', '<=', $d))),
            ]);
    }
}
