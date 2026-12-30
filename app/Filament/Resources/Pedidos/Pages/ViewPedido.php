<?php

namespace App\Filament\Resources\Pedidos\Pages;

use App\Enums\EstadoPedido;
use App\Filament\Resources\Pedidos\PedidoResource;
use App\Filament\Support\Campos;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;

class ViewPedido extends ViewRecord
{
    protected static string $resource = PedidoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('confirmar')->label('Confirmar pedido')->icon(Heroicon::OutlinedCheck)
                ->visible(fn () => $this->record->estado === EstadoPedido::Iniciado)
                ->requiresConfirmation()->modalDescription('Se restan las existencias y se cuenta el uso del cupón.')
                ->action(fn () => $this->cambiar(EstadoPedido::Confirmado)),
            Action::make('estado')->label('Cambiar estado')->color('gray')
                ->fillForm(fn () => ['estado' => $this->record->estado->value])
                ->schema([Select::make('estado')->options(EstadoPedido::class)->required()->selectablePlaceholder(false)
                    ->helperText('Al cancelar o volver a "Iniciado", las existencias regresan.')])
                ->action(fn (array $data) => $this->cambiar($data['estado'] instanceof EstadoPedido ? $data['estado'] : EstadoPedido::from($data['estado']))),
            ActionGroup::make([
                Action::make('valores')->label('Acordar precios y envío')->icon(Heroicon::OutlinedCurrencyDollar)
                    ->visible(fn () => $this->record->estado === EstadoPedido::Iniciado)
                    ->fillForm(fn () => ['envio' => $this->record->envio, 'precios' => $this->record->items->mapWithKeys(fn ($i) => ['i'.$i->id => $i->precio])->all()])
                    ->schema(fn () => [
                        ...$this->record->items->map(fn ($i) => Campos::pesos('precios.i'.$i->id)->label($i->nombre.' · '.$i->detalle())->helperText('Precio por unidad.'))->all(),
                        Campos::pesos('envio')->label('Envío')->helperText('Vacío: por acordar. 0: gratis.'),
                    ])
                    ->action(function (array $data) {
                        $precios = $this->record->items->mapWithKeys(fn ($i) => [$i->id => filled($data['precios']['i'.$i->id] ?? null) ? (int) $data['precios']['i'.$i->id] : null])->all();
                        $this->record->acordarValores($precios, filled($data['envio']) ? (int) $data['envio'] : null);
                        Notification::make()->success()->title('Valores actualizados')->send();
                    }),
                Action::make('quitarCupon')->label('Quitar cupón')->icon(Heroicon::OutlinedTicket)
                    ->visible(fn () => $this->record->cupon_codigo && $this->record->estado === EstadoPedido::Iniciado)
                    ->requiresConfirmation()->action(fn () => $this->record->quitarCupon()),
                Action::make('nota')->label('Nota del equipo')->icon(Heroicon::OutlinedPencilSquare)
                    ->fillForm(fn () => ['nota_interna' => $this->record->nota_interna])
                    ->schema([Textarea::make('nota_interna')->label('Nota')->rows(4)->maxLength(2000)])
                    ->action(fn (array $data) => $this->record->update($data)),
                DeleteAction::make(),
            ]),
        ];
    }

    private function cambiar(EstadoPedido $nuevo): void
    {
        try {
            $this->record->cambiarEstado($nuevo);
            Notification::make()->success()->title('Pedido '.mb_strtolower($nuevo->getLabel()))->send();
        } catch (ValidationException $e) {
            Notification::make()->danger()->title('No se cambió el estado')->body($e->getMessage())->persistent()->send();
        }
    }
}
