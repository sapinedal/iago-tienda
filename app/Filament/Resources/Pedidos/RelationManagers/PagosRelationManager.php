<?php

namespace App\Filament\Resources\Pedidos\RelationManagers;

use App\Models\Pago;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Livewire\Attributes\On;

class PagosRelationManager extends RelationManager
{
    protected static string $relationship = 'pagos';

    protected static ?string $title = 'Pagos recibidos';

    #[On('pagos-actualizados')]
    public function actualizar(): void
    {
        $this->getOwnerRecord()->refresh();
    }

    public function table(Table $table): Table
    {
        return $table
            ->paginated(false)->emptyStateHeading('Sin pagos registrados')
            ->columns([
                TextColumn::make('pagado_en')->label('Fecha')->date('d/m/Y'),
                TextColumn::make('valor')->formatStateUsing(fn ($state) => pesos($state)),
                TextColumn::make('medio')->placeholder('—'),
                TextColumn::make('nota')->placeholder('—')->wrap(),
            ])
            ->recordActions([
                Action::make('borrarPago')->label('Borrar')->icon(Heroicon::OutlinedTrash)->color('danger')
                    ->authorize(fn () => auth()->user()->esAdmin())
                    ->requiresConfirmation()->modalDescription('El valor vuelve al saldo del pedido.')
                    ->action(function (Pago $record) {
                        $this->getOwnerRecord()->borrarPago($record);
                        $this->dispatch('pagos-actualizados');
                    }),
            ]);
    }
}
