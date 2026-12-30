<?php

namespace App\Filament\Resources\Cupones;

use App\Enums\TipoCupon;
use App\Filament\Support\Campos;
use App\Models\Cupon;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CuponResource extends Resource
{
    protected static ?string $model = Cupon::class;

    protected static ?string $slug = 'cupones';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static string|\UnitEnum|null $navigationGroup = 'Ventas';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'cupón';

    protected static ?string $pluralModelLabel = 'cupones';

    protected static ?string $recordTitleAttribute = 'codigo';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('El beneficio')->schema([
                TextInput::make('codigo')->label('Código')->required()->maxLength(40)->regex('/^[\pL\pN\-_]+$/u')
                    ->validationMessages(['regex' => 'Usa letras, números y guiones, sin espacios.'])
                    ->dehydrateStateUsing(fn ($state) => Cupon::normalizar($state))
                    ->mutateStateForValidationUsing(fn ($state) => Cupon::normalizar($state))
                    ->unique(ignoreRecord: true)->placeholder('MAMA10'),
                TextInput::make('descripcion')->label('Nota para el equipo')->maxLength(160)->placeholder('Campaña del Día de la Madre'),
                Select::make('tipo')->options(TipoCupon::class)->required()->live()->default(TipoCupon::Porcentaje->value),
                TextInput::make('valor')->numeric()->integer()->minValue(1)->required()
                    ->visible(fn (Get $get) => self::tipo($get) !== TipoCupon::Envio)
                    ->maxValue(fn (Get $get) => self::tipo($get) === TipoCupon::Porcentaje ? 100 : 9999999999)
                    ->prefix(fn (Get $get) => self::tipo($get) === TipoCupon::Valor ? '$' : null)
                    ->suffix(fn (Get $get) => self::tipo($get) === TipoCupon::Porcentaje ? '%' : null),
                Campos::pesos('descuento_maximo')->label('Descuento máximo')->minValue(1)->visible(fn (Get $get) => self::tipo($get) === TipoCupon::Porcentaje),
                Toggle::make('activo')->default(true),
            ]),
            Section::make('Condiciones')->description('Lo que dejes vacío no limita el cupón.')->schema([
                DateTimePicker::make('inicia_en')->label('Empieza')->seconds(false),
                DateTimePicker::make('vence_en')->label('Vence')->seconds(false)->after('inicia_en'),
                Campos::pesos('compra_minima')->label('Compra mínima'),
                TextInput::make('limite_usos')->label('Usos en total')->numeric()->integer()->minValue(1)->maxValue(1000000)
                    ->helperText('Un uso cuenta cuando confirmas el pedido.'),
                TextInput::make('limite_por_cliente')->label('Usos por cliente')->numeric()->integer()->minValue(1)->maxValue(1000)
                    ->helperText('Se reconoce al cliente por su número de WhatsApp.'),
                Select::make('categorias')->label('Solo estas categorías')->relationship('categorias', 'nombre')->multiple()->preload(),
                Select::make('productos')->label('Solo estos productos')->relationship('productos', 'nombre')->multiple()->preload()
                    ->helperText('Si eliges categorías y productos, vale para cualquiera de ellos.'),
            ]),
        ]);
    }

    private static function tipo(Get $get): ?TipoCupon
    {
        $t = $get('tipo');

        return $t instanceof TipoCupon ? $t : TipoCupon::tryFrom((string) $t);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('codigo')->label('Código')->searchable()->copyable()->weight('bold')->description(fn (Cupon $record) => $record->descripcion),
                TextColumn::make('beneficio')->state(fn (Cupon $record) => $record->resumen()),
                TextColumn::make('usos_count')->label('Usos')->counts('usos')->formatStateUsing(fn ($state, Cupon $record) => $state.($record->limite_usos ? ' de '.$record->limite_usos : '')),
                TextColumn::make('vence_en')->label('Vence')->dateTime('d/m/Y H:i')->placeholder('No vence')->color(fn (Cupon $record) => $record->vence_en?->isPast() ? 'danger' : null),
                IconColumn::make('activo')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCupones::route('/'),
            'create' => Pages\CreateCupon::route('/crear'),
            'edit' => Pages\EditCupon::route('/{record}/editar'),
        ];
    }
}
