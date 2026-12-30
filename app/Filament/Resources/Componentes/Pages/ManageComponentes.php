<?php

namespace App\Filament\Resources\Componentes\Pages;

use App\Filament\Resources\Componentes\ComponenteResource;
use App\Models\Componente;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageComponentes extends ManageRecords
{
    protected static string $resource = ComponenteResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->mutateDataUsing(fn (array $data) => $data + ['orden' => (int) Componente::max('orden') + 1])];
    }
}
