<?php

namespace App\Filament\Resources\Pedidos\RelationManagers;

use App\Models\Cuota;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\On;

class CuotasRelationManager extends RelationManager
{
    protected static string $relationship = 'cuotas';

    protected static ?string $title = 'Fechas de pago';

    /** Sin nada que mostrar no ocupa espacio en el pedido. */
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord->cuotas->isNotEmpty() && parent::canViewForRecord($ownerRecord, $pageClass);
    }

    #[On('pagos-actualizados')]
    public function actualizar(): void
    {
        $this->getOwnerRecord()->refresh();
    }

    public function table(Table $table): Table
    {
        $falta = fn (Cuota $record) => $this->getOwnerRecord()->faltaPorCuota()[$record->id] ?? 0;

        return $table
            ->paginated(false)->emptyStateHeading('Sin fechas de pago')->emptyStateDescription('Usa "Plan de pagos" para poner una fecha o varias cuotas.')
            ->columns([
                TextColumn::make('numero')->label('Cuota')->formatStateUsing(fn ($state) => 'Cuota '.$state)
                    ->description(fn (Cuota $record) => $record->vence_en->format('d/m/Y')),
                TextColumn::make('valor')->formatStateUsing(fn ($state) => pesos($state)),
                TextColumn::make('situacion')->label('Situación')->badge()
                    ->state(fn (Cuota $record) => match (true) {
                        $falta($record) === 0 => 'Pagada',
                        $record->vence_en->lt(today()) => 'Vencida',
                        default => 'Pendiente',
                    })
                    ->color(fn (string $state) => ['Pagada' => 'success', 'Vencida' => 'danger'][$state] ?? 'warning')
                    ->description(fn (Cuota $record) => $falta($record) > 0 && $falta($record) < $record->valor ? 'Faltan '.pesos($falta($record)) : null),
            ])
            ->recordActions([
                Action::make('mover')->label('Cambiar fecha')->icon(Heroicon::OutlinedCalendar)
                    ->visible(fn (Cuota $record) => $falta($record) > 0)
                    ->fillForm(fn (Cuota $record) => ['vence_en' => $record->vence_en])
                    ->schema([DatePicker::make('vence_en')->label('Fecha de pago')->required()])
                    ->action(function (Cuota $record, array $data) {
                        $record->update($data);
                        $this->dispatch('pagos-actualizados');
                    }),
            ]);
    }
}
