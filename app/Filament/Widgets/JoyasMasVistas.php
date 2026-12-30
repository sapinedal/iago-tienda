<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\UsaPeriodo;
use App\Models\Producto;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Facades\DB;

class JoyasMasVistas extends TableWidget
{
    use UsaPeriodo;

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Interés por joya')
            ->query(function () {
                $desde = $this->desde();
                $evento = fn (string $tipo) => fn ($q) => $q->where('tipo', $tipo)->where('created_at', '>=', $desde);

                return Producto::query()->withCount([
                    'eventos as clics' => $evento('clic'),
                    'eventos as personas' => fn ($q) => $evento('clic')($q)->select(DB::raw('count(distinct visitante)')),
                    'eventos as agregados' => $evento('agregado'),
                    'items as pedidos' => fn ($q) => $q->whereHas('pedido', fn ($p) => $p->where('created_at', '>=', $desde)),
                ]);
            })
            ->defaultSort('clics', 'desc')->defaultPaginationPageOption(10)
            ->columns([
                TextColumn::make('nombre')->label('Joya')->searchable(),
                TextColumn::make('clics')->sortable()->numeric(),
                TextColumn::make('personas')->label('Visitantes')->sortable()->numeric(),
                TextColumn::make('agregados')->label('Agregada')->sortable()->numeric(),
                TextColumn::make('pedidos')->label('En pedidos')->sortable()->numeric(),
            ]);
    }
}
