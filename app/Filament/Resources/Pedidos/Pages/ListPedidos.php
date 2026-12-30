<?php

namespace App\Filament\Resources\Pedidos\Pages;

use App\Filament\Resources\Pedidos\PedidoResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListPedidos extends ListRecords
{
    protected static string $resource = PedidoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Crear pedido manual'),
            Action::make('descargar')->label('Descargar para Excel')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                ->tooltip('Incluye los filtros que tengas puestos')
                ->action(function () {
                    $pedidos = $this->getFilteredTableQuery()->with(['items', 'pagos', 'cuotas'])->orderByDesc('id');

                    return response()->streamDownload(function () use ($pedidos) {
                        $f = fopen('php://output', 'w');
                        fwrite($f, "\xEF\xBB\xBF");
                        $fila = fn (array $c) => fputcsv($f, array_map(self::celda(...), $c), ';', '"', '');
                        $fila(['Pedido', 'Fecha', 'Estado', 'Cliente', 'WhatsApp', 'Ciudad', 'Piezas', 'Subtotal', 'Cupón', 'Descuento', 'Envío', 'Total', 'Origen', 'Nota', 'Saldo', 'Próximo pago']);
                        foreach ($pedidos->lazy(200) as $p) {
                            $fila([
                                $p->numero, $p->created_at->format('Y-m-d H:i'), $p->estado->getLabel(), $p->nombre, $p->telefono, $p->ciudad,
                                $p->items->map(fn ($i) => "{$i->cantidad} x {$i->nombre} ({$i->detalle()})")->implode(', '),
                                $p->subtotal, $p->cupon_codigo, $p->descuento, $p->envio, $p->total, $p->origen, $p->nota,
                                $p->saldo(), $p->proximaCuota()?->vence_en->format('Y-m-d'),
                            ]);
                        }
                        fclose($f);
                    }, 'pedidos-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
                }),
        ];
    }

    /** Un texto que empieza por = + - @ se ejecutaría como fórmula al abrirlo en Excel. */
    private static function celda(mixed $v): mixed
    {
        return is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v;
    }
}
