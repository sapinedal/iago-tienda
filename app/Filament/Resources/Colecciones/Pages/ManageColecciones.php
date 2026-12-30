<?php

namespace App\Filament\Resources\Colecciones\Pages;

use App\Filament\Resources\Colecciones\ColeccionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageColecciones extends ManageRecords
{
    protected static string $resource = ColeccionResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
