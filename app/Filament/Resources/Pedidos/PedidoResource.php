<?php

namespace App\Filament\Resources\Pedidos;

use App\Enums\EstadoPedido;
use App\Models\Pedido;
use App\Models\PedidoItem;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PedidoResource extends Resource
{
    protected static ?string $model = Pedido::class;

    protected static ?string $slug = 'pedidos';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static string|\UnitEnum|null $navigationGroup = 'Ventas';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'pedido';

    protected static ?string $recordTitleAttribute = 'numero';

    public static function getNavigationBadge(): ?string
    {
        return (string) Pedido::where('estado', EstadoPedido::Iniciado)->count() ?: null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Pedidos por confirmar';
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Piezas')->columnSpan(2)->schema([
                RepeatableEntry::make('items')->hiddenLabel()->columns(4)->schema([
                    TextEntry::make('nombre')->hiddenLabel()->columnSpan(2)->helperText(fn (PedidoItem $record) => $record->detalle()),
                    TextEntry::make('cantidad')->hiddenLabel()->formatStateUsing(fn ($state, PedidoItem $record) => $state.' × '.pesos($record->precio)),
                    TextEntry::make('valor')->hiddenLabel()->state(fn (PedidoItem $record) => $record->precio === null ? 'A consultar' : pesos($record->precio * $record->cantidad)),
                ]),
                TextEntry::make('subtotal')->inlineLabel()->formatStateUsing(fn ($state) => pesos($state)),
                TextEntry::make('descuento')->inlineLabel()->visible(fn (Pedido $record) => filled($record->cupon_codigo))
                    ->state(fn (Pedido $record) => ($record->descuento ? '-'.pesos($record->descuento) : 'Envío gratis').' con '.$record->cupon_codigo),
                TextEntry::make('envio')->label('Envío')->inlineLabel()->state(fn (Pedido $record) => $record->envio_gratis ? 'Gratis' : ($record->envio === null ? 'Por acordar' : pesos($record->envio))),
                TextEntry::make('total')->inlineLabel()->weight('bold')->size('lg')
                    ->formatStateUsing(fn ($state, Pedido $record) => pesos($state).($record->porConsultar() ? ' + piezas a consultar' : '')),
            ]),
            Section::make('Cliente')->columnSpan(1)->schema([
                TextEntry::make('estado')->badge(),
                TextEntry::make('nombre'),
                TextEntry::make('telefono')->label('WhatsApp')->formatStateUsing(fn ($state) => '+'.$state)
                    ->url(fn (Pedido $record) => 'https://wa.me/'.$record->telefono, true)->color('primary'),
                TextEntry::make('ciudad'),
                TextEntry::make('nota')->placeholder('Sin nota'),
                TextEntry::make('nota_interna')->label('Nota del equipo')->placeholder('Sin nota'),
                TextEntry::make('origen')->label('Llegó desde')->formatStateUsing(fn ($state) => ucfirst($state)),
                TextEntry::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('items'))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('numero')->label('Pedido')->searchable()->weight('bold'),
                TextColumn::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('nombre')->label('Cliente')->searchable(['nombre', 'telefono'])->description(fn (Pedido $record) => $record->ciudad),
                TextColumn::make('total')->sortable()->formatStateUsing(fn ($state, Pedido $record) => pesos($state).($record->porConsultar() ? ' + por consultar' : '')),
                TextColumn::make('cupon_codigo')->label('Cupón')->placeholder('—')->searchable(),
                TextColumn::make('estado')->badge(),
            ])
            ->filters([
                SelectFilter::make('estado')->options(EstadoPedido::class)->multiple(),
                Filter::make('fechas')->schema([DatePicker::make('desde'), DatePicker::make('hasta')])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['desde'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
                        ->when($data['hasta'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))),
            ])
            ->recordActions([ViewAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListPedidos::route('/'), 'view' => Pages\ViewPedido::route('/{record}')];
    }
}
