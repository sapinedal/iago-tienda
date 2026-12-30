<?php

namespace App\Filament\Pages;

use App\Filament\Support\Campos;
use App\Models\Componente;
use App\Services\Precios;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class Calculadora extends Page
{
    protected static ?string $slug = 'calculadora';

    protected static ?string $title = 'Calculadora de precios';

    protected static ?string $navigationLabel = 'Calculadora';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static string|\UnitEnum|null $navigationGroup = 'Precios';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.calculadora';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->esAdmin();
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        $resultado = fn (string $campo, string $titulo) => TextEntry::make($campo)->label($titulo)->inlineLabel()
            ->state(fn () => pesos($this->resultado()[$campo]));

        return $schema->statePath('data')->columns(3)->components([
            Section::make('De qué está hecha')->columnSpan(2)->schema([
                Repeater::make('piezas')->hiddenLabel()->defaultItems(1)->maxItems(50)->reorderable(false)->columns(4)->addActionLabel('Agregar otro balín o insumo')->schema([
                    Select::make('componente_id')->label('Balín o insumo')->columnSpan(3)->searchable()->live()
                        ->options(fn () => once(fn () => Componente::where('activo', true)->orderBy('orden')->get()
                            ->mapWithKeys(fn (Componente $c) => [$c->id => $c->nombre.' · '.pesos($c->costo()).' c/u'])->all())),
                    TextInput::make('cantidad')->numeric()->integer()->minValue(1)->maxValue(9999)->default(1)->live(debounce: 400),
                ]),
                Toggle::make('con_tejido')->label('Lleva tejido')->live(),
                Campos::pesos('tejido')->label('Valor del tejido')->default(fn () => ajuste('tejido_valor'))->live(debounce: 400)
                    ->visible(fn (Get $get) => (bool) $get('con_tejido'))->helperText('El valor habitual se cambia en Ajustes, en "Precios".'),
            ]),
            Section::make('Precio')->columnSpan(1)->schema([
                TextInput::make('porcentaje')->label('Ganancia')->suffix('%')->numeric()->integer()->minValue(0)->maxValue(1000)
                    ->default(fn () => ajuste('ganancia_porcentaje'))->live(debounce: 400),
                $resultado('materiales', 'Insumos'),
                $resultado('tejido', 'Tejido')->visible(fn (Get $get) => (bool) $get('con_tejido')),
                $resultado('costo', 'Te cuesta'),
                $resultado('ganancia', 'Ganas'),
                $resultado('precio', 'Precio de venta')->weight('bold')->size('lg'),
            ]),
        ]);
    }

    /** @return array{materiales: int, tejido: int, costo: int, ganancia: int, precio: int} */
    public function resultado(): array
    {
        $d = $this->data ?? [];
        $entero = fn (mixed $v, int $max) => min($max, max(0, (int) $v));

        return Precios::calcular(
            array_map(fn (array $p) => ['cantidad' => $entero($p['cantidad'] ?? 0, 9999)] + $p, array_values($d['piezas'] ?? [])),
            ($d['con_tejido'] ?? false) ? (int) leerPesos((string) ($d['tejido'] ?? '')) : 0,
            $entero($d['porcentaje'] ?? 0, 1000),
        );
    }
}
