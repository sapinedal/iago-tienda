<?php

namespace App\Filament\Resources\Productos\RelationManagers;

use App\Filament\Support\Campos;
use App\Models\Foto;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class FotosRelationManager extends RelationManager
{
    protected static string $relationship = 'fotos';

    protected static ?string $title = 'Fotos';

    protected static ?string $modelLabel = 'foto';

    private function material(): Select
    {
        return Select::make('material')->placeholder('Todos los materiales')
            ->options(fn () => $this->getOwnerRecord()->variantes()->reorder()->distinct()->pluck('material', 'material'))
            ->helperText('La foto se muestra cuando el cliente elige ese material.');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([$this->material()]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->description('Arrastra para ordenar. La primera es la portada. Mejor en vertical, proporción 4:5.')
            ->reorderable('orden')->defaultSort('orden')->paginated(false)
            ->columns([
                ImageColumn::make('ruta')->label('Foto')->state(fn (Foto $record) => $record->url())->imageHeight(110),
                TextColumn::make('material')->placeholder('Todos'),
            ])
            ->headerActions([
                Action::make('subir')->label('Subir fotos')->icon(Heroicon::OutlinedPhoto)
                    ->schema([
                        Campos::imagen('rutas', 'productos')->label('Fotos')->multiple()->maxFiles(12)->required()->imageEditor(),
                        $this->material(),
                    ])
                    ->action(function (array $data) {
                        $orden = (int) $this->getOwnerRecord()->fotos()->max('orden');
                        foreach ($data['rutas'] as $ruta) {
                            $this->getOwnerRecord()->fotos()->create(['ruta' => $ruta, 'material' => $data['material'], 'orden' => ++$orden]);
                        }
                    }),
            ])
            ->recordActions([EditAction::make()->label('Material'), DeleteAction::make()]);
    }
}
