<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\Pagos\CifrasPagos;
use App\Filament\Widgets\Pagos\PagosRecibidos;
use App\Filament\Widgets\Pagos\PorCobrar;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class Pagos extends Page
{
    protected static ?string $slug = 'pagos';

    protected static ?string $title = 'Pagos';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|\UnitEnum|null $navigationGroup = 'Ventas';

    protected static ?int $navigationSort = 2;

    protected function getHeaderWidgets(): array
    {
        return [CifrasPagos::class, PorCobrar::class, PagosRecibidos::class];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return 1;
    }
}
