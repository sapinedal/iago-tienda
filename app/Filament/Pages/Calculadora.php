<?php

namespace App\Filament\Pages;

use App\Models\Categoria;
use App\Models\Componente;
use App\Services\Precios;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;

class Calculadora extends Page
{
    protected static ?string $slug = 'calculadora';

    protected static ?string $title = 'Calculadora de precios';

    protected static ?string $navigationLabel = 'Calculadora';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static string|\UnitEnum|null $navigationGroup = 'Precios';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.calculadora';

    /** @var array<int|string, mixed> [componente_id => cantidad] */
    public array $cantidades = [];

    public mixed $tejido = 0;

    public mixed $porcentaje = 0;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->esAdmin();
    }

    public function mount(): void
    {
        // Aquí se calculan sobre todo piezas tejidas, que llevan la ganancia más alta.
        $this->porcentaje = Categoria::max('ganancia') ?? (int) ajuste('ganancia_porcentaje');
        $this->cantidades = $this->componentes()->mapWithKeys(fn (Componente $c) => [$c->id => 0])->all();
    }

    /** @return Collection<int, Componente> */
    public function componentes(): Collection
    {
        return Componente::where('activo', true)->orderBy('orden')->get();
    }

    /** @return array{materiales: int, tejido: int, costo: int, ganancia: int, precio: int} */
    public function resultado(?int $porcentaje = null): array
    {
        return Precios::calcular(
            collect($this->cantidades)->map(fn ($n, $id) => ['componente_id' => (int) $id, 'cantidad' => $this->entero($n, 9999)])->filter(fn (array $p) => $p['cantidad'] > 0)->values()->all(),
            $this->entero($this->tejido, 9999999999),
            $porcentaje ?? $this->entero($this->porcentaje, 1000),
        );
    }

    /** @return array<int, string> [porcentaje => categorías que lo usan]: las de la tienda y otras para comparar. */
    public function ganancias(): array
    {
        $usadas = Categoria::whereNotNull('ganancia')->orderBy('orden')->get()->groupBy('ganancia')->map(fn ($c) => $c->pluck('nombre')->implode(', '));

        return collect([(int) ajuste('ganancia_porcentaje'), 15, 25, 35, 50])->merge($usadas->keys())->unique()->sort()
            ->mapWithKeys(fn (int $g) => [$g => $usadas->get($g, '')])->all();
    }

    /** Lo que llega del navegador puede ser cualquier cosa. */
    private function entero(mixed $valor, int $maximo): int
    {
        return is_numeric($valor) ? (int) min($maximo, max(0, (float) $valor)) : 0;
    }
}
