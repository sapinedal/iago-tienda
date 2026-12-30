<?php

namespace App\Filament\Resources\Categorias;

use App\Filament\Support\Campos;
use App\Models\Categoria;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CategoriaResource extends Resource
{
    protected static ?string $model = Categoria::class;

    protected static ?string $slug = 'categorias';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|\UnitEnum|null $navigationGroup = 'Catálogo';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'categoría';

    protected static ?string $pluralModelLabel = 'categorías';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            ...Campos::nombreYEnlace(80),
            TextInput::make('ganancia')->label('Ganancia')->suffix('%')->numeric()->integer()->minValue(0)->maxValue(1000)->visible(fn () => auth()->user()->esAdmin())
                ->placeholder(fn () => (string) ajuste('ganancia_porcentaje'))->helperText('Se suma al costo de sus joyas. Vacío: usa la de los ajustes. Al cambiarla, usa "Aplicar ganancia" en Productos.'),
            Toggle::make('visible')->label('Visible en la tienda')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('orden')->defaultSort('orden')
            ->columns([
                TextColumn::make('nombre')->searchable(),
                TextColumn::make('productos_count')->label('Piezas')->counts('productos'),
                TextColumn::make('ganancia')->suffix(' %')->visible(fn () => auth()->user()->esAdmin())->placeholder(fn () => ajuste('ganancia_porcentaje').' %'),
                Campos::icono('visible'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->disabled(fn ($record) => $record->productos()->withTrashed()->exists())->tooltip(fn ($record) => $record->productos()->withTrashed()->exists() ? 'Tiene piezas: cámbialas de categoría primero' : null),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageCategorias::route('/')];
    }
}
