<?php

namespace App\Filament\Resources\Productos\Pages;

use App\Filament\Resources\Productos\ProductoResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProducto extends EditRecord
{
    protected static string $resource = ProductoResource::class;

    protected function getHeaderActions(): array
    {
        return [Action::make('ver')->label('Ver en la tienda')->color('gray')
            ->url(fn ($record) => route('joya', $record->slug), true), DeleteAction::make()];
    }
}
