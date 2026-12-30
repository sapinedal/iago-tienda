<?php

namespace App\Filament\Resources\Productos\RelationManagers;

use App\Filament\Support\Campos;
use App\Models\Video;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class VideosRelationManager extends RelationManager
{
    protected static string $relationship = 'videos';

    protected static ?string $title = 'Videos';

    protected static ?string $modelLabel = 'video';

    public function table(Table $table): Table
    {
        return $table
            ->description('Se ven en la página de la joya, después de las fotos. Arrastra para ordenar.')
            ->reorderable('orden')->defaultSort('orden')->paginated(false)
            ->columns([
                TextColumn::make('ruta')->label('Video')->formatStateUsing(fn (Video $record) => 'Ver video')
                    ->url(fn (Video $record) => $record->url(), shouldOpenInNewTab: true)->icon(Heroicon::OutlinedPlayCircle),
                TextColumn::make('created_at')->label('Subido')->dateTime('d/m/Y H:i'),
            ])
            ->headerActions([
                Action::make('subir')->label('Subir videos')->icon(Heroicon::OutlinedVideoCamera)
                    ->schema([Campos::video('rutas', 'videos')->label('Videos')->multiple()->maxFiles(3)->required()])
                    ->action(function (array $data) {
                        $orden = (int) $this->getOwnerRecord()->videos()->max('orden');
                        foreach ($data['rutas'] as $ruta) {
                            $this->getOwnerRecord()->videos()->create(['ruta' => $ruta, 'orden' => ++$orden]);
                        }
                    }),
            ])
            ->recordActions([DeleteAction::make()]);
    }
}
