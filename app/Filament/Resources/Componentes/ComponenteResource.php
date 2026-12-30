<?php

namespace App\Filament\Resources\Componentes;

use App\Filament\Support\Campos;
use App\Models\Componente;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Balines y demás insumos de la calculadora. Son costos de la tienda: solo los ve la administración. */
class ComponenteResource extends Resource
{
    protected static ?string $model = Componente::class;

    protected static ?string $slug = 'insumos';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCubeTransparent;

    protected static string|\UnitEnum|null $navigationGroup = 'Precios';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'insumo';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->esAdmin();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('nombre')->required()->maxLength(80)->unique(ignoreRecord: true)->placeholder('Balín diamantado #3')->columnSpanFull(),
            Campos::pesos('precio_paquete')->label('Precio del paquete')->required(),
            TextInput::make('unidades')->label('Unidades por paquete')->numeric()->integer()->minValue(1)->maxValue(100000)->default(10)->required()
                ->helperText('Escribe 1 si se compra suelto.'),
            Toggle::make('activo')->label('Aparece en la calculadora')->default(true)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('orden')->defaultSort('orden')->paginated(false)
            ->columns([
                TextColumn::make('nombre')->searchable(),
                TextColumn::make('precio_paquete')->label('Paquete')->formatStateUsing(fn ($state) => pesos($state))
                    ->description(fn (Componente $record) => $record->unidades.($record->unidades === 1 ? ' unidad' : ' unidades')),
                TextColumn::make('unidad')->label('Valor por unidad')->state(fn (Componente $record) => pesos($record->costo())),
                Campos::icono('activo'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageComponentes::route('/')];
    }
}
