<?php

namespace App\Filament\Pages;

use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Schema;

class Resumen extends Dashboard
{
    use HasFiltersForm;

    protected static ?string $title = 'Resumen';

    public function getSubheading(): ?string
    {
        return ajuste('whatsapp') ? null : 'Falta el número de WhatsApp: escríbelo en Ajustes para que los pedidos te lleguen.';
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('dias')->label('Periodo')->selectablePlaceholder(false)->default('30')
                ->options(['1' => 'Hoy', '7' => 'Últimos 7 días', '30' => 'Últimos 30 días', '90' => 'Últimos 90 días', '365' => 'Último año']),
        ]);
    }
}
