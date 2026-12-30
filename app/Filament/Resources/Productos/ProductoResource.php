<?php

namespace App\Filament\Resources\Productos;

use App\Filament\Support\Campos;
use App\Models\Producto;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ProductoResource extends Resource
{
    protected static ?string $model = Producto::class;

    protected static ?string $slug = 'productos';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|\UnitEnum|null $navigationGroup = 'Catálogo';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'producto';

    protected static ?string $recordTitleAttribute = 'nombre';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('La pieza')->columnSpan(2)->schema([
                ...Campos::nombreYEnlace(120),
                Textarea::make('descripcion')->label('Descripción')->rows(4)->maxLength(3000),
                TextInput::make('nombre_opcion')->label('¿Qué elige el cliente además del material?')->maxLength(40)
                    ->datalist(['Talla', 'Largo de cadena', 'Inicial'])->placeholder('Talla')
                    ->helperText('Déjalo vacío si solo elige el material.'),
            ]),
            Section::make('Organización')->columnSpan(1)->schema([
                Select::make('categoria_id')->label('Categoría')->relationship('categoria', 'nombre')->required()->preload()->searchable(),
                Select::make('coleccion_id')->label('Colección')->relationship('coleccion', 'nombre')->preload()->searchable(),
                Toggle::make('visible')->label('Visible en la tienda')->default(true)
                    ->helperText('También necesita al menos una combinación activa con su precio.'),
                Toggle::make('destacado')->helperText('Aparece primero.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['fotos', 'variantes', 'categoria']))
            ->reorderable('orden')->defaultSort('orden')
            ->columns([
                ImageColumn::make('foto')->label('')->state(fn (Producto $record) => $record->fotoPara($record->variantes->first()?->material)?->url())->imageHeight(56),
                TextColumn::make('nombre')->searchable()->description(fn (Producto $record) => $record->categoria->nombre),
                TextColumn::make('precio')->state(fn (Producto $record) => $record->variantes->isEmpty() ? 'Sin precios' : $record->precioDesde()),
                TextColumn::make('clics')->counts(['eventos as clics' => fn ($q) => $q->where('tipo', 'clic')])->sortable()->numeric(),
                IconColumn::make('destacado')->boolean(),
                IconColumn::make('visible')->boolean(),
            ])
            ->filters([
                SelectFilter::make('categoria_id')->label('Categoría')->relationship('categoria', 'nombre'),
                SelectFilter::make('coleccion_id')->label('Colección')->relationship('coleccion', 'nombre'),
                TernaryFilter::make('visible'),
                TrashedFilter::make(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make(), RestoreAction::make()]);
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getRelations(): array
    {
        return [RelationManagers\VariantesRelationManager::class, RelationManagers\FotosRelationManager::class, RelationManagers\VideosRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProductos::route('/'),
            'create' => Pages\CreateProducto::route('/crear'),
            'edit' => Pages\EditProducto::route('/{record}/editar'),
        ];
    }
}
