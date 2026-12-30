<?php

namespace App\Filament\Resources\Productos\Pages;

use App\Filament\Resources\Productos\ProductoResource;
use App\Models\Categoria;
use App\Models\Variante;
use App\Services\Precios;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListProductos extends ListRecords
{
    protected static string $resource = ProductoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('ganancia')->label('Aplicar ganancia')->icon(Heroicon::OutlinedCalculator)->color('gray')
                ->authorize(fn () => auth()->user()->esAdmin())
                ->modalDescription(fn () => 'El precio de cada joya con costo pasa a ser su costo más la ganancia de su categoría ('.Categoria::whereNotNull('ganancia')->orderBy('orden')->get()
                    ->map(fn (Categoria $c) => "{$c->nombre} {$c->ganancia} %")->push('las demás '.ajuste('ganancia_porcentaje').' %')->implode(', ').'). Los precios que hayas puesto a mano en esas joyas se reemplazan.')
                ->schema([
                    Toggle::make('precios_son_costos')->label('Los precios de las joyas sin costo son lo que me cuestan a mí')
                        ->default(fn () => Variante::whereNotNull('costo')->doesntExist())
                        ->helperText(fn () => 'Hay '.Variante::whereNull('costo')->whereNotNull('precio')->count().' combinaciones con precio y sin costo. Apagado: no cambian.'),
                ])
                ->action(fn (array $data) => Notification::make()->success()->title('Precios actualizados: '.Precios::aplicarAlCatalogo($data['precios_son_costos']))->send()),
            CreateAction::make(),
        ];
    }
}
