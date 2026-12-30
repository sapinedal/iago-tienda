<?php

namespace App\Filament\Widgets\Concerns;

use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Support\Carbon;

trait UsaPeriodo
{
    use InteractsWithPageFilters;

    protected function dias(): int
    {
        return max(1, min(365, (int) ($this->pageFilters['dias'] ?? 30)));
    }

    protected function desde(): Carbon
    {
        return today()->subDays($this->dias() - 1);
    }
}
