<?php

namespace App\Filament\Resources\Pedidos;

use App\Enums\EstadoPedido;
use App\Filament\Support\Campos;
use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\Variante;
use App\Services\MensajeWhatsApp;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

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

    public static function form(Schema $schema): Schema
    {
        $otra = fn (Get $get) => blank($get('variante_id'));

        return $schema->columns(3)->components([
            Section::make('Piezas')->columnSpan(2)->schema([
                Repeater::make('items')->hiddenLabel()->minItems(1)->maxItems(50)->defaultItems(1)->reorderable(false)->columns(4)->addActionLabel('Agregar otra pieza')->schema([
                    Select::make('variante_id')->label('Pieza del catálogo')->columnSpanFull()->searchable()->options(self::piezas(...))
                        ->placeholder('Busca por nombre, material o talla')->helperText('Si no está en el catálogo, déjala vacía y escribe el nombre.')
                        ->live()->afterStateUpdated(fn (Set $set, $state) => $state ? $set('precio', Variante::find($state)?->precio) : null),
                    TextInput::make('nombre')->label('Nombre de la pieza')->columnSpan(2)->maxLength(120)->required($otra)->visible($otra),
                    TextInput::make('material')->columnSpan(2)->maxLength(60)->visible($otra),
                    Campos::pesos('precio')->label('Precio por unidad')->columnSpan(3)->required()->live(onBlur: true),
                    TextInput::make('cantidad')->numeric()->integer()->minValue(1)->maxValue(999)->default(1)->required()->live(onBlur: true),
                ]),
                Campos::pesos('envio')->label('Envío')->helperText('Vacío: por acordar. 0: gratis o entregado en persona.')->default(0)->live(onBlur: true),
                TextEntry::make('total')->inlineLabel()->weight('bold')->size('lg')->state(fn (Get $get) => pesos(
                    collect($get('items'))->sum(fn ($i) => (int) leerPesos((string) ($i['precio'] ?? '')) * (int) ($i['cantidad'] ?? 0)) + (int) leerPesos((string) $get('envio'))
                )),
            ]),
            Section::make('Venta')->columnSpan(1)->schema([
                TextInput::make('nombre')->label('Cliente')->required()->maxLength(80),
                TextInput::make('telefono')->label('WhatsApp')->tel()->maxLength(25)->helperText('Opcional.')
                    ->rule(fn () => function (string $attribute, mixed $value, Closure $fail) {
                        if (! preg_match('/^\d{8,15}$/', MensajeWhatsApp::telefono((string) $value))) {
                            $fail('Escribe un número de WhatsApp válido.');
                        }
                    }),
                TextInput::make('ciudad')->maxLength(80)->helperText('Opcional.'),
                Select::make('origen')->label('Dónde se vendió')->options(['en persona' => 'En persona', 'whatsapp' => 'WhatsApp', 'instagram' => 'Instagram', 'otro' => 'Otro'])
                    ->default('en persona')->required()->selectablePlaceholder(false),
                Select::make('forma_pago')->label('Pago')->options(['completo' => 'Pagó completo', 'cuotas' => 'A crédito o en cuotas', 'pendiente' => 'Pendiente, sin fecha'])
                    ->default('completo')->required()->selectablePlaceholder(false)->live()
                    ->afterStateUpdated(fn (Set $set, $state) => $set('estado', $state === 'completo' ? EstadoPedido::Pagado->value : EstadoPedido::Confirmado->value)),
                Group::make([
                    Campos::pesos('abono')->label('Abono recibido')->helperText('Vacío: todavía no ha pagado nada.'),
                    ...self::plan(),
                ])->visible(fn (Get $get) => $get('forma_pago') === 'cuotas'),
                Select::make('estado')->required()->default(EstadoPedido::Pagado->value)->selectablePlaceholder(false)
                    ->options(fn (Get $get) => collect(match ($get('forma_pago')) {
                        'cuotas' => [EstadoPedido::Confirmado, EstadoPedido::Enviado],
                        'pendiente' => [EstadoPedido::Iniciado, EstadoPedido::Confirmado, EstadoPedido::Enviado],
                        default => [EstadoPedido::Pagado, EstadoPedido::Enviado],
                    })->mapWithKeys(fn (EstadoPedido $e) => [$e->value => $e->getLabel()])->all())
                    ->helperText('Confirmado, pagado o enviado: suma como venta y resta existencias.'),
                DateTimePicker::make('created_at')->label('Fecha de la venta')->seconds(false)->default(now())->maxDate(fn () => now()->endOfDay())->required(),
                Textarea::make('nota_interna')->label('Nota del equipo')->rows(3)->maxLength(2000),
            ]),
        ]);
    }

    /** @return array<string, string> */
    public static function medios(): array
    {
        $medios = ['Efectivo', 'Transferencia Bre-B', 'Transferencia', 'Nequi', 'Daviplata', 'Tarjeta', 'Otro'];

        return array_combine($medios, $medios);
    }

    /** Sirve en la página del pedido y en cualquier tabla de pedidos. */
    public static function accionPago(): Action
    {
        return Action::make('pago')->label('Registrar pago')->modalSubmitActionLabel('Guardar')->icon(Heroicon::OutlinedBanknotes)
            ->visible(fn (Pedido $record) => $record->estado !== EstadoPedido::Cancelado && $record->saldo() > 0 && ! $record->porConsultar())
            ->modalDescription(fn (Pedido $record) => "{$record->nombre}, pedido {$record->numero}")
            ->fillForm(fn (Pedido $record) => ['valor' => $record->saldo(), 'pagado_en' => today()])
            ->schema([
                Campos::pesos('valor')->label('Valor recibido')->required()->minValue(1)->maxValue(fn (Pedido $record) => $record->saldo())
                    ->helperText('Viene el saldo completo. Cámbialo si es una cuota o un abono.'),
                DatePicker::make('pagado_en')->label('Fecha')->required()->maxDate(fn () => today()),
                Select::make('medio')->label('Medio de pago')->options(self::medios()),
                TextInput::make('nota')->maxLength(200),
            ])
            ->action(function (Pedido $record, array $data, Component $livewire) {
                try {
                    $record->registrarPago((int) $data['valor'], $data['pagado_en'], $data['medio'] ?? null, $data['nota'] ?? null);
                    $livewire->dispatch('pagos-actualizados');
                    Notification::make()->success()->title('Pago registrado')->send();
                } catch (ValidationException $e) {
                    Notification::make()->danger()->title('No se registró el pago')->body($e->getMessage())->persistent()->send();
                }
            });
    }

    /** Abre el chat del cliente con el cobro escrito; falta pulsar enviar. */
    public static function accionCobro(): Action
    {
        return Action::make('cobrar')->label('Cobrar por WhatsApp')->icon(Heroicon::OutlinedChatBubbleLeftRight)->color('success')
            ->visible(fn (Pedido $record) => $record->vencido() > 0)
            ->disabled(fn (Pedido $record) => blank($record->telefono))
            ->tooltip(fn (Pedido $record) => blank($record->telefono) ? 'Este pedido no tiene número de WhatsApp' : null)
            ->url(fn (Pedido $record) => filled($record->telefono) ? MensajeWhatsApp::url($record->telefono, MensajeWhatsApp::cobro($record)) : null, true);
    }

    /** Fechas en que se paga el saldo. */
    public static function plan(): array
    {
        return [
            TextInput::make('cuotas')->label('Número de cuotas')->numeric()->integer()->minValue(1)->maxValue(60)->default(1)->required()->live(onBlur: true)
                ->helperText('1: un solo pago en la fecha que elijas.'),
            DatePicker::make('primera_fecha')->label(fn (Get $get) => (int) $get('cuotas') > 1 ? 'Fecha de la primera cuota' : 'Fecha de pago')
                ->default(fn () => today()->addMonthNoOverflow())->required(),
            Select::make('frecuencia')->label('Se paga')->options(['semanal' => 'Cada semana', 'quincenal' => 'Cada 15 días', 'mensual' => 'Cada mes'])
                ->default('mensual')->required()->selectablePlaceholder(false)->visible(fn (Get $get) => (int) $get('cuotas') > 1),
        ];
    }

    /** Todo el catálogo, también lo oculto: una pieza puede venderse sin estar publicada. */
    private static function piezas(): array
    {
        return once(fn () => Variante::with('producto')->whereHas('producto')->orderBy('producto_id')->orderBy('orden')->get()
            ->mapWithKeys(fn (Variante $v) => [$v->id => collect([
                $v->producto->nombre, $v->material, $v->opcion, $v->precio === null ? null : pesos($v->precio),
                $v->existencias === null ? null : "quedan {$v->existencias}",
            ])->filter()->implode(' · ')])->all());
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
                TextEntry::make('pagado')->inlineLabel()->state(fn (Pedido $record) => pesos($record->pagado())),
                TextEntry::make('saldo')->inlineLabel()->weight('bold')->state(fn (Pedido $record) => pesos($record->saldo()))
                    ->color(fn (Pedido $record) => $record->saldo() > 0 ? 'warning' : 'success'),
                TextEntry::make('proximo_pago')->label('Próxima fecha de pago')->inlineLabel()->placeholder('Sin fecha')
                    ->state(fn (Pedido $record) => $record->proximaCuota()?->vence_en->format('d/m/Y')),
            ]),
            Section::make('Cliente')->columnSpan(1)->schema([
                TextEntry::make('estado')->badge(),
                TextEntry::make('nombre'),
                TextEntry::make('telefono')->label('WhatsApp')->placeholder('Sin número')->formatStateUsing(fn ($state) => '+'.$state)
                    ->url(fn (Pedido $record) => $record->telefono ? 'https://wa.me/'.$record->telefono : null, true)->color('primary'),
                TextEntry::make('ciudad')->placeholder('Sin ciudad'),
                TextEntry::make('medio_pago')->label('Quiere pagar con')->placeholder('No eligió'),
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
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['items', 'pagos', 'cuotas']))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('numero')->label('Pedido')->searchable()->weight('bold'),
                TextColumn::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('nombre')->label('Cliente')->searchable(['nombre', 'telefono'])->description(fn (Pedido $record) => $record->ciudad),
                TextColumn::make('total')->sortable()->formatStateUsing(fn ($state, Pedido $record) => pesos($state).($record->porConsultar() ? ' + por consultar' : '')),
                TextColumn::make('saldo')->state(fn (Pedido $record) => $record->estado->esEfectivo() ? ($record->saldo() ? pesos($record->saldo()) : 'Pagado') : null)->placeholder('—'),
                TextColumn::make('proximo_pago')->label('Próximo pago')->placeholder('—')
                    ->state(fn (Pedido $record) => $record->proximaCuota()?->vence_en->format('d/m/Y'))
                    ->color(fn (Pedido $record) => $record->proximaCuota()?->vence_en->lt(today()) ? 'danger' : null),
                TextColumn::make('cupon_codigo')->label('Cupón')->placeholder('—')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('estado')->badge(),
            ])
            ->filters([
                SelectFilter::make('estado')->options(EstadoPedido::class)->multiple(),
                Filter::make('con_saldo')->label('Con saldo por cobrar')->toggle()
                    ->query(fn (Builder $query) => $query->porCobrar()),
                Filter::make('fechas')->schema([DatePicker::make('desde'), DatePicker::make('hasta')])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['desde'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
                        ->when($data['hasta'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))),
            ])
            ->recordActions([ViewAction::make()]);
    }

    public static function getRelations(): array
    {
        return [RelationManagers\CuotasRelationManager::class, RelationManagers\PagosRelationManager::class];
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListPedidos::route('/'), 'create' => Pages\CreatePedido::route('/crear'), 'view' => Pages\ViewPedido::route('/{record}')];
    }
}
