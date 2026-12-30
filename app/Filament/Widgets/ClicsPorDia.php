<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\UsaPeriodo;
use App\Models\Evento;
use Filament\Widgets\ChartWidget;

class ClicsPorDia extends ChartWidget
{
    use UsaPeriodo;

    protected static ?int $sort = 2;

    protected ?string $heading = 'Clics en joyas por día';

    protected ?string $maxHeight = '260px';

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $filas = Evento::where('tipo', 'clic')->where('created_at', '>=', $this->desde())
            ->selectRaw('created_at::date as dia, count(*) as clics, count(distinct visitante) as personas')->groupBy('dia')->get()->keyBy('dia');
        $dias = collect(range(0, $this->dias() - 1))->map(fn ($n) => $this->desde()->addDays($n));

        return [
            'datasets' => [
                ['label' => 'Clics', 'data' => $dias->map(fn ($d) => $filas[$d->toDateString()]->clics ?? 0)->all(), 'borderColor' => '#B08D57', 'backgroundColor' => '#B08D57', 'tension' => 0.2],
                ['label' => 'Visitantes', 'data' => $dias->map(fn ($d) => $filas[$d->toDateString()]->personas ?? 0)->all(), 'borderColor' => '#8C8273', 'backgroundColor' => '#8C8273', 'borderDash' => [4, 4], 'tension' => 0.2],
            ],
            'labels' => $dias->map(fn ($d) => $d->format('d/m'))->all(),
        ];
    }

    protected function getOptions(): array
    {
        return ['scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]]];
    }
}
