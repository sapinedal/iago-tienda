<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Pedidos\PedidoResource;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

class Resumen extends Dashboard
{
    use HasFiltersForm;

    protected static ?string $title = 'Resumen';

    protected static ?string $navigationLabel = 'Resumen';

    public function getHeading(): string
    {
        $saludo = match (true) {
            now()->hour < 12 => 'Buenos días',
            now()->hour < 19 => 'Buenas tardes',
            default => 'Buenas noches',
        };

        return $saludo.', '.Str::before(trim(auth()->user()->name), ' ');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('vender')->label('Crear pedido')->icon(Heroicon::Plus)->url(PedidoResource::getUrl('create')),
            Action::make('calcular')->label('Calcular un precio')->color('gray')->url(Calculadora::getUrl()),
        ];
    }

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
