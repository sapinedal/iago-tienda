<?php

namespace App\Filament\Resources\Pedidos\Pages;

use App\Enums\EstadoPedido;
use App\Filament\Resources\Pedidos\PedidoResource;
use App\Filament\Support\Campos;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;

class ViewPedido extends ViewRecord
{
    protected static string $resource = PedidoResource::class;

    public function getTitle(): string
    {
        return 'Pedido '.$this->record->numero;
    }

    /** Siempre en el mismo orden: cuánto falta, piezas, pagos y cliente. */
    public function content(Schema $schema): Schema
    {
        $vista = fn (string $nombre) => View::make('filament.pedido.'.$nombre)->viewData(['pedido' => $this->record]);

        return $schema->components([
            Grid::make(['lg' => 3])->schema([
                Group::make([$vista('resumen'), $this->getRelationManagersContentComponent()])->columnSpan(['lg' => 2]),
                $vista('cliente')->columnSpan(['lg' => 1]),
            ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('confirmar')->label('Confirmar pedido')->icon(Heroicon::OutlinedCheck)
                ->visible(fn () => $this->record->estado === EstadoPedido::Iniciado)
                ->requiresConfirmation()->modalDescription('Se restan las existencias y se cuenta el uso del cupón.')
                ->action(fn () => $this->cambiar(EstadoPedido::Confirmado)),
            PedidoResource::accionPago()->color(fn () => $this->record->estado === EstadoPedido::Iniciado ? 'gray' : 'primary'),
            PedidoResource::accionCobro(),
            ActionGroup::make([
                Action::make('estado')->label('Cambiar estado')->icon(Heroicon::OutlinedArrowPath)
                    ->fillForm(fn () => ['estado' => $this->record->estado->value])
                    ->schema([Select::make('estado')->options(EstadoPedido::class)->required()->selectablePlaceholder(false)
                        ->helperText('Al cancelar o volver a "Iniciado", las existencias regresan. "Pagado" registra hoy el saldo que falte.')])
                    ->action(fn (array $data) => $this->cambiar($data['estado'] instanceof EstadoPedido ? $data['estado'] : EstadoPedido::from($data['estado']))),
                Action::make('plan')->label('Plan de pagos')->modalSubmitActionLabel('Guardar')->icon(Heroicon::OutlinedCalendarDays)
                    ->visible(fn () => $this->record->estado->esEfectivo() && $this->record->saldo() > 0)
                    ->modalDescription(fn () => 'Reparte el saldo de '.pesos($this->record->saldo()).($this->record->cuotas->isNotEmpty() ? '. Reemplaza las fechas que ya tiene.' : '.'))
                    ->schema(PedidoResource::plan())
                    ->action(fn (array $data) => $this->intentar(
                        fn () => $this->record->planificarPagos((int) $data['cuotas'], $data['primera_fecha'], $data['frecuencia'] ?? 'mensual'),
                        'Fechas de pago guardadas', 'No se guardaron las fechas')),
                Action::make('valores')->label('Acordar precios y envío')->icon(Heroicon::OutlinedCurrencyDollar)
                    ->visible(fn () => $this->valoresAbiertos())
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
                    ->visible(fn () => $this->record->cupon_codigo && $this->valoresAbiertos())
                    ->requiresConfirmation()->action(fn () => $this->record->quitarCupon()),
                Action::make('nota')->label('Nota del equipo')->icon(Heroicon::OutlinedPencilSquare)
                    ->fillForm(fn () => ['nota_interna' => $this->record->nota_interna])
                    ->schema([Textarea::make('nota_interna')->label('Nota')->rows(4)->maxLength(2000)])
                    ->action(fn (array $data) => $this->record->update($data)),
                DeleteAction::make(),
            ])->label('Más')->button()->color('gray')->icon(Heroicon::OutlinedEllipsisHorizontal),
        ];
    }

    #[On('pagos-actualizados')]
    public function actualizar(): void
    {
        $this->record->refresh();
    }

    /** Con pagos o fechas ya puestas, cambiar el total descuadraría las cuentas. */
    private function valoresAbiertos(): bool
    {
        return $this->record->estado === EstadoPedido::Iniciado && $this->record->pagos->isEmpty() && $this->record->cuotas->isEmpty();
    }

    private function cambiar(EstadoPedido $nuevo): void
    {
        $this->intentar(fn () => $this->record->cambiarEstado($nuevo), 'Pedido '.mb_strtolower($nuevo->getLabel()), 'No se cambió el estado');
    }

    private function intentar(Closure $accion, string $hecho, string $fallo): void
    {
        try {
            $accion();
            $this->dispatch('pagos-actualizados');
            Notification::make()->success()->title($hecho)->send();
        } catch (ValidationException $e) {
            Notification::make()->danger()->title($fallo)->body($e->getMessage())->persistent()->send();
        }
    }
}
