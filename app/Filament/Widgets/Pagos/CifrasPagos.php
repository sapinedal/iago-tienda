<?php

namespace App\Filament\Widgets\Pagos;

use App\Models\Pago;
use App\Models\Pedido;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Livewire\Attributes\On;

#[On('pagos-actualizados')]
class CifrasPagos extends StatsOverviewWidget
{
    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $deben = Pedido::porCobrar()->with(['pagos', 'cuotas'])->get();
        $vencido = $deben->sum(fn (Pedido $p) => $p->vencido());

        return [
            Stat::make('Recibido este mes', pesos((int) Pago::where('pagado_en', '>=', today()->startOfMonth())->whereHas('pedido', fn ($q) => $q->vigente())->sum('valor'))),
            Stat::make('Por cobrar', pesos($deben->sum(fn (Pedido $p) => $p->saldo())))->description($deben->count().($deben->count() === 1 ? ' pedido' : ' pedidos')),
            Stat::make('Vencido', pesos($vencido))->color($vencido ? 'danger' : 'success')->description($vencido ? 'Ya pasó la fecha de pago' : 'Nadie está atrasado'),
        ];
    }
}
