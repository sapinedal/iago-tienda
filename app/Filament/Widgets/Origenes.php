<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\UsaPeriodo;
use App\Models\Evento;
use Filament\Widgets\ChartWidget;

class Origenes extends ChartWidget
{
    use UsaPeriodo;

    protected static ?int $sort = 3;

    protected ?string $heading = 'De dónde llegan los visitantes';

    protected ?string $maxHeight = '260px';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $filas = Evento::where('created_at', '>=', $this->desde())
            ->selectRaw('origen, count(distinct visitante) as personas')->groupBy('origen')->orderByDesc('personas')->limit(8)->pluck('personas', 'origen');

        return [
            'datasets' => [['label' => 'Visitantes', 'data' => $filas->values()->all(), 'backgroundColor' => '#B08D57', 'borderWidth' => 0]],
            'labels' => $filas->keys()->map(fn ($o) => ucfirst($o))->all(),
        ];
    }

    protected function getOptions(): array
    {
        return ['indexAxis' => 'y', 'plugins' => ['legend' => ['display' => false]], 'scales' => ['x' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]]];
    }
}
